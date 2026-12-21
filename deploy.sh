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
# The admin panel at /admin edits the live content on the server. Every deploy first compares the live
# content and the repo's content with the content of the last deploy (seed-site.json):
#   - changed in the admin panel only: pulled into the repo, rebuilt and committed ("Sync content from the admin panel")
#   - changed in the repo only: the repo's content replaces the live content (old live copy kept in History)
#   - changed in both: stops and saves the live copy as content/site.live.json to merge by hand
# then uploads the committed files:
#   index.html, 404.html, robots.txt, assets/  -> public_html/
#   admin/, api/                               -> public_html/admin, public_html/api
#   app/                                       -> ~/devlewa-app (outside the web root)
#   content/site.json                          -> ~/devlewa-app/seed-site.json (the content as of this deploy)
#                                                 and ~/devlewa-data/site.json when the repo changed it
# Leads, the password and content history in ~/devlewa-data are never deleted.
set -euo pipefail
cd "$(dirname "$0")"

HOST="devlewa"
SFTP=(sftp -q -o BatchMode=yes)

if [ -n "$(git status --porcelain)" ]; then
  echo "Uncommitted changes. Commit (and push) first, so the live site matches GitHub." >&2
  git status --short >&2
  exit 1
fi

# 1. Reconcile the live content with the repo. seed-site.json on the server is the content as of the
#    last deploy, so it tells us which side changed since then.
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
printf -- '-get devlewa-data/site.json %s/live.json\n-get devlewa-app/seed-site.json %s/seed.json\n-get -r public_html/assets/uploads %s/\n' "$tmp" "$tmp" "$tmp" \
  | "${SFTP[@]}" -b - "$HOST" > /dev/null 2>&1 || true

push_content=0
if [ -s "$tmp/live.json" ]; then
  admin_changed=0; repo_changed=0
  if [ -s "$tmp/seed.json" ]; then
    cmp -s "$tmp/live.json" "$tmp/seed.json" || admin_changed=1
    cmp -s content/site.json "$tmp/seed.json" || repo_changed=1
  else
    cmp -s "$tmp/live.json" content/site.json || admin_changed=1
  fi
  if [ $admin_changed = 1 ] && [ $repo_changed = 1 ] && ! cmp -s "$tmp/live.json" content/site.json; then
    echo "The content was changed in the admin panel AND in the repo since the last deploy." >&2
    echo "Live copy saved as content/site.live.json. Merge the two into content/site.json, commit, and run again." >&2
    cp "$tmp/live.json" content/site.live.json
    exit 1
  elif [ $admin_changed = 1 ] && ! cmp -s "$tmp/live.json" content/site.json; then
    echo "The live content was edited in the admin panel. Bringing it into the repo first."
    cp "$tmp/live.json" content/site.json
    if [ -d "$tmp/uploads" ]; then mkdir -p assets/uploads; cp -R "$tmp/uploads/." assets/uploads/; fi
    php app/build.php
    git add content/site.json index.html assets/js/content.js
    [ -d assets/uploads ] && git add assets/uploads
    git commit -q -m "Sync content from the admin panel"
    git push -q origin main
    echo "Committed and pushed: Sync content from the admin panel"
  elif [ $repo_changed = 1 ]; then
    push_content=1
    echo "The repo has content changes; they will replace the live content (the live version is kept in the admin History)."
  fi
fi
if [ -d "$tmp/uploads" ] && [ -n "$(ls -A "$tmp/uploads" 2>/dev/null | grep -v '^\.htaccess$' || true)" ]; then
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
  if [ "$push_content" = 1 ]; then
    stamp=$(date +%Y%m%d-%H%M%S)-000000
    echo "-mkdir devlewa-data/history"
    echo "put \"$tmp/live.json\" \"devlewa-data/history/$stamp.json\""
    echo "put \"content/site.json\" \"devlewa-data/site.json\""
  fi
} > "$batch"

count=$(grep -c '^put' "$batch")
echo "Deploying $(git rev-parse --short HEAD) to $HOST ($count files)"
if [ "${1:-}" = "--dry" ]; then cat "$batch"; exit 0; fi

# Existing folders make "-mkdir" report "Failure"; that is expected, so hide just those lines.
"${SFTP[@]}" -b "$batch" "$HOST" > /dev/null 2> >(grep -v '^remote mkdir\|^Couldn.t create directory' >&2)
echo "Done: https://devlewa.online  ·  admin: https://devlewa.online/admin/"
