#!/usr/bin/env bash
# Executed on Vimexx inside a private staging directory.
set -euo pipefail
umask 077
source "$(dirname "${BASH_SOURCE[0]}")/backups.sh"

fail() {
  echo "$1" >&2
  exit 1
}

live=${1:?Missing theme path}
url=${2:?Missing WordPress URL}
preflight=${3:?Missing deployment mode}
[[ $preflight == true || $preflight == false ]] || fail "Invalid deployment mode"
[[ $live == "$HOME"/*/wp-content/themes/wdt && -d $live && ! -L $live ]] || fail "Expected an existing, non-symlink WDT directory under HOME"
[[ $(cd "$live" && pwd -P) == "$live" && -w ${live%/*} ]] || fail "Check the canonical theme path and parent directory permissions"
[[ -f $live/functions.php && -f $live/index.php && -f $live/style.css ]] || fail "Missing live theme files"
grep -Eq '^Theme Name:[[:space:]]+WDT([[:space:]]|$)' "$live/style.css"
[[ -f index.php && -s functions.php && -s style.css && -s screenshot.png && -d inc && -s languages/nl_NL.mo ]] || fail "Incomplete theme archive"
# Use same-filesystem renames so a failed copy cannot leave a partial theme.
php -r 'exit(PHP_VERSION_ID >= 80000 && stat(".")["dev"] === stat($argv[1])["dev"] ? 0 : 1);' "$live"
find functions.php index.php inc -name '*.php' -print0 | xargs -0 -n1 php -l

health() {
  curl -fsS --max-time 12 --retry 2 --retry-max-time 30 \
    "${url%/}/wp-json/wp/v2/shows/?per_page=1&_fields=id&wdt_check=$(date +%s)" |
    php -r '$items = json_decode(stream_get_contents(STDIN)); exit(is_array($items) && (!$items || isset($items[0]->id)) ? 0 : 1);'
}

stamp=$(date -u +%Y-%m-%d_%H-%M-%SZ)
filename=$(backup_filename "$live" "$stamp") || fail "Invalid WDT theme version or backup timestamp"
for tool in tar gzip diff ln; do
  command -v "$tool" >/dev/null || fail "Missing backup tool: $tool"
done

if [[ $preflight == true ]]; then
  health
  echo 'Preflight passed. The live theme is unchanged.'
  exit 0
fi

mkdir release
mv functions.php index.php style.css screenshot.png inc languages release/
chmod -R u=rwX,go=rX release
backup_root="$HOME/wdt-backups"
[[ ! -L $backup_root ]] || fail "Backup directory cannot be a symlink"
mkdir -p -m 700 "$backup_root"
backup="$backup_root/$stamp"
archive="$backup_root/$filename"
[[ ! -e $archive && ! -L $archive ]] || fail "Backup archive already exists"
# Fail before touching the live theme if the timestamp is already in use.
mkdir -m 700 "$backup"
echo "Temporary rollback copy: $backup/wdt"

rollback() {
  if [[ -d $backup/wdt ]]; then
    echo 'Restoring the previous theme.' >&2
    if [[ -d $live ]]; then
      mv "$live" "$backup/failed" || return 1
    fi
    mv "$backup/wdt" "$live" || return 1
  fi
}
trap rollback EXIT
trap 'exit 1' HUP INT TERM
mv "$live" "$backup/wdt"
mv release "$live"
health
trap - EXIT HUP INT TERM
echo 'Deployment and REST check passed.'

# Never discard the rollback copy or prune older backups if verification fails.
if archive_backup "$backup" "$archive"; then
  rm -rf -- "$backup/wdt" && rmdir -- "$backup" ||
    echo "::warning::Could not remove temporary backup: $backup" >&2
  prune_backups "$backup_root" "$filename" ||
    echo '::warning::Could not finish pruning old WDT backups.' >&2
else
  echo "::warning::Archive verification failed. Preserved original at $backup/wdt" >&2
fi
