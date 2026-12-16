#!/usr/bin/env bash
# Shared by deployment and one-time migrations. Caller enables pipefail.
timestamp_pattern='[0-9]{4}-[0-9]{2}-[0-9]{2}_[0-9]{2}-[0-9]{2}-[0-9]{2}Z'
version_pattern='[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.-]+)?(\+[0-9A-Za-z.-]+)?'

backup_filename() {
  local theme=$1 stamp=$2 version
  [[ $stamp =~ ^$timestamp_pattern$ && -d $theme && ! -L $theme ]] || return 1
  [[ -f $theme/functions.php && -f $theme/index.php && -f $theme/style.css ]] || return 1
  grep -Eq '^Theme Name:[[:space:]]+WDT([[:space:]]|$)' "$theme/style.css" || return 1
  version=$(sed -n 's/^Version:[[:space:]]*//p' "$theme/style.css") || return 1
  [[ $version =~ ^$version_pattern$ ]] || return 1
  printf 'wdt-%s_%s.tar.gz\n' "$version" "$stamp"
}

# Publish a fully verified archive without overwriting an existing file.
# Leave the source intact until the caller explicitly removes it.
archive_backup() (
  local folder=$1 archive=$2 scratch
  [[ ! -L $folder && ! -e $archive && ! -L $archive ]] || return 1
  scratch=$(mktemp -d "$folder/.verify.XXXXXXXX") || return 1
  trap 'rm -rf -- "$scratch"' EXIT
  tar -czf "$scratch/theme.tar.gz" -C "$folder" wdt || return 1
  gzip -t "$scratch/theme.tar.gz" || return 1
  tar -xzf "$scratch/theme.tar.gz" -C "$scratch" || return 1
  diff -r "$folder/wdt" "$scratch/wdt" || return 1
  ln "$scratch/theme.tar.gz" "$archive" || return 1
  echo "Verified theme archive: $archive"
)

prune_backups() (
  local root=$1 current=$2 file stamp
  local pattern="^wdt-${version_pattern}_(${timestamp_pattern})[.]tar[.]gz$"
  cd "$root" || return 1

  # Keep the new archive and four others, ordered by UTC timestamp across versions.
  for file in wdt-*.tar.gz; do
    [[ -f $file && ! -L $file && $file != "$current" ]] || continue
    [[ $file =~ $pattern ]] || continue
    stamp=${file#*_}
    printf '%s %s\n' "$stamp" "$file"
  done | LC_ALL=C sort -r | tail -n +5 | while read -r stamp file; do
    rm -- "$file" || return 1
    echo "Removed old WDT backup: $file"
  done
)
