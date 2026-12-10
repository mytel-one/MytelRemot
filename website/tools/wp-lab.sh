#!/usr/bin/env bash
# A throwaway WordPress for the MyTel Remote Pages plugin: activate it, ask for
# every page in both languages, and (optionally) write website/preview from the
# pages the real plugin serves.
#
#   website/tools/wp-lab.sh up       start MariaDB 10.6 and the latest WordPress, bound to 127.0.0.1 only
#                                     (MR_LAB_WP_IMAGE=wordpress:php8.0-apache for another PHP)
#   website/tools/wp-lab.sh smoke    the checks below; stops at the first failure
#   website/tools/wp-lab.sh export   write the eight pages of website/preview from the running plugin
#   website/tools/wp-lab.sh down     remove the containers, the network and the temporary files
#
# "smoke" and "export" install the plugin first, so each works on a fresh "up".
# Needs Docker (Linux host or WSL) and curl; python3 only to read JSON. Nothing
# here touches a real site: no volume survives "down", the database lives in
# memory, and the site is reachable from this machine only. The site answers to
# the name "mr.preview", which does not exist.
#
# What "smoke" proves, and nothing more:
#   - the plugin activates on a clean WordPress and registers its four rules;
#   - the eight addresses answer 200 with the right language and direction, one
#     title, one canonical address, the hreflang pair and structured data that
#     parses, in a site whose own language is English and again in a Persian one;
#   - the download page shows each state: no release, a pre-release, a stable
#     release (synthetic fixtures that exist nowhere), repository not found,
#     network down, and whatever the live GitHub API answers at that moment;
#   - the other pages say "there is no release" only while GitHub says so,
#     keep the caution for production until a stable release was seen, and
#     never show an answer about another repository;
#   - the Persian page keeps its catalog while WordPress keeps one for the
#     language of the site;
#   - other spellings redirect, unknown paths are 404, a query string cannot
#     reach a page, the shortcode embeds, deactivation removes the rules,
#     uninstall removes the settings, and PHP writes no warning;
#   - the unit checks of lab-unit.php pass.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
website="$(cd "$here/.." && pwd)"
package="$website/wordpress/mytel-remote-pages"
preview="$website/preview"
plugin='mytel-remote-pages/mytel-remote-pages.php'
option='mytel_remote_pages_settings'
transient='mytel_remote_pages_releases'

name='mrwebsite-lab'
db="$name-db"
wp="$name-wp"
net="$name-net"
port="${MR_LAB_PORT:-18089}"
wp_image="${MR_LAB_WP_IMAGE:-wordpress:latest}" # another image, for another PHP: wordpress:php8.0-apache
site='mr.preview'
state="/tmp/$name"
wpcli='https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar'

passed=0

say() { printf '%s\n' "$*"; }
step() { printf '\n== %s\n' "$*"; }
ok() { passed=$((passed + 1)); }
fail() { printf '\nFAIL: %s\n' "$*" >&2; exit 1; }

# ----------------------------------------------------------------- requests
# page <path> -> BODY, HTTP (the status code), LOCATION (the target of a redirect)
page() {
    local reply line nl=$'\n'
    reply="$(curl -s -H "Host: $site" -w '\n__STATUS__%{http_code} %{redirect_url}' "http://127.0.0.1:$port$1")"
    line="${reply##*"$nl"__STATUS__}"
    HTTP="${line%% *}"
    LOCATION="${line#* }"
    BODY="${reply%"$nl"__STATUS__*}"
}
count() { printf '%s' "$BODY" | grep -o -- "$1" | wc -l | tr -d ' '; }
has() { grep -Fq -- "$1" <<<"$BODY" || fail "$2: missing \"$1\""; ok; }
lacks() { ! grep -Fq -- "$1" <<<"$BODY" || fail "$2: found \"$1\""; ok; }
status_is() { [ "$HTTP" = "$1" ] || fail "$2: HTTP $HTTP, expected $1"; ok; }
goes_to() { [ "$LOCATION" = "$1" ] || fail "$2: redirects to \"$LOCATION\", expected \"$1\""; ok; }
exactly() { [ "$(count "$1")" = "$2" ] || fail "$3: $(count "$1") x \"$1\", expected $2"; ok; }

# One page: status, document language and direction, one h1, and the whole head.
check_head() { # <path> <html lang> <dir> <canonical path> <h1>
    local json locale
    page "$1"
    locale="${2//-/_}"
    status_is 200 "$1"
    has "<html lang=\"$2\" dir=\"$3\">" "$1 language and direction"
    exactly '<title>' 1 "$1 one title in the whole document"
    has '</title>' "$1 a closed title"
    exactly '<h1' 1 "$1 one h1"
    has "<h1>$5</h1>" "$1 h1"
    has '<a class="mr-brand" href="http://'"$site"'/">' "$1 brand link to the home page"
    # The lock-up names the link itself, in the language of the page.
    if [ "$3" = rtl ]; then
        has 'focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="-403.113 4 662.613 100" width="662.613" height="100" role="img" aria-label="مای‌تل ریموت">' "$1 the Persian lock-up, with its name"
    else
        has 'focusable="false" xmlns="http://www.w3.org/2000/svg" viewBox="1.5 4 716.736 108" width="716.736" height="108" role="img" aria-label="MyTel Remote">' "$1 the English lock-up, with its name"
    fi
    lacks '<span></span>' "$1 no empty span"
    has '<meta name="description" content="' "$1 description"
    has 'property="og:title" content="' "$1 Open Graph title"
    has 'name="twitter:card" content="summary">' "$1 Twitter card"
    has '"@context":"https://schema.org"' "$1 schema.org context"
    has "<link rel=\"canonical\" href=\"http://$site$4\">" "$1 canonical"
    has "<link rel=\"alternate\" hreflang=\"$2\" href=\"http://$site$4\">" "$1 hreflang"
    exactly '<link rel="alternate" hreflang="' 3 "$1 hreflang pair and default"
    has "<link rel=\"alternate\" hreflang=\"x-default\" href=\"http://$site/remote/" "$1 default language"
    has "property=\"og:url\" content=\"http://$site$4\"" "$1 Open Graph address"
    has "property=\"og:locale\" content=\"$locale\"" "$1 Open Graph locale"
    has "<link rel=\"stylesheet\" href=\"/wp-content/plugins/mytel-remote-pages/assets/mytel-remote-pages.css?ver=" "$1 stylesheet"
    json="$(printf '%s' "$BODY" | sed -n 's#.*<script type="application/ld+json">\(.*\)</script>.*#\1#p')"
    [ -n "$json" ] || fail "$1: no structured data"
    printf '%s' "$json" | python3 -c 'import json,sys; json.loads(sys.stdin.read())' || fail "$1: structured data does not parse"
    has '"@type":"Organization"' "$1 Organization"
}

# ----------------------------------------------------------- WordPress CLI
wpx() { docker exec -u www-data -w /var/www/html "$wp" php /tmp/wp-cli.phar --quiet "$@"; }
setting() { # setting <key> <value>
    wpx eval "\$s = get_option( '$option', array() ); \$s['$1'] = '$2'; update_option( '$option', \$s );"
}
forget() { wpx eval "delete_transient( '$transient' );"; }
seed() { # seed <json file>: a release state, so that a state can be asked for without the network
    docker cp "$1" "$wp:/tmp/state.json"
    wpx eval "\$s = json_decode( file_get_contents( '/tmp/state.json' ), true ); set_transient( '$transient', \$s, 3600 );"
}
remember() { # remember <json file>: what the plugin keeps of an answer of GitHub, without asking GitHub
    docker cp "$1" "$wp:/tmp/answer.json"
    wpx eval "\$s = json_decode( file_get_contents( '/tmp/answer.json' ), true ); \$m = new ReflectionMethod( 'MyTelRemotePages\Releases', 'remember' ); PHP_VERSION_ID < 80100 && \$m->setAccessible( true ); \$m->invoke( null, \$s );"
}
install_plugin() {
    docker exec "$wp" sh -c "rm -rf /var/www/html/wp-content/plugins/mytel-remote-pages"
    docker cp "$package/." "$wp:/var/www/html/wp-content/plugins/mytel-remote-pages"
    docker exec "$wp" chown -R www-data:www-data /var/www/html/wp-content/plugins/mytel-remote-pages
    wpx plugin activate "$plugin"
}
rules() {
    wpx rewrite list --format=json | python3 -c 'import json,sys; print(sum(1 for r in json.loads(sys.stdin.read()) if r["match"].startswith("^remote/")))'
}
rules_are() { [ "$(rules)" = "$1" ] || fail "rewrite rules of the plugin: $(rules), expected $1"; ok; }
# Takes the line about api.github.com out of /etc/hosts of the web container.
hosts_without_github='grep -v api.github.com /etc/hosts >/tmp/hosts && cat /tmp/hosts >/etc/hosts'
state_text() { printf '%s' "$BODY" | grep -oE 'No release has been published yet|GitHub is limiting the requests[^<]*|The list of releases could not be loaded|No public releases were found|Latest release' | head -1; }

# ------------------------------------------------------------------- states
# Every answer carries the repository it is about: the plugin uses an answer only while that is the repository that is set.
write_states() {
    mkdir -p "$state"
    printf '%s\n' '{"state":"empty","checked":1796920000,"status":200,"release":null,"repository":"mytel-one/MytelRemot"}' >"$state/empty.json"
    printf '%s\n' '{"state":"rate_limited","checked":1796920000,"status":403,"release":null,"repository":"mytel-one/MytelRemot"}' >"$state/rate_limited.json"
    printf '%s\n' '{"state":"not_found","checked":1796920000,"status":404,"release":null,"repository":"mytel-one/MytelRemot"}' >"$state/not_found.json"
    printf '%s\n' '{"state":"unavailable","checked":1796920000,"status":0,"release":null,"repository":"mytel-one/MytelRemot"}' >"$state/unavailable.json"
    # A synthetic stable release, for the rendering of the "release" state only.
    # The tag says "lab" and the links lead to a tag that does not exist. From
    # it come the same release as a pre-release, and the stable one as an
    # answer about a repository that is not set.
    cat >"$state/stable.json" <<'JSON'
{"state":"ok","checked":1796920000,"status":200,"repository":"mytel-one/MytelRemot","stable":true,"stable_tag":"v9.9.9-lab","release":{"tag":"v9.9.9-lab","name":"Lab fixture, not a real release","url":"https://github.com/mytel-one/MytelRemot/releases/tag/DOES-NOT-EXIST","published":"2026-12-10T09:08:07Z","prerelease":false,"assets":[{"name":"lab-9.9.9-x86_64.exe","url":"https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/lab-9.9.9-x86_64.exe","size":25165824,"platform":"windows","unsigned":false},{"name":"lab-9.9.9-x86_64.deb","url":"https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/lab-9.9.9-x86_64.deb","size":25501368,"platform":"linux","unsigned":false},{"name":"lab-9.9.9-aarch64.dmg","url":"https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/lab-9.9.9-aarch64.dmg","size":943718,"platform":"macos","unsigned":false},{"name":"lab-9.9.9-arm64.apk","url":"https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/lab-9.9.9-arm64.apk","size":51200,"platform":"android","unsigned":false},{"name":"lab-9.9.9-unsigned.ipa","url":"https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/lab-9.9.9-unsigned.ipa","size":1073741824,"platform":"ios","unsigned":true},{"name":"SHA256SUMS","url":"https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/SHA256SUMS","size":4096,"platform":"other","unsigned":false}]}}
JSON
    sed 's#"stable":true,"stable_tag":"v9.9.9-lab"#"stable":false,"stable_tag":""#; s#"prerelease":false#"prerelease":true#' "$state/stable.json" >"$state/prerelease.json"
    sed 's#"repository":"mytel-one/MytelRemot"#"repository":"mytel-one/another-repository"#; s#v9.9.9-lab#v0.0.1-other#g' "$state/stable.json" >"$state/other.json"
    for fixture in "$state"/*.json; do
        python3 -m json.tool "$fixture" >/dev/null || fail "a fixture is not JSON: $fixture"
    done
}

# wait_for <what> <command...>: up to two minutes; then the lab stops with a message.
wait_for() {
    local what="$1" tries=0
    shift
    say "waiting for $what"
    until "$@" >/dev/null 2>&1; do
        tries=$((tries + 1))
        [ "$tries" -lt 60 ] || fail "$what did not become ready"
        sleep 2
    done
}

web_answers() { [ "$(curl -s -o /dev/null -w '%{http_code}' -H "Host: $site" "http://127.0.0.1:$port/wp-admin/install.php")" = '200' ]; }
# The image has no mysql client and WP-CLI runs nothing before the site is
# installed: the database is asked through PHP, with the values it was given.
database_answers() {
    docker exec "$wp" php -r '
        $link = @new mysqli( getenv( "WORDPRESS_DB_HOST" ), getenv( "WORDPRESS_DB_USER" ), getenv( "WORDPRESS_DB_PASSWORD" ) );
        exit( null === $link->connect_error ? 0 : 1 );
    '
}

# ---------------------------------------------------------------------- up
up() {
    write_states
    step "removing what an earlier run left"
    down >/dev/null 2>&1 || true

    step "starting MariaDB 10.6 and WordPress"
    docker network create "$net" >/dev/null
    docker run -d --name "$db" --network "$net" --tmpfs /var/lib/mysql \
        -e MARIADB_DATABASE=wordpress -e MARIADB_USER=wordpress \
        -e MARIADB_PASSWORD=wordpress -e MARIADB_ROOT_PASSWORD=root mariadb:10.6 >/dev/null
    docker run -d --name "$wp" --network "$net" -p "127.0.0.1:$port:80" \
        -e WORDPRESS_DB_HOST="$db" -e WORDPRESS_DB_USER=wordpress \
        -e WORDPRESS_DB_PASSWORD=wordpress -e WORDPRESS_DB_NAME=wordpress "$wp_image" >/dev/null

    wait_for 'the web server' web_answers
    docker exec "$wp" sh -c "curl -fsSL -o /tmp/wp-cli.phar '$wpcli'"
    wait_for 'the database' database_answers

    step "installing"
    wpx core install --url="http://$site" --title='MyTel Remote lab' --admin_user=lab \
        --admin_password='lab-password-2026' --admin_email='lab@example.invalid' --skip-email
    wpx rewrite structure '/%postname%/'
    wpx config set WP_DEBUG true --raw
    wpx config set WP_DEBUG_LOG true --raw
    wpx config set WP_DEBUG_DISPLAY false --raw
    say "WordPress $(wpx core version), PHP $(wpx eval 'echo PHP_VERSION;') in the web container"
    say "images: WordPress $(docker inspect -f '{{.Image}}' "$wp"), MariaDB $(docker inspect -f '{{.Image}}' "$db")"
}

# ------------------------------------------------------------------- smoke
smoke() {
    local post_id elementor_id log

    step "unit checks of the pure functions"
    install_plugin
    # Start from the defaults, whatever an interrupted earlier run left behind.
    wpx option delete "$option" >/dev/null 2>&1 || true
    wpx site switch-language en_US >/dev/null 2>&1 || true
    wpx config delete MYTEL_REMOTE_SLUG >/dev/null 2>&1 || true
    docker exec "$wp" sh -c "$hosts_without_github"
    # Posts of an interrupted earlier run (the page with id 1 is the site's own).
    wpx post list --post_type=post --post_status=any --field=ID | awk '$0 != "1"' | while IFS= read -r leftover; do
        wpx post delete "$leftover" --force >/dev/null
    done
    docker exec "$wp" sh -c ': >/var/www/html/wp-content/debug.log' # Only what this run writes counts.
    docker cp "$here/lab-unit.php" "$wp:/tmp/lab-unit.php"
    wpx eval-file /tmp/lab-unit.php
    ok

    step "activation registers the four rewrite rules"
    # Changing the site language empties the stored rules (WordPress 7.2); the
    # next request rebuilds them, and the pages answer on that first request.
    page '/remote/'
    status_is 200 'the first request after a language change'
    rules_are 4

    step "the eight pages, in a site whose language is English"
    year_en="$(date -u +%Y)"
    year_fa="$(wpx eval 'echo MyTelRemotePages\Format::year( time(), "fa" );')"
    seed "$state/empty.json"
    check_head '/remote/' fa-IR rtl '/remote/' 'دسکتاپ از راه دور و پشتیبانی از راه دور، روی سرورهایی که خودتان کنترل می‌کنید'
    has '>معرفی</a>' '/remote/ Persian navigation'
    lacks 'Remote desktop and remote support, on servers you control' '/remote/ no English sentence'
    has '"@type":"SoftwareApplication"' '/remote/ SoftwareApplication'
    exactly '<svg aria-hidden="true" focusable="false"' 1 '/remote/ one decorative mark: the product mark in the hero'
    lacks 'mytel-remote-emblem' '/remote/ the old emblem is gone'
    has 'هنوز هیچ نسخه‌ای منتشر نشده است.' '/remote/ no release yet'
    has 'سرویس رسمی هنوز آغاز به کار نکرده است' '/remote/ the official service is not announced as open'
    has 'چیزی برای نصب وجود ندارد' '/remote/ nothing to install while there is no release'
    has "<p>© $year_fa " '/remote/ Jalali year in the footer'
    check_head '/remote/download/' fa-IR rtl '/remote/download/' 'دانلود مای‌تل ریموت'
    has '<h2 id="mr-latest">هنوز هیچ نسخه‌ای منتشر نشده است</h2>' '/remote/download/ the empty state'
    lacks 'href="https://github.com/mytel-one/MytelRemot/releases/download/' '/remote/download/ the empty state has no file link'
    check_head '/remote/help/' fa-IR rtl '/remote/help/' 'راهنما و مستندات'
    exactly '"@type":"Question"' 6 '/remote/help/ six questions'
    has 'فعلاً چیزی برای نصب نیست' '/remote/help/ nothing to install yet'
    check_head '/remote/security/' fa-IR rtl '/remote/security/' 'امنیت'
    check_head '/remote/en/' en-US ltr '/remote/en/' 'Remote desktop and remote support, on servers you control'
    lacks '>معرفی</a>' '/remote/en/ no Persian navigation'
    has 'No version has been published yet.' '/remote/en/ no release yet'
    has 'The official service is not open yet' '/remote/en/ the official service is not announced as open'
    has 'there is nothing to install' '/remote/en/ nothing to install while there is no release'
    has "<p>© $year_en " '/remote/en/ Gregorian year in the footer'
    check_head '/remote/en/download/' en-US ltr '/remote/en/download/' 'Download MyTel Remote'
    has '<h2 id="mr-latest">No release has been published yet</h2>' '/remote/en/download/ the empty state'
    lacks 'href="https://github.com/mytel-one/MytelRemot/releases/download/' '/remote/en/download/ the empty state has no file link'
    check_head '/remote/en/help/' en-US ltr '/remote/en/help/' 'Help and documentation'
    exactly '"@type":"Question"' 6 '/remote/en/help/ six questions'
    has 'Nothing to install yet' '/remote/en/help/ nothing to install yet'
    lacks 'href="https://github.com/mytel-one/MytelRemot/blob/main/docs/INSTALLATION.md"' '/remote/en/help/ no link to an installation guide while there is nothing to install'
    has 'href="https://github.com/mytel-one/MytelRemot/blob/main/docs/KNOWN_LIMITATIONS.md"' '/remote/en/help/ link to the known limitations'
    has 'href="https://github.com/mytel-one/MytelRemot/blob/main/LICENSE"' '/remote/en/help/ link to the licence text'
    check_head '/remote/en/security/' en-US ltr '/remote/en/security/' 'Security'
    has 'No version is published yet, so no version is supported.' '/remote/en/security/ no version without a release'

    step "without a cached answer, no page waits for GitHub, and no page claims that there is no release"
    forget
    page '/remote/'
    has 'دانلودها و یادداشت‌های انتشار در صفحهٔ دانلود هستند.' '/remote/ neutral line while nothing is known'
    has 'نباید در محیط تولیدی از آن استفاده کرد' '/remote/ the caution for production stays while nothing is known'
    lacks 'چیزی برای نصب وجود ندارد' '/remote/ no claim about downloads while nothing is known'
    lacks 'هنوز هیچ نسخه‌ای منتشر نشده است' '/remote/ no claim that there is no version while nothing is known'
    page '/remote/help/'
    has 'صفحهٔ دانلود را بررسی کنید' '/remote/help/ says where to look while nothing is known'
    lacks 'فعلاً چیزی برای نصب نیست' '/remote/help/ no claim that there is nothing to install while nothing is known'
    lacks 'blob/main/docs/INSTALLATION.md' '/remote/help/ no link to an installation guide while nothing is known'
    page '/remote/security/'
    has 'کدام نسخه‌ها پشتیبانی می‌شوند' '/remote/security/ the policy is stated while nothing is known'
    lacks 'هنوز هیچ نسخه‌ای منتشر نشده است' '/remote/security/ no claim that there is no version while nothing is known'
    page '/remote/en/'
    has 'it should not be used in production.' 'overview in English while nothing is known: the caution stays'
    lacks 'there is nothing to install' 'overview in English while nothing is known: no claim about downloads'
    lacks 'No version has been published yet' 'overview in English while nothing is known: no claim that there is no version'
    page '/remote/en/help/'
    has 'Check the download page' 'help page in English while nothing is known: says where to look'
    lacks 'Nothing to install yet' 'help page in English while nothing is known: no release state is assumed'
    lacks 'blob/main/docs/INSTALLATION.md' 'help page in English while nothing is known: no link to an installation guide'
    page '/remote/en/security/'
    has 'Which versions are supported is laid down in the security policy' 'security page in English while nothing is known: the policy is stated'
    lacks 'No version is published yet' 'security page in English while nothing is known: no claim that there is no version'
    wpx eval "if ( false !== get_transient( '$transient' ) ) { exit( 1 ); }" || fail 'a page other than the download page asked GitHub'
    ok

    step "an answer that arrives late, about a repository that is no longer set"
    seed "$state/other.json"
    page '/remote/en/'
    status_is 200 'the overview after a late answer about another repository'
    lacks 'v0.0.1-other' 'the release of another repository is not shown'
    has 'Downloads and release notes are on the download page.' 'a late answer about another repository leaves nothing known'
    wpx eval "if ( false !== get_transient( '$transient' ) ) { exit( 1 ); }" || fail 'an answer about another repository was kept'
    ok
    page '/remote/en/download/'
    status_is 200 'the download page after a late answer about another repository'
    lacks 'v0.0.1-other' 'the download page does not show the files of another repository'
    wpx eval "\$s = get_transient( '$transient' ); exit( false === \$s || 'mytel-one/MytelRemot' === ( \$s['repository'] ?? '' ) ? 0 : 1 );" || fail 'the download page kept an answer about another repository'
    ok
    seed "$state/empty.json"

    step "other spellings redirect, unknown paths are 404, a query string cannot reach a page"
    page '/remote'
    status_is 301 '/remote'
    goes_to "http://$site/remote/" '/remote'
    page '/remote/en/download?utm_source=lab'
    status_is 301 '/remote/en/download'
    goes_to "http://$site/remote/en/download/?utm_source=lab" '/remote/en/download'
    page '/remote/fa/download/'
    status_is 301 '/remote/fa/download/'
    goes_to "http://$site/remote/download/" '/remote/fa/download/'
    page '/remote/download/extra/'
    status_is 404 '/remote/download/extra/'
    page '/remote/nope/'
    status_is 404 '/remote/nope/'
    page '/REMOTE/'
    status_is 404 '/REMOTE/'
    page '/?mytel_remote_page=download&mytel_remote_lang=fa'
    status_is 200 'query string on the home address'
    lacks 'mr-hero' 'query string on the home address'

    step "the download page in every state"
    check_state() { # <state file> <path> <text that must appear>
        seed "$state/$1"
        page "$2"
        status_is 200 "$2 ($1)"
        has "$3" "$2 ($1)"
    }
    check_state empty.json '/remote/download/' 'هنوز هیچ نسخه‌ای منتشر نشده است'
    check_state empty.json '/remote/en/download/' 'No release has been published yet'
    check_state rate_limited.json '/remote/en/download/' 'GitHub is limiting the requests of this website right now'
    check_state rate_limited.json '/remote/download/' 'GitHub فعلاً درخواست‌های این وب‌سایت را محدود کرده است'
    check_state unavailable.json '/remote/en/download/' 'The list of releases could not be loaded'
    check_state unavailable.json '/remote/download/' 'فهرست انتشارها بارگیری نشد'
    check_state not_found.json '/remote/en/download/' 'No public releases were found'
    lacks 'Releases on GitHub' 'not found: no link to a repository that does not exist'
    lacks 'Administrators: check the repository name' 'not found: no administrator hint for visitors'
    check_state not_found.json '/remote/download/' 'انتشار عمومی‌ای پیدا نشد'

    step "a pre-release: listed with its files, and still not for production"
    check_state prerelease.json '/remote/en/download/' 'Latest release'
    has 'v9.9.9-lab' 'release tag'
    has 'Pre-release' 'pre-release is labelled'
    has 'Published on 10 December 2026' 'Gregorian date'
    has '>Windows</h3>' 'Windows group'
    has '>macOS</h3>' 'macOS group'
    has '>Linux</h3>' 'Linux group'
    has '>Android</h3>' 'Android group'
    has '>iOS</h3>' 'iOS group'
    has '>Other files</h3>' 'other files group'
    has 'lab-9.9.9-x86_64.exe' 'file name as published'
    has 'href="https://github.com/mytel-one/MytelRemot/releases/download/DOES-NOT-EXIST/lab-9.9.9-x86_64.exe"' 'file link as published'
    has '>24 MB<' 'size in MB'
    has '>24.3 MB<' 'size with one decimal'
    has '>922 KB<' 'kilobytes are whole numbers'
    has '>1 GB<' 'size in GB'
    has 'The installers are not code-signed' 'the notice about unsigned installers'
    has 'Not code-signed' 'a file without a signature is labelled'
    exactly 'Not code-signed' 1 'one unsigned file'
    has 'SHA256SUMS' 'checksums file'
    has 'All releases on GitHub' 'link to all releases'
    has 'Pre-release only' 'a pre-release carries the caution on the download page'
    has 'should not be used in production' 'a pre-release: the sentence that goes with the caution'
    check_state prerelease.json '/remote/download/' 'آخرین انتشار'
    has 'تاریخ انتشار: ۱۹ آذر ۱۴۰۵' 'Jalali date'
    has '>۲۴ مگابایت<' 'Persian size'
    has '>۲۴٫۳ مگابایت<' 'Persian decimal separator'
    has '>۹۲۲ کیلوبایت<' 'Persian kilobytes'
    has 'نصب‌کننده‌ها امضای دیجیتال ندارند' 'the notice about unsigned installers, in Persian'
    has 'بدون امضای دیجیتال' 'a file without a signature is labelled, in Persian'
    exactly 'بدون امضای دیجیتال' 1 'one unsigned file, in Persian'
    has 'فقط پیش‌انتشار' 'a pre-release carries the caution on the download page, in Persian'
    exactly 'dir="rtl"' 1 'direction on the document only'
    page '/remote/en/'
    has 'Latest release: <a' 'overview shows the pre-release'
    has 'work in progress toward version 1.0.0' 'overview with a pre-release only: the caution for production stays'
    page '/remote/'
    has 'آخرین انتشار: <a' 'overview shows the pre-release, in Persian'
    has 'کار روی مای‌تل ریموت تا نسخهٔ پایدار' 'Persian overview with a pre-release only: the caution stays'
    page '/remote/en/help/'
    has 'Pre-release only' 'help page with a pre-release only: the caution'
    has 'Only a pre-release has been published, so support for each platform is not confirmed.' 'help page with a pre-release only: the platforms are not confirmed'
    has 'href="https://github.com/mytel-one/MytelRemot/blob/main/docs/INSTALLATION.md"' 'help page with a pre-release: the installation guide'
    has 'The step-by-step guide is part of the documentation' 'help page with a pre-release: the sentence about the guide'
    page '/remote/en/security/'
    has 'Only a pre-release is published so far. The support policy starts with the first stable release.' 'security page with a pre-release only'

    step "a stable release: the caution goes, on every page"
    check_state stable.json '/remote/en/download/' 'Latest release'
    has 'v9.9.9-lab' 'the stable release is the same list of files'
    lacks 'Pre-release' 'stable release: no label, and no caution on the download page'
    page '/remote/en/'
    has 'Latest release: <a' 'overview shows the stable release'
    has 'mr-status--ok' 'overview marks the stable release'
    lacks 'work in progress toward version 1.0.0' 'overview with a stable release: nothing about work in progress'
    page '/remote/'
    has 'آخرین انتشار: <a' 'overview shows the stable release, in Persian'
    lacks 'کار روی مای‌تل ریموت تا نسخهٔ پایدار' 'Persian overview with a stable release: nothing about work in progress'
    page '/remote/en/help/'
    lacks 'Pre-release only' 'help page with a stable release: no caution'
    lacks 'Nothing to install yet' 'help page with a stable release: no notice'
    has 'href="https://github.com/mytel-one/MytelRemot/blob/main/docs/INSTALLATION.md"' 'help page with a stable release: the installation guide'
    lacks 'support for each platform is not confirmed' 'help page with a stable release: nothing about unconfirmed platforms'
    page '/remote/en/security/'
    has 'The supported versions are listed in the security policy.' 'security page with a stable release'

    step "once a stable release was seen, a cold cache does not bring the caution back"
    # remember() runs when GitHub answered; the answer of the fixture stands in for it.
    remember "$state/stable.json"
    wpx eval "exit( 'v9.9.9-lab' === ( get_option( 'mytel_remote_pages_stable' )['tag'] ?? '' ) ? 0 : 1 );" || fail 'a stable answer is not remembered'
    ok
    forget
    page '/remote/en/'
    has 'Downloads and release notes are on the download page.' 'cold cache after a stable release: no version tag, and no claim either'
    lacks 'work in progress toward version 1.0.0' 'cold cache after a stable release: the caution stays away'
    page '/remote/en/help/'
    lacks 'Check the download page' 'cold cache after a stable release: the help page does not tell visitors to check'
    has 'blob/main/docs/INSTALLATION.md' 'cold cache after a stable release: the link to the guide stays'
    page '/remote/en/security/'
    has 'The supported versions are listed in the security policy.' 'cold cache after a stable release: the security page'
    remember "$state/empty.json"
    wpx eval 'exit( false === get_option( "mytel_remote_pages_stable", false ) ? 0 : 1 );' || fail 'an answer that there is no release did not make the memory forgotten'
    ok
    forget
    page '/remote/en/'
    has 'work in progress toward version 1.0.0' 'after an answer that there is no release at all, the caution is back while nothing is known'
    seed "$state/empty.json"

    step "a catalog for the language of the site, kept by WordPress"
    # The Persian catalog, put where WordPress keeps the English one of this
    # plugin. On WordPress 6.5 and 6.6 that is enough for load_plugin_textdomain()
    # to stop before it names the folder of the plugin: the Persian page then
    # has to find its catalog without that registry.
    docker exec "$wp" mkdir -p /var/www/html/wp-content/languages/plugins
    docker cp "$package/languages/mytel-remote-pages-fa_IR.mo" "$wp:/var/www/html/wp-content/languages/plugins/mytel-remote-pages-en_US.mo"
    page '/remote/en/'
    say "   the English page shows as its title: $(grep -o '<h1>[^<]*</h1>' <<<"$BODY" | head -1)"
    page '/remote/'
    status_is 200 'the Persian page while the site keeps a catalog of its own'
    has '<h1>دسکتاپ از راه دور و پشتیبانی از راه دور، روی سرورهایی که خودتان کنترل می‌کنید</h1>' 'the Persian page keeps its own catalog'
    lacks 'Remote desktop and remote support, on servers you control' 'the Persian page does not fall back to English'
    page '/remote/help/'
    has '<h1>راهنما و مستندات</h1>' 'the Persian help page keeps its own catalog'
    docker exec "$wp" rm -f /var/www/html/wp-content/languages/plugins/mytel-remote-pages-en_US.mo

    step "the settings: the other default language trades the two addresses"
    setting default_language en
    seed "$state/empty.json"
    page '/remote/'
    has '<html lang="en-US" dir="ltr">' 'English under /remote/'
    page '/remote/en/download'
    status_is 301 'the default language spelled out'
    goes_to "http://$site/remote/download/" 'the default language spelled out'
    page '/remote/fa/'
    status_is 200 'Persian under /remote/fa/'
    has '<html lang="fa-IR" dir="rtl">' 'Persian under /remote/fa/'
    page '/remote/fa/download/'
    status_is 200 'Persian under /remote/fa/download/'
    has '<html lang="fa-IR" dir="rtl">' 'Persian under /remote/fa/download/'
    page '/remote/fa/download'
    status_is 301 'the other language without its slash'
    goes_to "http://$site/remote/fa/download/" 'the other language without its slash'
    setting default_language fa

    step "the settings: what only the owner knows"
    setting official_service_live 1
    seed "$state/empty.json"
    page '/remote/en/'
    has 'The official service is open' 'the official service, when it is open'
    lacks 'The official service is not open yet' 'no contradicting sentence'
    page '/remote/'
    has 'سرویس رسمی آغاز به کار کرده است' 'the official service, in Persian'
    lacks 'سرویس رسمی هنوز آغاز به کار نکرده است' 'no contradicting sentence, in Persian'
    setting official_service_live 0
    setting packages_signed 1
    seed "$state/stable.json"
    page '/remote/en/download/'
    lacks 'The installers are not code-signed' 'signed packages: no general notice'
    exactly 'Not code-signed' 1 'signed packages: only the file whose name says "unsigned" is labelled'
    page '/remote/en/security/'
    lacks 'The release artifacts are not signed' 'signed packages: nothing on the security page'
    setting packages_signed 0
    page '/remote/en/security/'
    has 'The release artifacts are not signed' 'unsigned packages: on the security page'

    step "the site itself in Persian"
    wpx language core install fa_IR >/dev/null
    wpx site switch-language fa_IR
    seed "$state/empty.json"
    page '/remote/en/download/'
    status_is 200 'the first request after the site language changed to Persian'
    has '<html lang="en-US" dir="ltr">' 'English page in a Persian site'
    has 'No release has been published yet' 'English page in a Persian site: text'
    lacks 'دانلود مای‌تل' 'English page in a Persian site: no Persian'
    page '/remote/download/'
    has '<html lang="fa-IR" dir="rtl">' 'Persian page in a Persian site'
    has 'هنوز هیچ نسخه‌ای منتشر نشده است' 'Persian page in a Persian site: text'
    page '/remote/en/help/'
    has 'Nothing to install yet' 'English help page in a Persian site'
    page '/remote/en/security/'
    has 'The release artifacts are not signed' 'English security page in a Persian site'
    wpx site switch-language en_US

    step "the settings page: for an administrator, not for anyone else"
    wpx eval 'wp_set_current_user( 0 ); ob_start(); MyTelRemotePages\Settings::render_page(); exit( "" === ob_get_clean() ? 0 : 1 );' || fail 'settings page: shown without the capability'
    ok
    wpx eval 'exit( has_action( "admin_menu", array( MyTelRemotePages\Settings::class, "add_page" ) ) && has_action( "admin_init", array( MyTelRemotePages\Settings::class, "register" ) ) ? 0 : 1 );' || fail 'settings page: not registered with WordPress'
    ok
    # register() is what WordPress runs on admin_init; it is called directly here, so that the other callbacks of that action do not run outside the admin area.
    wpx eval 'wp_set_current_user( 1 ); require_once ABSPATH . "wp-admin/includes/admin.php"; MyTelRemotePages\Settings::register(); MyTelRemotePages\Settings::render_page();' > "$state/settings.html"
    grep -q 'name="mytel_remote_pages_settings\[github_repository\]"' "$state/settings.html" || fail 'settings page: no repository field'
    ok
    grep -q 'value="mytel-one/MytelRemot"' "$state/settings.html" || fail 'settings page: default repository'
    ok
    grep -q 'name="mytel_remote_pages_settings\[official_service_live\]"' "$state/settings.html" || fail 'settings page: no field for the official service'
    ok
    grep -q 'name="mytel_remote_pages_settings\[default_language\]"' "$state/settings.html" || fail 'settings page: no field for the default language'
    ok
    grep -q 'name="_wpnonce"' "$state/settings.html" || fail 'settings page: no nonce'
    ok
    grep -q '/remote/' "$state/settings.html" || fail 'settings page: addresses of the pages'
    ok

    step "the shortcode, in the content and in Elementor data"
    seed "$state/empty.json"
    post_path() { wpx post list --post__in="$1" --field=url | sed "s#^http://$site##"; }
    post_id="$(wpx post create --post_title='Embed lab' --post_status=publish --porcelain --post_content='[mytel_remote page="download" lang="fa"]')"
    page "$(post_path "$post_id")"
    status_is 200 'embedded shortcode'
    has "id='mytel-remote-pages-css'" 'stylesheet in the head'
    has '<div class="mr mr-embed" lang="fa-IR" dir="rtl">' 'embed wrapper'
    has 'هنوز هیچ نسخه‌ای منتشر نشده است' 'embedded page in Persian'
    lacks '<h1>دانلود مای‌تل ریموت</h1>' 'embed has no h1'
    has '<h2>دانلود مای‌تل ریموت</h2>' 'embed headings one level lower'
    lacks '"@type":"Organization"' 'embed brings no structured data unless asked for'
    elementor_id="$(wpx post create --post_title='Elementor lab' --post_status=publish --porcelain)"
    wpx post meta update "$elementor_id" _elementor_data '[{"settings":{},"shortcode":"[mytel_remote page=\"help\" schema=\"yes\"]"}]'
    page "$(post_path "$elementor_id")"
    has "id='mytel-remote-pages-css'" 'stylesheet when the shortcode sits in Elementor data'
    lacks 'mr-embed' 'no embed without a shortcode in the content'
    wpx post update "$elementor_id" --post_content='[mytel_remote page="help" schema="yes"]'
    page "$(post_path "$elementor_id")"
    has 'mr-embed' 'embed from the content'
    has '"@type":"FAQPage"' 'structured data only when asked for'
    lacks '"@type":"Organization"' 'embed with structured data still has no Organization'
    wpx post delete "$post_id" "$elementor_id" --force

    step "another base address, with MYTEL_REMOTE_SLUG"
    wpx config set MYTEL_REMOTE_SLUG "'mytel-remote'" --raw
    wpx plugin deactivate "$plugin"
    wpx plugin activate "$plugin"
    page '/mytel-remote/download/'
    status_is 200 '/mytel-remote/download/'
    has "http://$site/mytel-remote/download/" 'canonical with the other slug'
    page '/remote/download/'
    status_is 404 '/remote/download/ with the other slug'
    wpx config delete MYTEL_REMOTE_SLUG
    wpx plugin deactivate "$plugin"
    wpx plugin activate "$plugin"

    step "the live GitHub API, whatever it answers now"
    forget
    page '/remote/en/download/'
    # Whatever GitHub answers, the page has to answer and to say which state it is in.
    status_is 200 'the repository of the product, whatever GitHub answers'
    live_state="$(state_text)"
    [ -n "$live_state" ] || fail "the repository of the product: the page names no state (HTTP $HTTP)"
    ok
    say "   repository of the product: $live_state"
    setting github_repository mytel-one/this-repository-does-not-exist
    forget
    page '/remote/en/download/'
    say "   a repository that does not exist: $(state_text)"
    status_is 200 'a repository that does not exist'
    lacks 'href="https://github.com/mytel-one/this-repository-does-not-exist/releases/download/' 'a repository that does not exist: no file link'
    setting github_repository mytel-one/MytelRemot
    # GitHub is made unreachable from inside the web container: its name now
    # points at the container itself, where nothing listens on port 443.
    # /etc/hosts is a mounted file there: it has to be rewritten in place.
    docker exec "$wp" sh -c 'echo "127.0.0.1 api.github.com" >>/etc/hosts'
    forget
    page '/remote/en/download/'
    docker exec "$wp" sh -c "$hosts_without_github"
    status_is 200 'GitHub cannot be reached'
    has 'The list of releases could not be loaded' 'GitHub cannot be reached: honest state'
    has 'Releases on GitHub' 'GitHub cannot be reached: still a link to GitHub'
    lacks 'href="https://github.com/mytel-one/MytelRemot/releases/download/' 'GitHub cannot be reached: no file link'
    forget

    step "deactivation removes the rules, uninstall removes the settings"
    seed "$state/empty.json"
    wpx plugin deactivate "$plugin"
    rules_are 0
    page '/remote/'
    status_is 404 'after deactivation'
    wpx eval "if ( get_transient( '$transient' ) !== false ) { exit( 1 ); }"
    ok
    wpx eval 'update_option( "mytel_remote_pages_stable", array( "repository" => "mytel-one/MytelRemot", "tag" => "v9.9.9-lab", "checked" => 1 ), false );'
    wpx plugin uninstall "$plugin"
    wpx eval "if ( get_option( '$option' ) !== false || get_option( 'mytel_remote_pages_stable', false ) !== false || get_transient( '$transient' ) !== false || is_dir( WP_PLUGIN_DIR . '/mytel-remote-pages' ) ) { exit( 1 ); }"
    ok

    step "PHP wrote nothing to debug.log"
    log="$(docker exec "$wp" sh -c 'cat /var/www/html/wp-content/debug.log 2>/dev/null || true')"
    [ -z "$log" ] || fail "debug.log:\n$log"
    ok

    say "$passed checks passed"
}

# ------------------------------------------------------------------ export
export_pages() {
    # The eight pages exactly as the plugin serves them, with the addresses made
    # relative: the name of the lab becomes mytel.one, pages and assets become files.
    local dest="$preview"
    install_plugin
    setting font_stylesheet_url '' # Nothing is requested from another server by a file opened locally.
    forget
    seed "$state/empty.json" # The product has no release: the preview shows that state.
    # (After the setting: every change of the settings forgets the cached answer,
    # and a page that is written with a cold cache would differ from its twin.)
    rm -rf "$dest/index.html" "$dest/en" "$dest/download" "$dest/help" "$dest/security" "$dest/assets"
    mkdir -p "$dest/assets/brand" "$dest/en/download" "$dest/en/help" "$dest/en/security" "$dest/download" "$dest/help" "$dest/security"
    cp "$package/assets/mytel-remote-pages.css" "$dest/assets/"
    cp "$package/assets/brand/"*.svg "$dest/assets/brand/"

    export_one() { # <path> <file> <depth>
        local up='' i=0
        page "$1"
        status_is 200 "export $1"
        while [ "$i" -lt "$3" ]; do up="../$up"; i=$((i + 1)); done
        sed -E \
            -e "s#http://$site/#https://mytel.one/#g" \
            -e "s#href=\"/remote/en/help/\"#href=\"${up}en/help/index.html\"#g" \
            -e "s#href=\"/remote/en/download/\"#href=\"${up}en/download/index.html\"#g" \
            -e "s#href=\"/remote/en/security/\"#href=\"${up}en/security/index.html\"#g" \
            -e "s#href=\"/remote/en/\"#href=\"${up}en/index.html\"#g" \
            -e "s#href=\"/remote/help/\"#href=\"${up}help/index.html\"#g" \
            -e "s#href=\"/remote/download/\"#href=\"${up}download/index.html\"#g" \
            -e "s#href=\"/remote/security/\"#href=\"${up}security/index.html\"#g" \
            -e "s#href=\"/remote/\"#href=\"${up}index.html\"#g" \
            -e "s#href=\"/wp-content/plugins/mytel-remote-pages/assets/#href=\"${up}assets/#g" \
            -e 's#\?ver=[0-9.]+"#"#g' \
            <<<"$BODY" >"$dest/$2"
    }
    export_one '/remote/' index.html 0
    export_one '/remote/download/' download/index.html 1
    export_one '/remote/help/' help/index.html 1
    export_one '/remote/security/' security/index.html 1
    export_one '/remote/en/' en/index.html 1
    export_one '/remote/en/download/' en/download/index.html 2
    export_one '/remote/en/help/' en/help/index.html 2
    export_one '/remote/en/security/' en/security/index.html 2

    ! grep -rFl "$site" "$dest" --include='*.html' || fail "the name of the lab is still in the preview"
    setting font_stylesheet_url 'https://mytel.one/wp-content/uploads/mytel-fonts/vazirmatn-v33.003/Vazirmatn-local.css?ver=33.003'
    forget
    say "wrote eight pages to $dest"
}

# ------------------------------------------------------------------- down
down() {
    docker rm -f "$wp" "$db" >/dev/null 2>&1 || true
    docker network rm "$net" >/dev/null 2>&1 || true
    rm -rf "$state"
}

case "${1:-}" in
up) up ;;
smoke) write_states; smoke ;;
export) write_states; export_pages ;;
down) down ;;
*)
    echo "usage: $0 up|smoke|export|down" >&2
    exit 2
    ;;
esac
