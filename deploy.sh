#!/usr/bin/env bash
# Deploy devlewa.online over SFTP.
#
# Usage (Git Bash, from the project folder):  ./deploy.sh          sync, build, upload
#                                             ./deploy.sh --dry    list what would go up
#
# Needs the "devlewa" host in ~/.ssh/config (163.61.237.11, port 22, user devlewa1,
# key ~/.ssh/devlewa_ed25519) and PHP on this computer (XAMPP) for the local build.
# Shell access is off on the account; SFTP works.
#
# The admin panel at /admin edits the live content on the server. So every deploy first:
#   1. downloads the live content (~/devlewa-data/site.json) and uploaded images,
#   2. if they changed, rebuilds index.html locally and commits them ("Sync content from the admin panel"),
# then uploads the committed files:
#   index.html, 404.html, robots.txt, assets/  -> public_html/
#   admin/, api/                               -> public_html/admin, public_html/api
#   app/                                       -> ~/devlewa-app (outside the web root)
#   content/site.json                          -> ~/devlewa-app/seed-site.json (only used if the live content is missing)
# Leads, the password and content history live in ~/devlewa-data and are never touched.
set -euo pipefail
cd "$(dirname "$0")"

HOST="devlewa"
SFTP=(sftp -q -o BatchMode=yes)

if [ -n "$(git status --porcelain)" ]; then
  echo "Uncommitted changes. Commit (and push) first, so the live site matches GitHub." >&2
  git status --short >&2
  exit 1
fi

# 1. Bring down edits made in the admin panel
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
printf -- '-get devlewa-data/site.json %s/site.json\n-get -r public_html/assets/uploads %s/\n' "$tmp" "$tmp" \
  | "${SFTP[@]}" -b - "$HOST" > /dev/null 2>&1 || true

if [ -s "$tmp/site.json" ] && ! cmp -s "$tmp/site.json" content/site.json; then
  echo "The live content was edited in the admin panel. Bringing it into the repo first."
  cp "$tmp/site.json" content/site.json
  if [ -d "$tmp/uploads" ]; then mkdir -p assets/uploads; cp -R "$tmp/uploads/." assets/uploads/; fi
  php app/build.php
  git add content/site.json index.html assets/js/content.js
  [ -d assets/uploads ] && git add assets/uploads
  git commit -q -m "Sync content from the admin panel"
  git push -q origin main
  echo "Committed and pushed: Sync content from the admin panel"
elif [ -d "$tmp/uploads" ] && [ -n "$(ls -A "$tmp/uploads" 2>/dev/null | grep -v '^\.htaccess$' || true)" ]; then
  mkdir -p assets/uploads; cp -R "$tmp/uploads/." assets/uploads/
  if [ -n "$(git status --porcelain assets/uploads)" ]; then
    git add assets/uploads && git commit -q -m "Sync uploaded images from the admin panel" && git push -q origin main
    echo "Committed and pushed: Sync uploaded images from the admin panel"
  fi
fi

# 2. The page must match the content: rebuild and refuse to deploy a stale index.html
php app/build.php > /dev/null
if [ -n "$(git status --porcelain index.html assets/js/content.js)" ]; then
  echo "index.html was out of date with content/site.json. It has been rebuilt; commit it and run again." >&2
  git status --short >&2
  exit 1
fi

# 3. Upload
batch="$tmp/batch"
{
  echo "-mkdir devlewa-app"; echo "-mkdir devlewa-app/partials"; echo "-mkdir devlewa-data"; echo "-chmod 700 devlewa-data"
  for d in $(git ls-files -- assets admin api | xargs -n1 dirname | sort -u); do
    path=""
    IFS=/ read -ra parts <<< "$d"
    for part in "${parts[@]}"; do path="${path:+$path/}$part"; echo "-mkdir public_html/$path"; done
  done | awk '!seen[$0]++'
  for f in $(git ls-files -- index.html 404.html robots.txt assets admin api); do echo "put \"$f\" \"public_html/$f\""; done
  for f in $(git ls-files -- app); do echo "put \"$f\" \"devlewa-app/${f#app/}\""; done
  echo "put \"content/site.json\" \"devlewa-app/seed-site.json\""
} > "$batch"

count=$(grep -c '^put' "$batch")
echo "Deploying $(git rev-parse --short HEAD) to $HOST ($count files)"
if [ "${1:-}" = "--dry" ]; then cat "$batch"; exit 0; fi

# Existing folders make "-mkdir" report "Failure"; that is expected, so hide just those lines.
"${SFTP[@]}" -b "$batch" "$HOST" > /dev/null 2> >(grep -v '^remote mkdir\|^Couldn.t create directory' >&2)
echo "Done: https://devlewa.online  ·  admin: https://devlewa.online/admin/"
