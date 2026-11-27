<?php
/**
 * Plugin Name: Stingers Player Cards
 * Description: Player cards for the one-page site. Players send in or change their own card with no account; an admin approves; approved players get an emailed edit link.
 * Version: 1.0
 *
 * Install: upload to wp-content/mu-plugins/ next to stingers-onepage.php (which supplies the shared helpers). Loads by itself.
 * Remove: delete the file. Cards stay in the database but stop showing.
 */

if (!defined('ABSPATH')) { exit; }

define('STG_LINK_DAYS', 3);
define('STG_MAX_PHOTOS', 3);
define('STG_MAX_UPLOAD_BYTES', 6 * 1024 * 1024);

/* ---------- field definitions ---------- */

/** Text fields on a card => maximum length. */
function stg_player_fields() {
    return array(
        'nick'       => 80,
        'age'        => 20,
        'number'     => 3,
        'since'      => 4,
        'clubs'      => 160,
        'awards'     => 160,
        'pos_think'  => 60,
        'pos_actual' => 60,
        'bio'        => 600,
    );
}

function stg_player_field_labels() {
    return array(
        'nick'       => 'Nickname(s)',
        'age'        => 'Age bracket',
        'number'     => 'Jumper number',
        'since'      => 'First season at the Stingers (year)',
        'clubs'      => 'Previous clubs',
        'awards'     => 'Awards',
        'pos_think'  => 'Position I think I play',
        'pos_actual' => 'Position I actually play',
        'bio'        => 'Bio',
    );
}

function stg_age_brackets() {
    return array('30s', '40s', '50s', '60s', 'Pension-Level');
}

/* ---------- small helpers (fall back if stingers-onepage.php is missing) ---------- */

function stg_p_clean($value, $max_len) {
    if (function_exists('stg_clean')) { return stg_clean($value, $max_len); }
    $s = trim(preg_replace('/\s+/', ' ', sanitize_text_field(wp_strip_all_tags((string) $value))));
    return function_exists('mb_substr') ? mb_substr($s, 0, $max_len) : substr($s, 0, $max_len);
}

function stg_p_reply($data, $status = 200) {
    $r = new WP_REST_Response($data, $status);
    $r->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    return $r;
}

function stg_p_rate_ok($bucket, $max, $window) {
    if (function_exists('stg_rate_ok')) { return stg_rate_ok($bucket, $max, $window); }
    return true;
}

/** Sanitise the card fields out of a request. */
function stg_player_input($p) {
    $out = array();
    foreach (stg_player_fields() as $key => $len) {
        $raw = isset($p[$key]) ? (string) $p[$key] : '';
        if ($key === 'bio') {
            $v = trim(sanitize_textarea_field($raw));
            $v = function_exists('mb_substr') ? mb_substr($v, 0, $len) : substr($v, 0, $len);
        } else {
            $v = stg_p_clean($raw, $len);
        }
        $out[$key] = $v;
    }
    if (!in_array($out['age'], stg_age_brackets(), true)) { $out['age'] = ''; }
    // Jumper number: digits only. First season: a sensible four-digit year.
    $out['number'] = substr(preg_replace('/\D/', '', $out['number']), 0, 3);
    $yr = (int) preg_replace('/\D/', '', $out['since']);
    $out['since'] = ($yr >= 1980 && $yr <= (int) gmdate('Y') + 1) ? (string) $yr : '';
    return $out;
}

function stg_player_photo_ids($post_id) {
    $ids = get_post_meta($post_id, '_stg_photos', true);
    if (!is_array($ids)) { return array(); }
    return array_values(array_filter(array_map('intval', $ids)));
}

function stg_player_photo_list($ids) {
    $out = array();
    foreach ($ids as $aid) {
        $url = wp_get_attachment_image_url($aid, 'full');   // the photo as uploaded: WordPress's resized copies are smaller and recompressed, which looked soft
        if ($url) { $out[] = array('id' => (int) $aid, 'url' => $url); }
    }
    return $out;
}

/** What the public site is allowed to see about a card. Never includes the email. */
function stg_player_public($post) {
    $data = array(
        'id'     => (int) $post->ID,
        'name'   => html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'),
        'photos' => stg_player_photo_list(stg_player_photo_ids($post->ID)),
    );
    foreach (stg_player_fields() as $key => $len) {
        $data[$key] = (string) get_post_meta($post->ID, 'stg_' . $key, true);
    }
    return $data;
}

/** Store uploaded photos (photo0..photo2) as media items we own. Returns attachment ids. */
function stg_player_take_uploads($files, $max) {
    $ids = array();
    if ($max < 1 || !is_array($files)) { return $ids; }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $ext_for = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp');
    foreach (array('photo0', 'photo1', 'photo2') as $key) {
        if (count($ids) >= $max) { break; }
        if (empty($files[$key]) || !is_array($files[$key]) || empty($files[$key]['tmp_name'])) { continue; }
        $f = $files[$key];
        if (!empty($f['error']) || (int) $f['size'] > STG_MAX_UPLOAD_BYTES || !is_uploaded_file($f['tmp_name'])) { continue; }
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !isset($ext_for[$info[2]])) { continue; }   // real images only

        $f['name'] = 'player-' . strtolower(wp_generate_password(10, false, false)) . '.' . $ext_for[$info[2]];
        $moved = wp_handle_sideload($f, array(
            'test_form' => false,
            'mimes'     => array('jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'),
        ));
        if (empty($moved['file']) || !empty($moved['error'])) { continue; }

        $att = wp_insert_attachment(array(
            'post_mime_type' => $moved['type'],
            'post_title'     => 'Player card photo',
            'post_status'    => 'inherit',
        ), $moved['file']);
        if (!$att || is_wp_error($att)) { continue; }
        wp_update_attachment_metadata($att, wp_generate_attachment_metadata($att, $moved['file']));
        update_post_meta($att, '_stg_owned', 1);
        $ids[] = (int) $att;
    }
    return $ids;
}

/** Delete photos we uploaded ourselves (never media borrowed from elsewhere on the site). */
function stg_player_drop_photos($ids) {
    foreach ((array) $ids as $aid) {
        $aid = (int) $aid;
        if ($aid && get_post_meta($aid, '_stg_owned', true)) { wp_delete_attachment($aid, true); }
    }
}

/** Work out the new photo list from "keep these existing ones" plus fresh uploads. */
function stg_player_merge_photos($post_id, $keep_param, $files) {
    $current = stg_player_photo_ids($post_id);
    $keep    = array();
    foreach (explode(',', (string) $keep_param) as $k) {
        $k = (int) trim($k);
        if ($k && in_array($k, $current, true) && !in_array($k, $keep, true)) { $keep[] = $k; }
    }
    $keep = array_slice($keep, 0, STG_MAX_PHOTOS);
    $new  = stg_player_take_uploads($files, STG_MAX_PHOTOS - count($keep));
    return array_merge($keep, $new);
}

/** Write a set of values onto a card. */
function stg_player_apply($post_id, $name, $fields, $photo_ids) {
    if ($name !== '' && $name !== null) {
        wp_update_post(array('ID' => $post_id, 'post_title' => $name));
    }
    foreach (stg_player_fields() as $key => $len) {
        if (isset($fields[$key])) { update_post_meta($post_id, 'stg_' . $key, $fields[$key]); }
    }
    if (is_array($photo_ids)) {
        $old = stg_player_photo_ids($post_id);
        $new = array_slice(array_values(array_map('intval', $photo_ids)), 0, STG_MAX_PHOTOS);
        update_post_meta($post_id, '_stg_photos', $new);
        stg_player_drop_photos(array_diff($old, $new));
    }
}

/* ---------- admin editing from the live players page ----------
 * A logged-in editor/admin visiting /players/ gets an "Edit" button on every card.
 * The page asks admin-ajax for a REST nonce (only handed to logged-in editors, same-origin only),
 * then sends it with saves so WordPress recognises the logged-in user. */
function stg_player_is_admin() { return is_user_logged_in() && current_user_can('edit_others_posts'); }
add_action('wp_ajax_stg_admin_pass', function () {
    nocache_headers();
    if (!current_user_can('edit_others_posts')) { wp_send_json(array('admin' => false)); }
    wp_send_json(array('admin' => true, 'nonce' => wp_create_nonce('wp_rest')));
});
add_action('wp_ajax_nopriv_stg_admin_pass', function () { nocache_headers(); wp_send_json(array('admin' => false)); });

/* ---------- edit links ---------- */

function stg_player_new_token($post_id) {
    $token = wp_generate_password(40, false, false);
    update_post_meta($post_id, '_stg_tok', hash('sha256', $token));
    update_post_meta($post_id, '_stg_tok_exp', time() + STG_LINK_DAYS * DAY_IN_SECONDS);
    return $token;
}

function stg_player_token_ok($post_id, $token) {
    $hash = (string) get_post_meta($post_id, '_stg_tok', true);
    $exp  = (int) get_post_meta($post_id, '_stg_tok_exp', true);
    if ($hash === '' || !is_string($token) || $token === '' || time() > $exp) { return false; }
    return hash_equals($hash, hash('sha256', $token));
}

function stg_player_send_link($post_id, $intro) {
    $email = sanitize_email((string) get_post_meta($post_id, '_stg_email', true));
    if (!$email || !is_email($email)) { return false; }
    $token = stg_player_new_token($post_id);
    $url   = home_url('/players/?edit=' . (int) $post_id . '&token=' . $token);
    $name  = html_entity_decode(get_the_title($post_id), ENT_QUOTES, 'UTF-8');
    $body  = "G'day {$name},\n\n{$intro}\n\nYour personal edit link (works for " . STG_LINK_DAYS . " days, no password needed):\n{$url}\n\n"
           . "Anything you change through that link goes live straight away, so keep it to yourself.\n"
           . "Link expired? Go to the players page and tap \"Email me my edit link\".\n\n— Cairns Stingers";
    return wp_mail($email, 'Your Stingers player card', $body);
}

/** Where player-card notices go: the 'stg_notify_email' option if set (wp option update stg_notify_email you@example.com), else the site admin. */
function stg_player_notify_to() {
    $to = sanitize_email((string) get_option('stg_notify_email', ''));
    return ($to && is_email($to)) ? $to : get_option('admin_email');
}

function stg_player_notify_admin($subject, $lines) {
    $body = implode("\n", $lines) . "\n\nApprove or reject: " . admin_url('edit.php?post_type=stg_player&page=stg-approvals');
    wp_mail(stg_player_notify_to(), $subject, $body);
}

/* ---------- storage ---------- */

add_action('init', function () {
    register_post_type('stg_player', array(
        'labels' => array(
            'name' => 'Player Cards', 'singular_name' => 'Player Card', 'menu_name' => 'Player Cards',
            'add_new' => 'Add card', 'add_new_item' => 'Add player card', 'edit_item' => 'Edit player card', 'all_items' => 'All cards',
        ),
        'public'       => false,
        'show_ui'      => true,
        'show_in_menu' => true,
        'menu_icon'    => 'dashicons-id-alt',
        'supports'     => array('title'),
    ));
});

/* ---------- REST: /wp-json/stingers/v1/players... ---------- */

add_action('rest_api_init', function () {

    // Everyone on the site: the published cards
    register_rest_route('stingers/v1', '/players', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function () {
            $posts = get_posts(array('post_type' => 'stg_player', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC'));
            return stg_p_reply(array('players' => array_map('stg_player_public', $posts), 'brackets' => stg_age_brackets()));
        },
    ));

    // No account: a new card, or changes to an existing one. Both wait for approval.
    register_rest_route('stingers/v1', '/players/submit', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p = $req->get_params();
            if (!empty($p['website'])) { return stg_p_reply(array('ok' => true)); }   // bot trap
            if (!stg_p_rate_ok('psubmit', 6, 3600)) { return stg_p_reply(array('error' => 'That is a lot of submissions. Try again in an hour.'), 429); }

            $name   = isset($p['name']) ? stg_p_clean($p['name'], 60) : '';
            $email  = isset($p['email']) ? sanitize_email((string) $p['email']) : '';
            $fields = stg_player_input($p);
            $target = isset($p['player_id']) ? (int) $p['player_id'] : 0;
            if ($name === '') { return stg_p_reply(array('error' => 'We need a name for the card.'), 400); }

            if ($target) {
                $post = get_post($target);
                if (!$post || $post->post_type !== 'stg_player' || $post->post_status !== 'publish') {
                    return stg_p_reply(array('error' => 'Could not find that card.'), 404);
                }
                $existing = get_post_meta($target, '_stg_pending', true);
                if (is_array($existing) && !empty($existing['photos'])) {
                    stg_player_drop_photos(array_diff($existing['photos'], stg_player_photo_ids($target)));   // replace an older waiting edit
                }
                $photos = stg_player_merge_photos($target, isset($p['keep']) ? $p['keep'] : '', $req->get_file_params());
                update_post_meta($target, '_stg_pending', array(
                    'name' => $name, 'fields' => $fields, 'photos' => $photos, 'email' => ($email && is_email($email)) ? $email : '', 'time' => time(),
                ));
                stg_player_notify_admin('Player card change — ' . $name, array('Someone has sent changes for ' . $name . '\'s card.'));
                return stg_p_reply(array('ok' => true, 'kind' => 'edit'));
            }

            if (!$email || !is_email($email)) { return stg_p_reply(array('error' => 'Pop in an email so we can send your edit link. It is never shown on the site.'), 400); }
            $post_id = wp_insert_post(array('post_type' => 'stg_player', 'post_status' => 'pending', 'post_title' => $name));
            if (!$post_id || is_wp_error($post_id)) { return stg_p_reply(array('error' => 'Could not save that.'), 500); }
            update_post_meta($post_id, '_stg_email', $email);
            stg_player_apply($post_id, '', $fields, stg_player_take_uploads($req->get_file_params(), STG_MAX_PHOTOS));
            stg_player_notify_admin('New player card — ' . $name, array($name . ' has sent in a new player card.'));
            return stg_p_reply(array('ok' => true, 'kind' => 'new'));
        },
    ));

    // "Email me my edit link". Always answers the same, so nobody can fish for whose email is on file.
    register_rest_route('stingers/v1', '/players/link', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p = $req->get_json_params();
            if (!is_array($p)) { $p = $req->get_params(); }
            if (!empty($p['website'])) { return stg_p_reply(array('ok' => true)); }
            if (!stg_p_rate_ok('plink', 5, 3600)) { return stg_p_reply(array('error' => 'Too many tries. Give it an hour.'), 429); }
            $email = isset($p['email']) ? sanitize_email((string) $p['email']) : '';
            if ($email && is_email($email)) {
                // 'draft' = a registered player whose card has not been filled in yet (hidden until they save it)
                $posts = get_posts(array('post_type' => 'stg_player', 'post_status' => array('publish', 'draft'), 'numberposts' => 3, 'meta_key' => '_stg_email', 'meta_value' => $email));
                foreach ($posts as $post) {
                    stg_player_send_link($post->ID, $post->post_status === 'draft'
                        ? 'Your player card is waiting for you. Fill it in and it goes up on the players page as soon as you save.'
                        : 'Here is the link to edit your player card.');
                }
            }
            return stg_p_reply(array('ok' => true));
        },
    ));

    // Take a card down: straight away with a valid edit link, otherwise as a request the admin confirms
    register_rest_route('stingers/v1', '/players/remove', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p = $req->get_json_params();
            if (!is_array($p)) { $p = $req->get_params(); }
            if (!empty($p['website'])) { return stg_p_reply(array('ok' => true, 'removed' => false)); }
            if (stg_player_is_admin()) {
                $rid  = isset($p['player_id']) ? (int) $p['player_id'] : 0;
                $rpost = $rid ? get_post($rid) : null;
                if (!$rpost || $rpost->post_type !== 'stg_player') { return stg_p_reply(array('error' => 'Could not find that card.'), 404); }
                wp_trash_post($rid);   // stays in the wp-admin bin, can be restored
                return stg_p_reply(array('ok' => true, 'removed' => true));
            }
            if (!stg_p_rate_ok('premove', 5, 3600)) { return stg_p_reply(array('error' => 'Too many tries. Give it an hour.'), 429); }
            $id   = isset($p['player_id']) ? (int) $p['player_id'] : 0;
            $post = $id ? get_post($id) : null;
            if (!$post || $post->post_type !== 'stg_player' || $post->post_status !== 'publish') {
                return stg_p_reply(array('error' => 'Could not find that card.'), 404);
            }
            $note = isset($p['note']) ? stg_p_clean($p['note'], 200) : '';
            $name = html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8');

            if (!empty($p['token']) && stg_player_token_ok($id, (string) $p['token'])) {
                wp_trash_post($id);   // recoverable from the bin for 30 days
                wp_mail(stg_player_notify_to(), 'Player card removed — ' . $name,
                    $name . " removed their own card using their edit link." . ($note !== '' ? "\n\nNote: " . $note : '')
                    . "\n\nIt is in the bin if it needs restoring: " . admin_url('edit.php?post_status=trash&post_type=stg_player'));
                return stg_p_reply(array('ok' => true, 'removed' => true));
            }

            update_post_meta($id, '_stg_remove', array('note' => $note, 'time' => time()));
            stg_player_notify_admin('Removal request — ' . $name, array('Someone has asked for ' . $name . '\'s card to be removed.' . ($note !== '' ? ' Note: ' . $note : '')));
            return stg_p_reply(array('ok' => true, 'removed' => false));
        },
    ));

    // With a valid edit link: load my card
    register_rest_route('stingers/v1', '/players/mine', array(
        'methods'             => 'GET',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $id   = (int) $req->get_param('id');
            $post = $id ? get_post($id) : null;
            if (!$post || $post->post_type !== 'stg_player' || !in_array($post->post_status, array('publish', 'draft'), true) || !stg_player_token_ok($id, (string) $req->get_param('token'))) {
                return stg_p_reply(array('error' => 'That edit link has expired or is not right. Ask for a fresh one.'), 403);
            }
            return stg_p_reply(array('player' => stg_player_public($post)));
        },
    ));

    // With a valid edit link: save straight to the live card
    register_rest_route('stingers/v1', '/players/save', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true',
        'callback'            => function (WP_REST_Request $req) {
            $p    = $req->get_params();
            $id   = isset($p['player_id']) ? (int) $p['player_id'] : 0;
            $post = $id ? get_post($id) : null;
            if (!$post || $post->post_type !== 'stg_player' || !in_array($post->post_status, array('publish', 'draft'), true) || !(stg_player_is_admin() || stg_player_token_ok($id, isset($p['token']) ? (string) $p['token'] : ''))) {
                return stg_p_reply(array('error' => 'That edit link has expired or is not right. Ask for a fresh one.'), 403);
            }
            $by_admin = stg_player_is_admin();
            if (!$by_admin && !stg_p_rate_ok('psave', 20, 3600)) { return stg_p_reply(array('error' => 'Easy on the save button. Try again shortly.'), 429); }
            $name = isset($p['name']) ? stg_p_clean($p['name'], 60) : '';
            if ($name === '') { return stg_p_reply(array('error' => 'The card needs a name.'), 400); }
            $before = stg_player_public($post);
            $photos = stg_player_merge_photos($id, isset($p['keep']) ? $p['keep'] : '', $req->get_file_params());
            stg_player_apply($id, $name, stg_player_input($p), $photos);
            $was_hidden = ($post->post_status === 'draft');
            if ($was_hidden) { wp_update_post(array('ID' => $id, 'post_status' => 'publish')); }   // first save puts the card up
            $after  = stg_player_public(get_post($id));

            $changes = array();
            $labels  = array_merge(array('name' => 'Name'), stg_player_field_labels());
            foreach ($labels as $key => $label) {
                if ((string) $before[$key] !== (string) $after[$key]) {
                    $changes[] = $label . ":\n  was: " . ($before[$key] === '' ? '(empty)' : $before[$key]) . "\n  now: " . ($after[$key] === '' ? '(empty)' : $after[$key]);
                }
            }
            if (wp_list_pluck($before['photos'], 'id') !== wp_list_pluck($after['photos'], 'id')) {
                $changes[] = 'Photos: changed (now ' . count($after['photos']) . ')';
            }
            if ($changes && !$by_admin) {   // no need to tell the admin about their own edits
                wp_mail(
                    stg_player_notify_to(),
                    ($was_hidden ? 'New player card is up — ' : 'Player card edited — ') . $after['name'],
                    $before['name'] . ($was_hidden ? " filled in their card for the first time using their edit link. It is now live.\n\n" : " changed their own card using their edit link. It is already live.\n\n") . implode("\n\n", $changes)
                    . "\n\nSee it: " . home_url('/players/') . "\nFix or undo it: " . admin_url('post.php?post=' . (int) $id . '&action=edit')
                );
            }
            return stg_p_reply(array('ok' => true, 'player' => $after));
        },
    ));
});

/* ---------- admin: approvals ---------- */

function stg_player_waiting() {
    $new   = get_posts(array('post_type' => 'stg_player', 'post_status' => 'pending', 'numberposts' => 100));
    $edits = get_posts(array('post_type' => 'stg_player', 'post_status' => 'publish', 'numberposts' => 100, 'meta_key' => '_stg_pending', 'meta_compare' => 'EXISTS'));
    return array($new, $edits);
}

function stg_player_removals() {
    return get_posts(array('post_type' => 'stg_player', 'post_status' => 'publish', 'numberposts' => 100, 'meta_key' => '_stg_remove', 'meta_compare' => 'EXISTS'));
}

add_action('admin_menu', function () {
    list($new, $edits) = stg_player_waiting();
    $n     = count($new) + count($edits) + count(stg_player_removals());
    $label = 'Approvals' . ($n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '');
    add_submenu_page('edit.php?post_type=stg_player', 'Player card approvals', $label, 'edit_posts', 'stg-approvals', 'stg_player_approvals_page');
});

function stg_player_thumbs($ids) {
    $html = '';
    foreach ((array) $ids as $aid) {
        $url = wp_get_attachment_image_url((int) $aid, 'medium');
        if ($url) { $html .= '<img src="' . esc_url($url) . '" alt="" style="height:110px;width:auto;border-radius:4px;margin:0 6px 6px 0;vertical-align:top">'; }
    }
    return $html ? $html : '<em>No photos</em>';
}

function stg_player_decide_form($post_id, $kind, $approve_extra = '') {
    $out = '';
    foreach (array('approve' => array('Approve', 'button button-primary'), 'reject' => array('Reject', 'button')) as $decision => $ui) {
        $out .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="display:inline-block;margin-right:8px">'
              . '<input type="hidden" name="action" value="stg_player_decide">'
              . '<input type="hidden" name="post_id" value="' . (int) $post_id . '">'
              . '<input type="hidden" name="kind" value="' . esc_attr($kind) . '">'
              . '<input type="hidden" name="decision" value="' . esc_attr($decision) . '">'
              . wp_nonce_field('stg_player_decide_' . (int) $post_id, '_wpnonce', true, false)
              . ($decision === 'approve' ? $approve_extra : '')
              . '<button type="submit" class="' . esc_attr($ui[1]) . '">' . esc_html($ui[0]) . '</button></form>';
    }
    return $out;
}

function stg_player_approvals_page() {
    if (!current_user_can('edit_posts')) { return; }
    list($new, $edits) = stg_player_waiting();
    $labels = stg_player_field_labels();
    echo '<div class="wrap"><h1>Player card approvals</h1>';
    if (isset($_GET['done'])) { echo '<div class="notice notice-success is-dismissible"><p>Done.</p></div>'; }
    $removals = stg_player_removals();
    if (!$new && !$edits && !$removals) { echo '<p>Nothing waiting. Everyone is behaving.</p></div>'; return; }

    foreach ($removals as $post) {
        $r = get_post_meta($post->ID, '_stg_remove', true);
        echo '<div class="card" style="max-width:900px;padding:16px 20px;border-left:4px solid #d63638"><h2>Removal requested: ' . esc_html(get_the_title($post)) . '</h2>';
        echo '<p>' . stg_player_thumbs(stg_player_photo_ids($post->ID)) . '</p>';
        if (is_array($r) && !empty($r['note'])) { echo '<p><strong>Note:</strong> ' . esc_html($r['note']) . '</p>'; }
        echo '<p class="description">Anyone can send this request, so check it is really from them. Approving moves the card to the bin (restorable for 30 days). Rejecting leaves the card up.</p>';
        echo stg_player_decide_form($post->ID, 'remove') . '</div>';
    }

    foreach ($new as $post) {
        echo '<div class="card" style="max-width:900px;padding:16px 20px"><h2>New card: ' . esc_html(get_the_title($post)) . '</h2>';
        echo '<p>' . stg_player_thumbs(stg_player_photo_ids($post->ID)) . '</p><table class="widefat striped" style="margin-bottom:14px"><tbody>';
        foreach ($labels as $key => $label) {
            echo '<tr><th style="width:220px">' . esc_html($label) . '</th><td>' . nl2br(esc_html((string) get_post_meta($post->ID, 'stg_' . $key, true))) . '</td></tr>';
        }
        echo '<tr><th>Email (private)</th><td>' . esc_html((string) get_post_meta($post->ID, '_stg_email', true)) . '</td></tr></tbody></table>';
        echo stg_player_decide_form($post->ID, 'new') . '<p class="description"><strong>Check the email above before approving.</strong> Approving publishes the card and sends an edit link to that address, and whoever holds that inbox can then change the card. If you do not recognise it, reject, or approve and then change the email on the card.</p></div>';
    }

    foreach ($edits as $post) {
        $pend = get_post_meta($post->ID, '_stg_pending', true);
        if (!is_array($pend)) { continue; }
        echo '<div class="card" style="max-width:900px;padding:16px 20px"><h2>Changes to: ' . esc_html(get_the_title($post)) . '</h2>';
        echo '<table class="widefat striped" style="margin-bottom:14px"><thead><tr><th style="width:220px"></th><th>Now</th><th>Wants</th></tr></thead><tbody>';
        $rows = array(array('Name', html_entity_decode(get_the_title($post), ENT_QUOTES, 'UTF-8'), isset($pend['name']) ? $pend['name'] : ''));
        foreach ($labels as $key => $label) {
            $rows[] = array($label, (string) get_post_meta($post->ID, 'stg_' . $key, true), isset($pend['fields'][$key]) ? (string) $pend['fields'][$key] : '');
        }
        foreach ($rows as $r) {
            $changed = ($r[1] !== $r[2]);
            echo '<tr><th>' . esc_html($r[0]) . '</th><td>' . nl2br(esc_html($r[1])) . '</td><td' . ($changed ? ' style="background:#fff8e5;font-weight:600"' : '') . '>' . nl2br(esc_html($r[2])) . '</td></tr>';
        }
        echo '<tr><th>Photos</th><td>' . stg_player_thumbs(stg_player_photo_ids($post->ID)) . '</td><td>' . stg_player_thumbs(isset($pend['photos']) ? $pend['photos'] : array()) . '</td></tr>';
        $on_file = (string) get_post_meta($post->ID, '_stg_email', true);
        echo '<tr><th>Email on the card (private)</th><td colspan="2">' . ($on_file !== '' ? esc_html($on_file) : '<em>None. Nobody can request an edit link for this card yet.</em>') . '</td></tr>';
        $extra = '';
        if (!empty($pend['email'])) {
            echo '<tr><th>Email given with this request</th><td colspan="2">' . esc_html($pend['email']) . ' <em>(anyone can type any email here, so treat it as a claim, not proof)</em></td></tr>';
            if ($on_file === '') {
                $extra = '<label style="display:block;margin:0 0 8px"><input type="checkbox" name="use_email" value="1"> I know this is really them: put <strong>' . esc_html($pend['email']) . '</strong> on the card so they can edit it themselves</label>';
            }
        }
        echo '</tbody></table>' . stg_player_decide_form($post->ID, 'edit', $extra)
           . '<p class="description">The edit link only ever goes to the email on the card. Change that email by opening the card under Player Cards.</p></div>';
    }
    echo '</div>';
}

add_action('admin_post_stg_player_decide', function () {
    $post_id  = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
    $kind     = isset($_POST['kind']) ? sanitize_key($_POST['kind']) : '';
    $decision = isset($_POST['decision']) ? sanitize_key($_POST['decision']) : '';
    if (!current_user_can('edit_posts')) { wp_die('Not allowed.'); }
    check_admin_referer('stg_player_decide_' . $post_id);
    $post = get_post($post_id);
    if ($post && $post->post_type === 'stg_player') {
        if ($kind === 'new' && $post->post_status === 'pending') {
            if ($decision === 'approve') {
                wp_publish_post($post_id);
                stg_player_send_link($post_id, 'Your player card has been approved and is now on the site. Have a look, then fix whatever you got wrong.');
            } else {
                stg_player_drop_photos(stg_player_photo_ids($post_id));
                wp_trash_post($post_id);
            }
        } elseif ($kind === 'remove') {
            delete_post_meta($post_id, '_stg_remove');
            if ($decision === 'approve') { wp_trash_post($post_id); }
        } elseif ($kind === 'edit') {
            $pend = get_post_meta($post_id, '_stg_pending', true);
            if (is_array($pend)) {
                if ($decision === 'approve') {
                    if (!empty($_POST['use_email']) && !empty($pend['email']) && is_email($pend['email']) && !get_post_meta($post_id, '_stg_email', true)) {
                        update_post_meta($post_id, '_stg_email', sanitize_email($pend['email']));
                    }
                    stg_player_apply($post_id, isset($pend['name']) ? $pend['name'] : '', isset($pend['fields']) ? $pend['fields'] : array(), isset($pend['photos']) ? $pend['photos'] : null);
                    stg_player_send_link($post_id, 'The changes to your player card have been approved and are live.');
                } else {
                    stg_player_drop_photos(array_diff(isset($pend['photos']) ? (array) $pend['photos'] : array(), stg_player_photo_ids($post_id)));
                }
                delete_post_meta($post_id, '_stg_pending');
            }
        }
    }
    wp_safe_redirect(admin_url('edit.php?post_type=stg_player&page=stg-approvals&done=1'));
    exit;
});

/* ---------- admin: edit a card by hand ---------- */

add_action('add_meta_boxes', function () {
    add_meta_box('stg_player_box', 'Card details', 'stg_player_meta_box', 'stg_player', 'normal', 'high');
});

function stg_player_meta_box($post) {
    wp_nonce_field('stg_player_box_' . $post->ID, 'stg_player_box_nonce');
    echo '<p class="description">The title above is the player\'s name. Players can change all of this themselves through their edit link.</p><table class="form-table"><tbody>';
    foreach (stg_player_field_labels() as $key => $label) {
        $val = (string) get_post_meta($post->ID, 'stg_' . $key, true);
        echo '<tr><th><label for="stg_' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
        if ($key === 'age') {
            echo '<select id="stg_age" name="stg[age]"><option value="">—</option>';
            foreach (stg_age_brackets() as $b) { echo '<option value="' . esc_attr($b) . '"' . selected($val, $b, false) . '>' . esc_html($b) . '</option>'; }
            echo '</select>';
        } elseif ($key === 'bio') {
            echo '<textarea id="stg_bio" name="stg[bio]" rows="4" class="large-text">' . esc_textarea($val) . '</textarea>';
        } else {
            echo '<input type="text" id="stg_' . esc_attr($key) . '" name="stg[' . esc_attr($key) . ']" value="' . esc_attr($val) . '" class="regular-text">';
        }
        echo '</td></tr>';
    }
    echo '<tr><th><label for="stg_email">Email (private, for their edit link)</label></th><td><input type="email" id="stg_email" name="stg_email" value="' . esc_attr((string) get_post_meta($post->ID, '_stg_email', true)) . '" class="regular-text"></td></tr>';
    echo '<tr><th>Photos</th><td>';
    $ids = stg_player_photo_ids($post->ID);
    if (!$ids) { echo '<em>None yet. Players add up to three through their edit link.</em>'; }
    foreach ($ids as $aid) {
        $url = wp_get_attachment_image_url($aid, 'medium');
        if (!$url) { continue; }
        echo '<label style="display:inline-block;margin:0 10px 10px 0;text-align:center"><img src="' . esc_url($url) . '" alt="" style="height:120px;width:auto;border-radius:4px;display:block"><input type="checkbox" name="stg_remove_photo[]" value="' . (int) $aid . '"> remove</label>';
    }
    echo '</td></tr></tbody></table>';
}

add_action('save_post_stg_player', function ($post_id) {
    if (!isset($_POST['stg_player_box_nonce']) || !wp_verify_nonce($_POST['stg_player_box_nonce'], 'stg_player_box_' . $post_id)) { return; }
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) { return; }
    $fields = stg_player_input(isset($_POST['stg']) && is_array($_POST['stg']) ? wp_unslash($_POST['stg']) : array());
    foreach ($fields as $key => $val) { update_post_meta($post_id, 'stg_' . $key, $val); }
    $email = isset($_POST['stg_email']) ? sanitize_email(wp_unslash($_POST['stg_email'])) : '';
    update_post_meta($post_id, '_stg_email', ($email && is_email($email)) ? $email : '');
    if (!empty($_POST['stg_remove_photo']) && is_array($_POST['stg_remove_photo'])) {
        $remove = array_map('intval', $_POST['stg_remove_photo']);
        $keep   = array_values(array_diff(stg_player_photo_ids($post_id), $remove));
        update_post_meta($post_id, '_stg_photos', $keep);
        stg_player_drop_photos($remove);
    }
});
