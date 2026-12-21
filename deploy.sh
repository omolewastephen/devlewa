#!/usr/bin/env bash
# Deploy devlewa.online: upload the committed site files to public_html over SFTP.
#
# Usage (Git Bash, from the project folder):  ./deploy.sh          upload
#                                             ./deploy.sh --dry    list what would go up
#
# Needs the "devlewa" host in ~/.ssh/config (163.61.237.11, port 22, user devlewa1,
# key ~/.ssh/devlewa_ed25519). Shell access is off on the account; SFTP works.
# Only index.html, 404.html, robots/sitemap files and assets/ are sent, exactly as committed
# in HEAD, so work in progress and project notes (CLAUDE.md, UNVIBE.md, docs/) never go live.
# Nothing on the server is deleted; cPanel's own files (.htaccess, php.ini, .well-known) are left alone.
set -euo pipefail
cd "$(dirname "$0")"

HOST="devlewa"
REMOTE="public_html"

if [ -n "$(git status --porcelain)" ]; then
  echo "Uncommitted changes. Commit (and push) first, so the live site matches GitHub." >&2
  git status --short >&2
  exit 1
fi

files=$(git ls-files -- index.html 404.html robots.txt sitemap.xml site.webmanifest assets)
dirs=$(printf '%s\n' $files | xargs -n1 dirname | sort -u | grep -v '^\.$' || true)

batch=$(mktemp)
trap 'rm -f "$batch"' EXIT
{
  # Parent folders first; "-" lets mkdir fail quietly when the folder already exists.
  for d in $dirs; do
    path=""
    IFS=/ read -ra parts <<< "$d"
    for part in "${parts[@]}"; do
      path="${path:+$path/}$part"
      echo "-mkdir $REMOTE/$path"
    done
  done | awk '!seen[$0]++'
  for f in $files; do echo "put \"$f\" \"$REMOTE/$f\""; done
} > "$batch"

count=$(printf '%s\n' $files | wc -l | tr -d ' ')
echo "Deploying $(git rev-parse --short HEAD) to $HOST:$REMOTE ($count files)"
if [ "${1:-}" = "--dry" ]; then cat "$batch"; exit 0; fi

# Existing folders make "-mkdir" report "Failure"; that is expected, so hide just those lines.
sftp -q -b "$batch" -o BatchMode=yes "$HOST" > /dev/null 2> >(grep -v '^remote mkdir' >&2)
echo "Done: https://devlewa.online"
