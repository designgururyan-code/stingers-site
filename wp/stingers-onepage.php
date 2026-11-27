<?php
/**
 * Plugin Name: Stingers One-Page
 * Description: Small back end for the one-page site: "I'm in this week" headcount, rego-interest sign-ups and Stinger of the Week.
 * Version: 1.0
 *
 * Install: upload this single file to wp-content/mu-plugins/ (create the folder if needed). It switches on by itself.
 * Remove: delete the file. Nothing else is touched.
 */

if (!defined('ABSPATH')) { exit; }

define('STG_TZ', 'Australia/Brisbane');
define('STG_SESSION_DOW', 3);        // Wednesday (1 = Monday)
define('STG_SESSION_END_HOUR', 18);  // headcount rolls over to next week after 6pm
define('STG_MAX_PEOPLE', 80);

/* ---------- helpers ---------- */

/** Date (Y-m-d, Brisbane) of the Wednesday session the headcount is currently for. */
function stg_week_key() {
    $tz  = new DateTimeZone(STG_TZ);
    $now = new DateTime('now', $tz);
    $add = (STG_SESSION_DOW - (int) $now->format('N') + 7) % 7;
    if ($add === 0 && (int) $now->format('G') >= STG_SESSION_END_HOUR) { $add = 7; }
    $d = clone $now;
    if ($add > 0) { $d->modify('+' . $add . ' days'); }
    return $d->format('Y-m-d');
}

function stg_ip_hash() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    return substr(hash('sha256', $ip . wp_salt()), 0, 16);
}

/** Allow at most $max calls per $window seconds from one visitor. */
function stg_rate_ok($bucket, $max, $window) {
    $key = 'stg_rl_' . $bucket . '_' . stg_ip_hash();
    $n   = (int) get_transient($key);
    if ($n >= $max) { return false; }
    set_transient($key, $n + 1, $window);
    return true;
}

function stg_clean($value, $max_len) {
    $s = sanitize_text_field(wp_strip_all_tags((string) $value));
    $s = trim(preg_replace('/\s+/', ' ', $s));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max_len) : substr($s, 0, $max_len);
}

function stg_reply($data, $status = 200) {
    $r = new WP_REST_Response($data, $status);
    $r->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    return $r;
}

/* ---------- admin: where sign-ups and Stinger of the Week live ---------- */

add_action('init', function () {
    register_post_type('stg_interest', array(
        'labels'       => array('name' => 'Rego interest', 'singular_name' => 'Rego interest', 'menu_name' => 'Rego interest', 'all_items' => 'All sign-ups'),
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-megaphone',
        'supports'     => array('title'),
    ));
    register_post_type('stg_sotw', array(
        'labels'       => array(
            'name' => 'Stinger of the Week', 'singular_name' => 'Stinger of the Week', 'menu_name' => 'Stinger of the Week',
            'add_new' => 'Add this week\'s', 'add_new_item' => 'Add this week\'s Stinger', 'edit_item' => 'Edit Stinger of the Week',
            'all_items' => 'All weeks',
        ),
        'description'  => 'Title = their name. Text = one line about why. Featured image = their photo. The newest published one shows on the site.',
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-star-filled',
        'supports'     => array('title', 'editor', 'thumbnail'),
    ));
});

add_action('after_setup_theme', function () { add_theme_support('post-thumbnails'); });

/* ---------- headcount storage ---------- */

function stg_imin_get() {
    $week = stg_week_key();
    $data = get_option('stg_imin', array());
    if (!is_array($data) || !isset($data['week']) || $data['week'] !== $week || !isset($data['people']) || !is_array($data['people'])) {
        $data = array('week' => $week, 'people' => array());
    }
    return $data;
}

function stg_imin_public($data) {
    return array(
        'week'  => $data['week'],
        'count' => count($data['people']),
        'names' => array_values($data['people']),
    );
}

/* ---------- REST endpoints (all under /wp-json/stingers/v1/) ---------- */

add_action('rest_api_init', function () {

    // Who's in for Wednesday
    register_rest_route('stingers/v1', '/im-in', array(
        array(
            'methods'             => 'GET',
            'permission_callback' => '__return_true',
            'callback'            => function () { return stg_reply(stg_imin_public(stg_imin_get())); },
        ),
        array(
            'methods'             => 'POST',
            'permission_callback' => '__return_true',
            'callback'            => function (WP_REST_Request $req) {
                $p = $req->get_json_params();
                if (!is_array($p)) { $p = $req->get_params(); }
                if (!empty($p['website'])) { return stg_reply(stg_imin_public(stg_imin_get())); }   // bot trap: pretend it worked
                if (!stg_rate_ok('imin', 8, 600)) { return stg_reply(array('error' => 'Slow down a touch.'), 429); }

                $id   = isset($p['id']) ? preg_replace('/[^a-zA-Z0-9]/', '', (string) $p['id']) : '';
                $id   = substr($id, 0, 32);
                $name = isset($p['name']) ? stg_clean($p['name'], 24) : '';
                $out  = !empty($p['out']);
                if (strlen($id) < 8) { return stg_reply(array('error' => 'Missing id.'), 400); }

                $data = stg_imin_get();
                if ($out) {
                    unset($data['people'][$id]);
                } else {
                    if ($name === '') { return stg_reply(array('error' => 'Pop a name in.'), 400); }
                    if (!isset($data['people'][$id]) && count($data['people']) >= STG_MAX_PEOPLE) {
                        return stg_reply(array('error' => 'Full house this week.'), 409);
                    }
                    $data['people'][$id] = $name;
                }
                update_option('stg_imin', $data, false);
                return stg_reply(stg_imin_public($data));
            },
        ),
    ));

    // "Tell me when rego opens"
    register_rest_route('stingers/v1', '/interest', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p = $req->get_json_params();
            if (!is_array($p)) { $p = $req->get_params(); }
            if (!empty($p['website'])) { return stg_reply(array('ok' => true)); }   // bot trap
            if (!stg_rate_ok('interest', 4, 3600)) { return stg_reply(array('error' => 'Too many tries. Give it an hour.'), 429); }

            $name    = isset($p['name']) ? stg_clean($p['name'], 60) : '';
            $contact = isset($p['contact']) ? stg_clean($p['contact'], 120) : '';
            if ($name === '' || strlen($contact) < 5) { return stg_reply(array('error' => 'Need a name and a mobile or email.'), 400); }

            $post_id = wp_insert_post(array(
                'post_type'   => 'stg_interest',
                'post_status' => 'publish',
                'post_title'  => $name . ' — ' . $contact,
            ));
            if (!$post_id || is_wp_error($post_id)) { return stg_reply(array('error' => 'Could not save that.'), 500); }
            update_post_meta($post_id, '_stg_name', $name);
            update_post_meta($post_id, '_stg_contact', $contact);

            wp_mail(
                get_option('admin_email'),
                'Rego interest — ' . $name,
                "Someone wants to know when rego opens.\n\nName: {$name}\nContact: {$contact}\n\nAll sign-ups: " . admin_url('edit.php?post_type=stg_interest')
            );
            return stg_reply(array('ok' => true));
        },
    ));

    // Sponsor enquiry from the "Become a sponsor" form
    register_rest_route('stingers/v1', '/sponsor-enquiry', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p = $req->get_json_params();
            if (!is_array($p)) { $p = $req->get_params(); }
            if (!empty($p['website'])) { return stg_reply(array('ok' => true)); }   // bot trap
            if (!stg_rate_ok('sponsor', 4, 3600)) { return stg_reply(array('error' => 'Too many tries. Give it an hour.'), 429); }

            $name     = isset($p['name']) ? stg_clean($p['name'], 80) : '';
            $business = isset($p['business']) ? stg_clean($p['business'], 120) : '';
            $email    = isset($p['email']) ? sanitize_email((string) $p['email']) : '';
            $phone    = isset($p['phone']) ? stg_clean($p['phone'], 40) : '';
            $message  = isset($p['message']) ? trim(sanitize_textarea_field((string) $p['message'])) : '';
            $message  = function_exists('mb_substr') ? mb_substr($message, 0, 2000) : substr($message, 0, 2000);
            if ($name === '' || $business === '' || !$email || !is_email($email)) {
                return stg_reply(array('error' => 'Need a name, a business and a valid email.'), 400);
            }

            // Same place and field names the old theme used, so they show under Enquiries in wp-admin
            $type    = post_type_exists('stingers_enquiry') ? 'stingers_enquiry' : 'stg_interest';
            $post_id = wp_insert_post(array('post_type' => $type, 'post_status' => 'publish', 'post_title' => $business . ' — ' . $name));
            if (!$post_id || is_wp_error($post_id)) { return stg_reply(array('error' => 'Could not save that.'), 500); }
            foreach (array('name' => $name, 'business' => $business, 'email' => $email, 'phone' => $phone, 'tier' => '', 'message' => $message) as $k => $v) {
                update_post_meta($post_id, '_enquiry_' . $k, $v);
            }
            update_post_meta($post_id, '_enquiry_date', current_time('mysql'));

            wp_mail(
                get_option('admin_email'),
                'New Sponsorship Enquiry — ' . $business,
                "New sponsorship enquiry from the website:\n\nName: {$name}\nBusiness: {$business}\nEmail: {$email}\nPhone: {$phone}\n\n{$message}\n\nView in admin: " . admin_url('edit.php?post_type=' . $type),
                array('Reply-To: ' . $email)
            );
            return stg_reply(array('ok' => true));
        },
    ));

    // Stinger of the Week (newest published entry)
    register_rest_route('stingers/v1', '/stinger-of-the-week', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function () {
            $posts = get_posts(array('post_type' => 'stg_sotw', 'post_status' => 'publish', 'numberposts' => 1, 'orderby' => 'date', 'order' => 'DESC'));
            if (empty($posts)) { return stg_reply(array('found' => false)); }
            $post  = $posts[0];
            $photo = get_the_post_thumbnail_url($post->ID, 'large');
            return stg_reply(array(
                'found' => true,
                'name'  => html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'),
                'line'  => trim(wp_strip_all_tags($post->post_content)),
                'photo' => $photo ? $photo : '',
                'date'  => get_the_date('j M Y', $post),
            ));
        },
    ));
});

/* ---------- temporary: send the old WordPress pages to the one-page site ----------
 * The static index.html at the site root is the home page; players live at /players/.
 * Everything else the old theme used to show (/games/, /gallery/, /club-song/, /sponsors/, /player/..., etc.)
 * goes to the home page with a temporary (302) redirect. wp-admin, login and /wp-json are not affected.
 * To see an old page while logged in as an admin, add ?old=1 to its address.
 * To switch this off, delete this block. */
add_action('template_redirect', function () {
    if (is_admin() || is_feed() || is_robots() || is_trackback() || is_preview() || is_customize_preview()) { return; }
    $path = isset($_SERVER['REQUEST_URI']) ? (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '/';
    if ($path === '' || $path === '/' || $path === '/index.php') { return; }   // never redirect the root to itself
    if (isset($_GET['old']) && current_user_can('edit_posts')) { return; }
    nocache_headers();
    wp_safe_redirect(home_url('/'), 302);
    exit;
}, 0);
