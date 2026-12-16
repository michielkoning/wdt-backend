#!/usr/bin/env bash
# Executed on Vimexx inside a private staging directory.
set -euo pipefail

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

prune_backups() (
  cd "$backup_root" || return 1
  local LC_ALL=C dir
  local -a previous=()

  # UTC names sort oldest first. Always reserve a slot for this deployment.
  for dir in ????-??-??_??-??-??Z; do
    [[ $dir =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}Z$ ]] || continue
    [[ $backup_root/$dir != "$backup" ]] || continue
    [[ -d $dir && ! -L $dir && -d $dir/wdt && ! -L $dir/wdt ]] || continue
    [[ -f $dir/wdt/functions.php && -f $dir/wdt/index.php && -f $dir/wdt/style.css ]] || continue
    grep -Eq '^Theme Name:[[:space:]]+WDT([[:space:]]|$)' "$dir/wdt/style.css" || continue
    previous+=( "$dir" )
  done

  (( ${#previous[@]} > 4 )) || return 0
  for dir in "${previous[@]:0:${#previous[@]}-4}"; do
    rm -rf -- "$dir/wdt" || return 1
    rmdir -- "$dir" || return 1
    echo "Removed old WDT backup: $dir"
  done
)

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
backup="$backup_root/$(date -u +%Y-%m-%d_%H-%M-%SZ)"
# Fail before touching the live theme if the timestamp is already in use.
mkdir -m 700 "$backup"
echo "Previous theme backup: $backup/wdt"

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

# A cleanup failure must never roll back a healthy deployment.
prune_backups || echo '::warning::Could not finish pruning old WDT backups.' >&2
