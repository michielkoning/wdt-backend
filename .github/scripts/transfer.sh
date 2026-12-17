#!/usr/bin/env bash
set -euo pipefail
[[ $SSH_HOST =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ && $SSH_USER =~ ^[a-zA-Z0-9_][a-zA-Z0-9_-]*$ ]] || { echo "Invalid SSH_HOST or SSH_USER" >&2; exit 1; }
[[ $SSH_PORT =~ ^[0-9]{1,5}$ && $DEPLOY_PATH =~ ^/[a-zA-Z0-9._/-]+/wp-content/themes/wdt$ ]] || { echo "Invalid SSH_PORT or DEPLOY_PATH" >&2; exit 1; }
[[ $WP_URL =~ ^https://[a-zA-Z0-9.-]+(/[a-zA-Z0-9._/-]+)?$ ]] || { echo "Invalid WP_URL" >&2; exit 1; }
: "${SSH_PRIVATE_KEY:?Missing private key}" "${SSH_KNOWN_HOSTS:?Missing verified host key}"

umask 077
keys=$(mktemp -d)
trap 'rm -rf -- "$keys"' EXIT
printf '%s\n' "$SSH_PRIVATE_KEY" > "$keys/id"
printf '%s\n' "$SSH_KNOWN_HOSTS" > "$keys/known_hosts"
unset SSH_PRIVATE_KEY SSH_KNOWN_HOSTS

# Unpack the prepared release outside the web root.
remote=$(cat <<'REMOTE'
set -eu
umask 077
work=$(mktemp -d "$HOME/.wdt-deploy.XXXXXXXX")
trap 'rm -rf -- "$work"' EXIT
cd "$work"
tar -xf -
bash .github/scripts/deploy.sh "$@"
REMOTE
)
tar -C "$RUNNER_TEMP/wdt" -cf - . -C "$GITHUB_WORKSPACE" .github/scripts/deploy.sh |
  ssh -T -p "$SSH_PORT" -i "$keys/id" -o BatchMode=yes -o IdentitiesOnly=yes \
    -o ConnectTimeout=15 -o StrictHostKeyChecking=yes -o UserKnownHostsFile="$keys/known_hosts" \
    "$SSH_USER@$SSH_HOST" "set -- '$DEPLOY_PATH' '$WP_URL' '$PREFLIGHT'; $remote"
if [[ $PREFLIGHT == false ]]; then
  echo "deployed=true" >> "$GITHUB_OUTPUT"
fi
