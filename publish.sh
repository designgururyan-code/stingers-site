#!/bin/bash
# Publish the one-page site to cairnsstingers.com.au over SSH (key-based, no password).
#   ./publish.sh            build, upload page + assets, install the WordPress add-on, flush cache, verify
# Needs the `stingers` SSH alias (~/.ssh/config) and the key registered in SiteGround → Devs → SSH Keys Manager.
set -euo pipefail
cd "$(dirname "$0")"
R=www/cairnsstingers.com.au/public_html
SSH=(ssh -o BatchMode=yes stingers)

python3 upload/build.py

# WordPress add-ons (wp/*.php): lint each on the server before it goes live, and put the previous copy back if WordPress stops loading
"${SSH[@]}" "mkdir -p $R/wp-content/mu-plugins"
for f in wp/*.php; do
  n="$(basename "$f")"
  scp -q -o BatchMode=yes "$f" "stingers:$R/wp-content/mu-plugins/$n.new"
  "${SSH[@]}" "cd $R/wp-content/mu-plugins && php -l $n.new >/dev/null && { cp -p $n .$n.prev 2>/dev/null || true; } && mv $n.new $n && cd ~/$R && if ! wp eval 'echo 1;' >/dev/null 2>&1; then echo 'Add-on $n broke WordPress: rolling it back.'; cd wp-content/mu-plugins; if [ -f .$n.prev ]; then cp -p .$n.prev $n; else rm -f $n; fi; exit 1; fi"
done

rsync -az -e "ssh -o BatchMode=yes" upload/site/ "stingers:$R/"
"${SSH[@]}" "cd $R && wp sg purge 2>&1 | tail -1"

sleep 3
for u in https://cairnsstingers.com.au/ https://www.cairnsstingers.com.au/; do
  if curl -s -m 40 "$u" | cmp -s - upload/site/index.html; then echo "LIVE OK   $u"; else echo "MISMATCH  $u"; fi
done
if curl -s -m 40 https://cairnsstingers.com.au/players/ | cmp -s - upload/site/players/index.html; then echo "LIVE OK   players page"; else echo "MISMATCH  players page"; fi
