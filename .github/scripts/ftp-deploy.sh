#!/usr/bin/env bash
# Uploads the staged site to the FTP server over FTPS: only files that changed since the
# last successful deploy, each retried on its own, and deletes files removed from the repo.
#
# Usage: ftp-deploy.sh SITE_DIR
# Env:   FTP_SERVER, FTP_USERNAME, LFTP_PASSWORD, FTP_SERVER_DIR (e.g. /htdocs)
#        optional: LFTP_DEBUG=1 (log the FTP conversation; lftp masks the password),
#                  DRY_RUN=1 (only print what would change), FTP_TRIES (default 5)
#
# Why not a one-shot sync: InfinityFree's FTP server aborts transfers now and then (451), leaves an
# aborted upload behind as a 0-byte, mode-000 file that can't be overwritten (553), and rewrites
# uploaded PNGs (lossless, metadata stripped), so remote sizes can't confirm an upload. Instead a
# list of the deployed files' SHA-256 hashes is kept on the server (.deploy-manifest, hidden by
# .htaccess) and written only after everything succeeded; a failed deploy is resumed next time.
set -euo pipefail

site=${1:?usage: ftp-deploy.sh SITE_DIR}
dir=${FTP_SERVER_DIR%/}                     # no trailing slash
tries=${FTP_TRIES:-5}
manifest=.deploy-manifest
work=$(mktemp -d)

# One fresh lftp session per call; its exit status is that of the last command.
ftp() {
  lftp -c "${LFTP_DEBUG:+debug -t 3;}
    set ftp:ssl-force yes; set ftp:ssl-protect-data yes; set ssl:verify-certificate yes
    set ftp:passive-mode yes; set net:timeout 20; set net:max-retries 3; set net:reconnect-interval-base 3
    open --env-password -u \"$FTP_USERNAME\" \"ftp://$FTP_SERVER\"
    $1" < /dev/null   # never read the file lists the callers loop over
}

# put LOCAL REMOTE: upload with retries. From the second try on, delete the remote file first,
# because an aborted upload leaves a file that can't be overwritten.
put() {
  local src=$1 dst=$2 parent=${2%/*} t pre
  for ((t = 1; t <= tries; t++)); do
    pre=""; ((t > 1)) && pre="rm -f \"$dst\";"
    if ftp "mkdir -p -f \"$parent\"; $pre put \"$src\" -o \"$dst\""; then return 0; fi
    echo "  try $t of $tries failed for $dst" >&2
    sleep $((t * 3))
  done
  return 1
}

del() {
  local t
  for ((t = 1; t <= tries; t++)); do
    ftp "rm -f \"$1\"" && return 0
    echo "  try $t of $tries failed to delete $1" >&2
    sleep $((t * 3))
  done
  return 1
}

# Hashes of what should be live. config.local.php holds secrets: never listed, always uploaded.
(cd "$site" && find . -type f ! -path ./config.local.php -print0 | sort -z | xargs -0 sha256sum | sed 's#  \./#  #') > "$work/local"

# Hashes of what was live after the last successful deploy (none on the first deploy).
: > "$work/remote"
for ((t = 1; t <= 3; t++)); do
  if ftp "cat \"$dir/$manifest\"" > "$work/remote" 2> "$work/err"; then break; fi
  : > "$work/remote"
  if grep -qE '550|No such file' "$work/err"; then echo "No $manifest on the server yet: uploading every file."; break; fi
  ((t == 3)) && echo "Could not read $manifest; uploading every file." >&2
  sleep 3
done

awk -F'  ' 'FILENAME == ARGV[1] { live[$2] = $1; next } live[$2] != $1 { print $2 }' "$work/remote" "$work/local" > "$work/upload"
[ -f "$site/config.local.php" ] && echo config.local.php >> "$work/upload"
awk -F'  ' 'FILENAME == ARGV[1] { want[$2] = 1; next } !($2 in want) { print $2 }' "$work/local" "$work/remote" > "$work/delete"

echo "To upload ($(wc -l < "$work/upload")):"; sed 's/^/  /' "$work/upload"
echo "To delete ($(wc -l < "$work/delete")):"; sed 's/^/  /' "$work/delete"
[ -n "${DRY_RUN:-}" ] && exit 0

failed=0
while IFS= read -r f; do
  if put "$site/$f" "$dir/$f"; then echo "uploaded $f"; else echo "::error::Could not upload $f"; failed=1; fi
done < "$work/upload"
while IFS= read -r f; do
  if del "$dir/$f"; then echo "deleted $f"; else echo "::error::Could not delete $f"; failed=1; fi
done < "$work/delete"

if ((failed)); then
  echo "::error::Some files failed; the server keeps the previous $manifest, so re-running the deploy finishes the job."
  exit 1
fi
put "$work/local" "$dir/$manifest"
echo "Deploy complete."
