#!/usr/bin/env bash
set -euo pipefail

domain=hdia.axeyx.com
db_name=hdia_wordpress
db_user=hdia_site
wp_cli_url=https://github.com/wp-cli/wp-cli/releases/download/v3.0.1/wp-cli-3.0.1.phar
wp_cli_sha256=9fa301a5a49818abc77f5a0c70656978487cefc53150c1abc3ac2562d733a161

die() {
    printf 'Error: %s\n' "$*" >&2
    exit 1
}

require_commands() {
    local command
    for command in "$@"; do
        command -v "$command" >/dev/null || die "Missing command: $command"
    done
}

verify_wp_cli() {
    local checksum
    checksum=$(php -r 'echo hash_file("sha256", $argv[1]);' "$1")
    [[ $checksum == "$wp_cli_sha256" ]] || die 'WP-CLI checksum does not match the pinned release.'
}

package_site() {
    local source=$1 repo=$2 staging=$3 bundle home siteurl prefix tables
    local -a wp_cli
    require_commands php mysqldump rsync curl tar
    [[ -f $source/wp-load.php && -f $source/wp-config.php ]] || die "WordPress was not found at $source."

    curl --fail --silent --show-error --location --max-time 60 "$wp_cli_url" -o "$staging/wp-cli.phar"
    verify_wp_cli "$staging/wp-cli.phar"
    wp_cli=(php "$staging/wp-cli.phar" "--path=$source" --skip-plugins --skip-themes --skip-packages)
    home=$("${wp_cli[@]}" option get home)
    siteurl=$("${wp_cli[@]}" option get siteurl)
    if [[ $home != "$siteurl" || ! $home =~ ^https?://(127\.0\.0\.1|localhost)(:[0-9]+)?$ ]]; then
        die 'Expected a local WordPress site installed at the root of its URL.'
    fi
    prefix=$("${wp_cli[@]}" db prefix)
    tables=$("${wp_cli[@]}" db tables --all-tables-with-prefix --format=csv)
    [[ $prefix =~ ^[a-zA-Z0-9_]+$ && $tables =~ ^[a-zA-Z0-9_,]+$ ]] || die 'Unexpected WordPress table names.'

    printf '%s\n' "$home" "$prefix" > "$staging/source.txt"
    "${wp_cli[@]}" db export "$staging/site.sql" "--tables=$tables" --single-transaction \
        --set-gtid-purged=OFF --skip-add-drop-table

    bundle="$staging/wordpress"
    mkdir -p "$bundle/wp-content/themes/hdia" "$bundle/wp-content/plugins/hdia-projects" "$bundle/wp-content/uploads"
    rsync -r --exclude='.*' "$source/wp-admin" "$source/wp-includes" "$bundle/"
    cp "$source/"{index.php,xmlrpc.php,wp-activate.php,wp-blog-header.php,wp-comments-post.php,wp-config-sample.php,wp-cron.php,wp-links-opml.php,wp-load.php,wp-login.php,wp-mail.php,wp-settings.php,wp-signup.php,wp-trackback.php} "$bundle/"
    rsync -r --exclude='.*' "$repo/wp-content/themes/hdia/" "$bundle/wp-content/themes/hdia/"
    rsync -r --exclude='.*' "$repo/wp-content/plugins/hdia-projects/" "$bundle/wp-content/plugins/hdia-projects/"
    if [[ -d $source/wp-content/uploads ]]; then
        rsync -r --exclude='.*' "$source/wp-content/uploads/" "$bundle/wp-content/uploads/"
    fi
    if [[ -d $source/wp-content/languages ]]; then
        rsync -r --exclude='.*' "$source/wp-content/languages" "$bundle/wp-content/"
    fi
    COPYFILE_DISABLE=1 tar -czf "$staging/wordpress.tar.gz" -C "$bundle" .
    printf 'Prepared the HDIA WordPress files, uploads, and database export.\n'
}

write_caddy_site() {
    local site=$1 socket=$2
    cat <<EOF
$domain {
    root * $site
    encode zstd gzip

    @private path /wp-config.php /wp-config.php/* /.env /.git /.git/*
    respond @private 404

    @uploadedScripts path_regexp (?i)^/wp-content/uploads/.*\.php(/|$)
    respond @uploadedScripts 404

    php_fastcgi unix/$socket
    file_server
}
EOF
}

configure_caddy() (
    local operation=$1
    local directory=/etc/caddy caddyfile=/etc/caddy/Caddyfile sites=/etc/caddy/sites
    local destination=/etc/caddy/sites/hdia.caddy
    local candidate='' validation='' staged_site='' backup=''
    local sites_created=0 main_changed=0 site_written=0 was_running=0 complete=0
    umask 077
    [[ $EUID -eq 0 ]] || die 'Configuring Caddy requires sudo.'
    [[ -d $directory && ! -L $caddyfile && ! -L $sites ]] || die 'Expected the standard /etc/caddy layout.'
    [[ ! -e $destination && ! -L $destination ]] || die "$destination already exists."

    cleanup_caddy() {
        local status=$?
        trap - EXIT
        set +e
        if (( ! complete )); then
            if (( site_written )); then
                rm -f -- "$destination"
            fi
            if (( main_changed )); then
                if [[ -n $backup ]]; then
                    mv -f -- "$backup" "$caddyfile"
                else
                    rm -f -- "$caddyfile"
                fi
            elif [[ -n $backup ]]; then
                rm -f -- "$backup"
            fi
            if (( main_changed || site_written )); then
                if (( was_running )); then
                    systemctl reload caddy.service || printf 'Could not reload the restored Caddy configuration.\n' >&2
                else
                    systemctl stop caddy.service
                fi
            fi
        fi
        [[ -z $candidate ]] || rm -f -- "$candidate"
        [[ -z $validation ]] || rm -f -- "$validation"
        [[ -z $staged_site ]] || rm -f -- "$staged_site"
        if (( ! complete && sites_created )); then
            rmdir -- "$sites"
        fi
        exit "$status"
    }
    trap cleanup_caddy EXIT
    trap 'exit 130' INT
    trap 'exit 143' HUP TERM

    systemctl is-active --quiet caddy.service && was_running=1
    if [[ ! -d $sites ]]; then
        install -d -m 0755 "$sites"
        sites_created=1
    fi
    candidate=$(mktemp "$directory/.Caddyfile.hdia.XXXXXXXX")
    validation=$(mktemp "$directory/.Caddyfile.hdia-validation.XXXXXXXX")
    staged_site=$(mktemp "$sites/.hdia.XXXXXXXX")
    write_caddy_site "/var/www/$domain" /run/php/hdia.sock > "$staged_site"
    chmod 644 "$staged_site"
    if [[ -f $caddyfile ]]; then
        backup=$(mktemp "$directory/.Caddyfile.hdia-backup.XXXXXXXX")
        cp -p -- "$caddyfile" "$backup"
        cp -p -- "$backup" "$candidate"
    else
        chmod 644 "$candidate"
    fi

    if [[ $operation == move ]]; then
        [[ -n $backup ]] || die 'There is no Caddyfile to migrate.'
        python3 - "$candidate" "$staged_site" <<'PY'
from pathlib import Path
import sys

main, site = map(Path, sys.argv[1:])
original = main.read_bytes()
legacy = b"\n" + site.read_bytes()
if original.count(legacy) != 1:
    raise SystemExit("Expected exactly one unchanged HDIA block from the original installer.")
main.write_bytes(original.replace(legacy, b"", 1))
PY
    fi
    if ! grep -Eq '^[[:space:]]*import[[:space:]]+"?(/etc/caddy/|\./)?sites/\*\.caddy"?([[:space:]]*(#.*)?)$' "$candidate"; then
        printf '\nimport /etc/caddy/sites/*.caddy\n' >> "$candidate"
    fi

    # Validate the new site alongside all existing imports before changing live files.
    cat "$candidate" > "$validation"
    printf '\nimport %s\n' "$staged_site" >> "$validation"
    caddy validate --config "$validation" --adapter caddyfile

    if [[ -n $backup ]]; then
        cmp -s "$caddyfile" "$backup" || die 'Caddyfile changed during deployment. Please retry.'
    else
        [[ ! -e $caddyfile && ! -L $caddyfile ]] || die 'A Caddyfile appeared during deployment. Please retry.'
    fi
    if ! cmp -s "$caddyfile" "$candidate"; then
        mv -f -- "$candidate" "$caddyfile"
        main_changed=1
    fi
    mv -Tn -- "$staged_site" "$destination"
    [[ ! -e $staged_site ]] || die "$destination appeared during deployment. Existing files were preserved."
    site_written=1
    caddy validate --config "$caddyfile" --adapter caddyfile
    if (( was_running )); then
        systemctl reload caddy.service
    else
        systemctl start caddy.service
        systemctl enable caddy.service
    fi
    complete=1
    if (( main_changed )) && [[ -n $backup ]]; then
        printf 'Previous Caddyfile saved at %s.\n' "$backup"
    elif [[ -n $backup ]]; then
        rm -f -- "$backup"
    fi
    printf 'Configured %s.\n' "$destination"
)

install_on_pi() (
    local incoming=$1 php_version=${2:-} site="/var/www/$domain" socket=/run/php/hdia.sock
    local caddyfile=/etc/caddy/Caddyfile work='' pool='' fpm_service=''
    local caddy_user caddy_group source_url table_prefix password configured_url
    local db_created=0 user_created=0 pool_created=0 site_created=0 complete=0
    local -a wp_cli fpm_configs
    umask 077
    [[ $EUID -eq 0 ]] || die 'The Raspberry Pi installation requires sudo.'
    [[ $incoming =~ ^/tmp/hdia-deploy\.[[:alnum:]]+$ && -d $incoming ]] || die 'Invalid upload directory.'

    cleanup_pi() {
        local status=$?
        trap - EXIT
        set +e
        if (( ! complete )); then
            if (( pool_created )); then
                rm -f -- "$pool"
                systemctl reload "$fpm_service" || printf 'Could not reload PHP-FPM after removing the HDIA pool.\n' >&2
            fi
            if (( site_created )); then
                rm -rf -- "$site"
            fi
            if (( db_created )); then
                mysql -e "DROP DATABASE \`$db_name\`;"
            fi
            if (( user_created )); then
                mysql -e "DROP USER '$db_user'@'localhost';"
            fi
        fi
        [[ -z $work ]] || rm -rf -- "$work"
        rm -rf -- "$incoming"
        exit "$status"
    }
    trap cleanup_pi EXIT
    trap 'exit 130' INT
    trap 'exit 143' HUP TERM

    require_commands php mysql caddy systemctl flock curl tar
    exec 9>/run/lock/hdia-deploy.lock
    flock -n 9 || die 'Another HDIA deployment is in progress.'
    verify_wp_cli "$incoming/wp-cli.phar"
    if [[ -z $php_version ]]; then
        shopt -s nullglob
        fpm_configs=(/etc/php/*/fpm/pool.d)
        (( ${#fpm_configs[@]} == 1 )) || die 'Install PHP-FPM or select an installed version with --php-version.'
        php_version=${fpm_configs[0]#/etc/php/}
        php_version=${php_version%%/*}
    fi
    [[ $php_version =~ ^[0-9]+\.[0-9]+$ ]] || die 'Expected a PHP-FPM version such as 8.4.'
    pool="/etc/php/$php_version/fpm/pool.d/hdia.conf"
    fpm_service="php$php_version-fpm.service"
    require_commands "php-fpm$php_version"
    php -r 'exit(PHP_VERSION_ID >= 80000 && extension_loaded("mysqli") ? 0 : 1);' \
        || die 'PHP CLI 8.0+ with mysqli is required on the Pi.'
    php -r 'exit(version_compare($argv[1], "8.0", ">=") ? 0 : 1);' "$php_version" \
        || die 'HDIA requires PHP-FPM 8.0 or later.'
    "php-fpm$php_version" -m | grep -Fx mysqli >/dev/null || die 'Enable mysqli for the selected PHP-FPM version.'
    systemctl is-active --quiet "$fpm_service" || die "Start $fpm_service on the Pi first."
    [[ $(systemctl show -p LoadState --value caddy.service) == loaded ]] || die 'Install the Caddy systemd service first.'
    caddy_user=$(systemctl show -p User --value caddy.service)
    caddy_group=$(systemctl show -p Group --value caddy.service)
    caddy_group=${caddy_group:-$(id -gn "${caddy_user:-root}")}
    [[ $caddy_group =~ ^[a-zA-Z0-9_-]+$ ]] || die 'Could not determine the Caddy service group.'
    id www-data >/dev/null || die 'Expected the Debian/Raspberry Pi OS www-data account.'
    [[ ! -e $site && ! -L $site && ! -e $pool && ! -L $pool && ! -e $socket && ! -L $socket ]] \
        || die 'An HDIA directory or PHP-FPM pool already exists. This script initializes a new deployment.'
    [[ ! -L $caddyfile && -d /etc/caddy ]] || die 'Expected a standard /etc/caddy/Caddyfile location.'
    [[ ! -e /etc/caddy/sites/hdia.caddy && ! -L /etc/caddy/sites/hdia.caddy ]] || die 'An HDIA Caddy site file already exists.'
    if [[ -f $caddyfile ]] && grep -Fq "$domain" "$caddyfile"; then
        die "$domain already appears in $caddyfile. Review that configuration before deploying."
    fi

    local existing
    existing=$(mysql --batch --skip-column-names -e \
        "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='$db_name'; SELECT User FROM mysql.user WHERE User='$db_user' AND Host='localhost';") \
        || die 'The Pi needs local MySQL admin access via sudo mysql or /root/.my.cnf.'
    [[ -z $existing ]] || die 'The HDIA database or database user already exists. Existing data was preserved.'

    if [[ ! -d /var/www ]]; then
        install -d -m 0755 /var/www
    fi
    work=$(mktemp -d /var/www/.hdia-deploy.XXXXXXXX)

    {
        IFS= read -r source_url
        IFS= read -r table_prefix
    } < "$incoming/source.txt"
    [[ $source_url =~ ^https?://(127\.0\.0\.1|localhost)(:[0-9]+)?$ && $table_prefix =~ ^[a-zA-Z0-9_]+$ ]] \
        || die 'Invalid local site metadata.'
    mkdir "$work/wordpress"
    tar -xzf "$incoming/wordpress.tar.gz" --no-same-owner --no-same-permissions -C "$work/wordpress"
    [[ ! -e $work/wordpress/wp-config.php ]] || die 'The upload unexpectedly included a WordPress config.'
    chmod -R a+rX,u+w,go-w "$work/wordpress"

    mysql -e "CREATE DATABASE \`$db_name\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    db_created=1
    password=$(php -r 'echo bin2hex(random_bytes(24));')
    printf "CREATE USER '%s'@'localhost' IDENTIFIED BY '%s';\n" "$db_user" "$password" | mysql
    user_created=1
    mysql -e "GRANT ALL PRIVILEGES ON \`$db_name\`.* TO '$db_user'@'localhost';"

    wp_cli=(php "$incoming/wp-cli.phar" "--path=$work/wordpress" --allow-root --skip-plugins --skip-themes --skip-packages)
    printf '%s\n' "$password" | "${wp_cli[@]}" config create "--dbname=$db_name" "--dbuser=$db_user" \
        --dbhost=localhost "--dbprefix=$table_prefix" --dbcharset=utf8mb4 --prompt=dbpass --quiet
    unset password
    "${wp_cli[@]}" config set WP_ENVIRONMENT_TYPE staging --quiet
    "${wp_cli[@]}" config set DISALLOW_FILE_EDIT true --raw --quiet
    chown root:www-data "$work/wordpress/wp-config.php"
    chmod 640 "$work/wordpress/wp-config.php"
    "${wp_cli[@]}" db import "$incoming/site.sql"
    "${wp_cli[@]}" search-replace "$source_url" "https://$domain" \
        --all-tables-with-prefix --skip-columns=guid --precise --report-changed-only
    configured_url=$("${wp_cli[@]}" option get home)
    [[ $configured_url == "https://$domain" && $("${wp_cli[@]}" option get siteurl) == "$configured_url" ]] \
        || die 'The migrated WordPress URLs could not be verified.'
    chown -R www-data:www-data "$work/wordpress/wp-content/uploads"

    cat > "$work/hdia.conf" <<EOF
[hdia]
user = www-data
group = www-data
listen = $socket
listen.owner = www-data
listen.group = $caddy_group
listen.mode = 0660
pm = ondemand
pm.max_children = 3
pm.process_idle_timeout = 10s
EOF
    pool_created=1
    install -m 0644 "$work/hdia.conf" "$pool"
    "php-fpm$php_version" -t
    systemctl reload "$fpm_service"
    mv -Tn -- "$work/wordpress" "$site"
    [[ ! -e $work/wordpress ]] || die 'The target directory appeared during deployment. Existing files were preserved.'
    site_created=1

    configure_caddy install
    complete=1

    printf 'Installed HDIA at %s.\n' "$site"
    if curl --silent --fail --noproxy "$domain" --resolve "$domain:443:127.0.0.1" \
        --connect-timeout 4 --max-time 8 --retry 3 --retry-all-errors --retry-delay 4 \
        "https://$domain/entreprise/" -o "$work/response.html" && grep -q 'class="company-approval"' "$work/response.html"; then
        printf 'HTTPS and the Entreprise permalink passed on the Pi at https://%s/entreprise/\n' "$domain"
    else
        printf 'The site is installed, but HTTPS verification did not pass yet. Check DNS, ports 80/443, and sudo journalctl -u caddy -n 50.\n' >&2
    fi
)

usage() {
    cat <<'EOF'
Usage:
  tools/deploy-pi.sh user@raspberrypi.local [--php-version 8.4]
  tools/deploy-pi.sh --check

The script uses the local WordPress installation at /Users/aziz/wordpress.
Set HDIA_WP_PATH to use a different local installation.
--check builds and verifies the migration bundle locally without using SSH.
EOF
}

deploy_from_mac() (
    local target=${1:-} php_version='' staging incoming repo
    local -a ssh_command
    umask 077
    case "$target" in
        ''|-h|--help) usage; exit 0 ;;
        --check) [[ $# -eq 1 ]] || die 'Use --check by itself.' ;;
        *)
            [[ $target =~ ^[a-zA-Z0-9_][a-zA-Z0-9_.-]*(@[a-zA-Z0-9][a-zA-Z0-9_.-]*)?$ ]] \
                || die 'Pass an SSH host alias or user@host. Use ~/.ssh/config for a custom port.'
            if [[ $# -eq 3 && $2 == --php-version && $3 =~ ^[0-9]+\.[0-9]+$ ]]; then
                php_version=$3
            else
                [[ $# -eq 1 ]] || die 'Expected an SSH target and optional --php-version VERSION.'
            fi
            require_commands ssh scp
            ;;
    esac

    repo=$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)
    staging=$(mktemp -d "${TMPDIR:-/tmp}/hdia-deploy.XXXXXXXX")
    trap 'rm -rf -- "$staging"' EXIT
    trap 'exit 130' INT
    trap 'exit 143' HUP TERM
    package_site "${HDIA_WP_PATH:-/Users/aziz/wordpress}" "$repo" "$staging"
    [[ $target != --check ]] || exit 0

    incoming=$(ssh "$target" 'umask 077; mktemp -d /tmp/hdia-deploy.XXXXXXXX')
    [[ $incoming =~ ^/tmp/hdia-deploy\.[[:alnum:]]+$ ]] || die 'Unexpected SSH upload directory.'
    if ! scp "$repo/tools/deploy-pi.sh" "$staging/"{wp-cli.phar,site.sql,source.txt,wordpress.tar.gz} "$target:$incoming/"; then
        ssh -o BatchMode=yes "$target" "rm -rf -- '$incoming'" || true
        die 'SSH upload failed.'
    fi
    ssh_command=(ssh "$target")
    if [[ -t 0 ]]; then
        ssh_command=(ssh -t "$target")
    fi
    "${ssh_command[@]}" "sudo -H bash '$incoming/deploy-pi.sh' --install '$incoming' '$php_version'; result=\$?; rm -rf -- '$incoming'; exit \$result"
)

if [[ ${BASH_SOURCE[0]:-} == "$0" ]]; then
    if [[ ${1:-} == --install ]]; then
        install_on_pi "${2:-}" "${3:-}"
    else
        deploy_from_mac "$@"
    fi
fi
