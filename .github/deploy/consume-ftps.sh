#!/usr/bin/env bash
set -euo pipefail
umask 077

export PATH="$HOME/.local/bin:$HOME/bin:/usr/local/bin:/usr/bin:/bin"
state="$HOME/.airvisamate-deploy"
inbox="$HOME/airvisamate-upload"
app="$HOME/airvisamate"

[[ -d "$inbox" ]] || exit 0
exec 9>"$state/deploy.lock"
flock -n 9 || exit 0

release="$(find "$inbox" -maxdepth 1 -type f -name '*.ready' -printf '%f\n' | sort -V | tail -n 1)"
[[ "$release" =~ ^([1-9][0-9]*-[1-9][0-9]*)\.ready$ ]] || exit 0
release="${BASH_REMATCH[1]}"
last="$(cat "$state/last-attempted" 2>/dev/null || true)"
if [[ -n "$last" && "$(printf '%s\n' "$last" "$release" | sort -V | head -n 1)" == "$release" ]]; then
    exit 0
fi

work="$(mktemp -d "$state/work.XXXXXXXX")"
result=failed
commit=unknown

finish() {
    rc=$?
    printf '%s %s\n' "$result" "$commit" > "$work/status"
    chmod 644 "$work/status"
    mv -f -- "$work/status" "$inbox/$release.status"
    if [[ "$result" == success ]]; then
        unlink "$inbox/$release.ready"
        unlink "$inbox/$release.sig"
        unlink "$inbox/$release.tar.gz"
        # Drop queued releases superseded by the one we just deployed.
        while IFS= read -r older; do
            [[ "$older" =~ ^[1-9][0-9]*-[1-9][0-9]*$ ]] || continue
            [[ "$(printf '%s\n' "$older" "$release" | sort -V | head -n 1)" == "$older" ]] || continue
            for extension in ready sig tar.gz; do
                if [[ -f "$inbox/$older.$extension" ]]; then
                    unlink "$inbox/$older.$extension"
                fi
            done
        done < <(find "$inbox" -maxdepth 1 -type f -name '*.ready' -printf '%f\n' | sed 's/\.ready$//')
    fi
    unlink "$work/release.ready"
    unlink "$work/release.sig"
    unlink "$work/release.tar.gz"
    rmdir "$work"
    exit "$rc"
}

cp -- "$inbox/$release.ready" "$work/release.ready"
cp -- "$inbox/$release.sig" "$work/release.sig"
cp -- "$inbox/$release.tar.gz" "$work/release.tar.gz"
trap finish EXIT

printf '%s\n' "$release" > "$state/last-attempted"
openssl pkeyutl -verify -pubin -inkey "$state/release-public.pem" -rawin \
    -in "$work/release.ready" -sigfile "$work/release.sig"
read -r signed_release digest commit extra < "$work/release.ready"
[[ "$signed_release" == "$release" && "$digest" =~ ^[a-f0-9]{64}$ && "$commit" =~ ^[a-f0-9]{40}$ && -z "$extra" ]]
printf '%s  %s\n' "$digest" "$work/release.tar.gz" | sha256sum -c -
tar -tzf "$work/release.tar.gz" >/dev/null

cd "$app"
test -s .env
php -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") && extension_loaded("pdo_mysql") ? 0 : 1);'
command -v composer >/dev/null

printf 'Deploying %s (%s)\n' "$release" "$commit"
php artisan down --retry=60 --no-interaction
# Staging stays private. The web server needs to read the deployed public files.
(umask 022; tar --no-overwrite-dir -xzf "$work/release.tar.gz")
find public/build public/images -type d -exec chmod 755 {} +
find public/build public/images -type f -exec chmod 644 {} +
chmod 644 public/.htaccess public/index.php public/robots.txt public/favicon.ico
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist
php artisan config:clear --no-interaction
php artisan migrate --force --no-interaction
php artisan optimize --no-interaction
php artisan up --no-interaction
result=success
printf 'Deployed %s\n' "$commit"
