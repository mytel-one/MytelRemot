#!/usr/bin/env bash
# The quick installer (installer/install.sh): what it refuses before it does
# anything, its own checksum, Docker's signing key, the dry run, and a whole
# installation against the stand-in for Docker of tests/docker-shim.sh.
# Nothing here needs an engine: no container is started, nothing is installed.
set -u
. "${TESTS_DIR:?}/lib.sh"
T_WORK="$(mktemp -d)"
export T_WORK
make_docker_shim
# The network of these tests (DEF-092): a stand-in for `ip` answers with the
# default route of a machine whose address is 203.0.113.7, and one for
# `hostname -I` with another address. What the installer finds on the machine
# is thereby the same in every run.
printf '%s\n' '#!/bin/sh' 'echo "1.0.0.0 via 10.0.0.1 dev eth0 src 203.0.113.7 uid 0"' > "$T_WORK/bin/ip"
# shellcheck disable=SC2016  # the stand-in is a script of its own; it reads its arguments when it runs
printf '%s\n' '#!/bin/sh' '[ "${1:-}" = -I ] && { echo "198.51.100.9 2001:db8::1"; exit 0; }' 'exec /bin/hostname "$@"' > "$T_WORK/bin/hostname"
chmod +x "$T_WORK/bin/ip" "$T_WORK/bin/hostname"
load_libs common preflight deploy
# The installer is sourced, never run: its functions are what is tested.
MYTEL_INSTALL_SOURCED=1
# shellcheck source=../install.sh
. "$TESTS_DIR/../install.sh"
# Where the installer puts the tool's libraries in these tests (not the
# repository, which is mounted read-only). The installer loads the libraries a
# second time out of the image, so it is given as an environment variable.
export MYTEL_REMOTE_CLI_LIB_DIR="$T_WORK/lib"
# Read by the libraries that were loaded above (install_cli of deploy.sh).
# shellcheck disable=SC2034
LIB_DIR="$T_WORK/lib"
INSTALLER="$TESTS_DIR/../install.sh"

# t_installer "what" CODE arguments of installer_main...
t_installer() { local what="$1" code="$2"; shift 2; t_rc "$what" "$code" try installer_main "$@"; }
# t_installerf "what" CODE FUNCTION arguments...   (a FUNCTION of this file
# that sets an environment and calls installer_main with its arguments)
t_installerf() { local what="$1" code="$2"; shift 2; t_rc "$what" "$code" try "$@"; }
# t_refused ARGUMENTS...: the installer refuses these arguments (exit code 2).
t_refused() {
    local what
    what="$(printf "'%s' " "$@")"
    t_installer "${what% }" 2 --yes "$@"
}
fresh_install_dir() { rm -rf "$T_WORK/install"; }
# 1 when the installation directory of these tests exists, else 0.
install_dir_there() { [ -e "$T_WORK/install" ] && echo 1 || echo 0; }
# How many of the paths exist (a glob that matches nothing is none).
count_existing() {
    local n=0 p
    for p in "$@"; do [ -e "$p" ] && n=$((n + 1)); done
    echo "$n"
}
# The names of the entries of a directory, sorted, each followed by a space.
entry_names() {
    local f
    for f in "$1"/*; do [ -e "$f" ] && printf '%s ' "$(basename "$f")"; done
}

# What the image carries, for the stand-in: the libraries and the deployment
# files, as the real image has them under /opt/mytel-remote.
fill_image() {
    local f
    rm -rf "$SHIM_DIR/run-tar-from"
    mkdir -p "$SHIM_DIR/run-tar-from/cli/lib" "$SHIM_DIR/run-tar-from/deploy"
    for f in common preflight deploy; do cp "$TESTS_DIR/../lib/$f.sh" "$SHIM_DIR/run-tar-from/cli/lib/"; done
    cp "$TESTS_DIR/../lib/app-tool.php" "$SHIM_DIR/run-tar-from/cli/lib/"
    cp "$TESTS_DIR/../mytel-remote" "$SHIM_DIR/run-tar-from/cli/"
    for f in $DEPLOY_FILES; do printf '# version one\n' > "$SHIM_DIR/run-tar-from/deploy/$f"; done
}
# Docker as the target has it: answering, with the released image on the machine.
docker_ready_with_image() {
    touch "$SHIM_DIR/docker-up"
    fill_image
    printf '1.0.5\n' > "$SHIM_DIR/label-dashsaman_mytel-remote_1.0.5"
    printf 'mytel-remote-app running healthy mytel-remote:1.0.5\n' > "$SHIM_DIR/inspect"
}
# The installer, run without a terminal, as a script would run it.
#   run_installer arguments...     output in T_OUT, exit code in T_RC
run_installer() {
    T_OUT="$(installer_main "$@" 2>&1 </dev/null)"
    T_RC=$?
    return 0
}

t_group "the arguments"
for h in remote.example.com a.b-c.example.co x.io 123.example; do
    t_ok "hostname '$h'" valid_hostname "$h"
done
for h in https://remote.example.com remote.example.com/ remote.example.com:8443 'REMOTE EXAMPLE' remote..example.com -remote.example.com remote-.example.com 'remote. example.com' ''; do
    if valid_hostname "$h" >/dev/null 2>&1; then t_count; t_fail "not a hostname: '$h'"; else t_count; t_pass "not a hostname: '$h'"; fi
done
for p in 1 80 8080 65535; do t_ok "port $p" valid_port "$p"; done
for p in 0 65536 abc 80a '' -1 ' 80'; do
    if valid_port "$p" >/dev/null 2>&1; then t_count; t_fail "not a port: '$p'"; else t_count; t_pass "not a port: '$p'"; fi
done
for u in admin operator.name a_b-c d@e.example; do
    t_ok "login name '$u'" valid_username "$u"
done
for a in 203.0.113.7 10.0.0.1 10.20.30.40 172.16.0.1 172.31.255.254; do
    t_ok "IPv4 address '$a'" valid_ipv4 "$a"
done
for a in '' '203.0.113.7 ' '203.0.113' '203.0.113.7.1' '203.0.113.256' '999.1.1.1' 'fe80::1' 'a.b.c.d'; do
    if valid_ipv4 "$a" >/dev/null 2>&1; then t_count; t_fail "not an IPv4 address: '$a'"; else t_count; t_pass "not an IPv4 address: '$a'"; fi
done
for a in 10.1.2.3 172.16.0.1 172.31.9.9 10.20.30.40 127.0.0.1; do
    t_ok "private address '$a'" ipv4_private "$a"
done
for a in 203.0.113.7 8.8.8.8 172.15.0.1 172.32.0.1 192.169.0.1; do
    if ipv4_private "$a" >/dev/null 2>&1; then t_count; t_fail "not a private address: '$a'"; else t_count; t_pass "not a private address: '$a'"; fi
done
for u in '' 'a b' 'a;b' 'a/b' 'ümit' 'a"b'; do
    if valid_username "$u" >/dev/null 2>&1; then t_count; t_fail "not a login name: '$u'"; else t_count; t_pass "not a login name: '$u'"; fi
done

t_group "the password policy is the same in the installer and in the library"
for pw in 'Fitting-Passw0rd' 'Short1a' 'aaaaaaaaaaaa1' 'AAAAAAAAAAA1' 'aaaaaaaaAAAA' 'aaaaaaaaAAA1 ' "aaaaaaaaAAA1'x" 'aaaaaaaaAAAä1' '' $'a\tb'; do
    a="$(password_problem "$pw")"
    # The installer was sourced last, so its copy is in effect; the library's
    # copy is read from its file.
    b="$(bash -c '. "$1"; printf "%s" "$(password_problem "$2")"' _ "$TESTS_DIR/../lib/common.sh" "$pw")"
    t_eq "policy for '$pw': installer and library agree" "$a" "$b"
done

t_group "Docker's signing key"
t_eq "the fixture is Docker's key" "$(docker_key_fingerprint "$TESTS_DIR/fixtures/docker.asc")" "$DOCKER_SIGNING_KEY_FINGERPRINT"
t_ok "it is accepted" is_docker_signing_key "$TESTS_DIR/fixtures/docker.asc"
if command -v gpg >/dev/null 2>&1; then
    export GNUPGHOME="$T_WORK/gnupg"
    mkdir -p "$GNUPGHOME" && chmod 700 "$GNUPGHOME"
    if gpg --batch --passphrase '' --pinentry-mode loopback --quick-gen-key 'Someone Else <else@example.com>' default default never >/dev/null 2>&1; then
        gpg --armor --export else@example.com > "$T_WORK/other.asc" 2>/dev/null
        if [ -s "$T_WORK/other.asc" ]; then
            other="$(docker_key_fingerprint "$T_WORK/other.asc")"
            t_matches "another key has another fingerprint" "$other" '^[0-9A-F]{40}$'
            t_lacks "and not Docker's" "$other" "$DOCKER_SIGNING_KEY_FINGERPRINT"
            if is_docker_signing_key "$T_WORK/other.asc"; then t_count; t_fail "another key is not accepted"; else t_count; t_pass "another key is not accepted"; fi
        fi
    fi
    unset GNUPGHOME
fi
printf 'this is no key\n' > "$T_WORK/not-a-key.asc"
t_eq "a file that is no key has no fingerprint" "$(docker_key_fingerprint "$T_WORK/not-a-key.asc")" ''
if is_docker_signing_key "$T_WORK/not-a-key.asc"; then t_count; t_fail "a file that is no key is not accepted"; else t_count; t_pass "a file that is no key is not accepted"; fi

t_group "the installer checks its own checksum"
cp "$INSTALLER" "$T_WORK/install-copy.sh"
unset MYTEL_REMOTE_INSTALL_SHA256
t_rc "nothing to compare with: no check" 0 try verify_own_checksum "$T_WORK/install-copy.sh"
sum="$(sha256sum "$T_WORK/install-copy.sh" | awk '{ print $1 }')"
# checksum_as CHECKSUM SCRIPT
checksum_as() { MYTEL_REMOTE_INSTALL_SHA256="$1" verify_own_checksum "$2"; }
t_rc "the right checksum" 0 try checksum_as "$sum" "$T_WORK/install-copy.sh"
t_rc "a wrong checksum: exit code 11" 11 try checksum_as 0000000000000000000000000000000000000000000000000000000000000000 "$T_WORK/install-copy.sh"
printf '%s  install-copy.sh\n' "$sum" > "$T_WORK/install-copy.sh.sha256"
t_rc "the checksum file published next to it" 0 try verify_own_checksum "$T_WORK/install-copy.sh"
printf '%s  install-copy.sh\n' 1111111111111111111111111111111111111111111111111111111111111111 > "$T_WORK/install-copy.sh.sha256"
t_rc "a wrong checksum file: exit code 11" 11 try verify_own_checksum "$T_WORK/install-copy.sh"
rm -f "$T_WORK/install-copy.sh.sha256"
t_rc "piped into a shell, with a checksum given: refused, exit code 11" 11 try checksum_as "$sum" bash

t_group "refused before anything happens: exit code 2"
fresh_install_dir
rm -f "$SHIM_DIR/docker-up"
# Every argument is given as it is, an empty value too: an option that is
# refused for its value is refused for that value, not for a way of writing it.
t_refused --db oracle
t_refused --db ''
t_refused --tls maybe
t_refused --tls ''
t_refused --http-port 21116
t_refused --http-port 21118
t_refused --http-port 0
t_refused --http-port 70000
t_refused --http-port abc
t_refused --domain https://remote.example.com
t_refused --domain remote.example.com:8443
t_refused --domain remote..example.com
t_refused --data-dir var/lib/mytel-remote
t_refused --admin-username 'bad name'
t_refused --no-such-option
t_refused --image
t_refused --domain
t_refused --db external
t_installer "built-in TLS without a name" 2 --yes --tls builtin
t_installer "no terminal and no --yes" 2 --domain remote.example.com
t_has "says what is missing" "$T_OUT" "--yes"
t_installer "an external database without the connection" 2 --yes --db external
t_has "names the variables" "$T_OUT" "DB_HOST"
printf 'Short1a\n' > "$T_WORK/password-file"
t_installer "a password file with a weak password" 2 --yes --admin-password-file "$T_WORK/password-file"
t_has "says why" "$T_OUT" "cannot be used: it is shorter than 12 characters"
t_installer "a password file that cannot be read" 2 --yes --admin-password-file "$T_WORK/no-such-file"
try bash "$INSTALLER" --version
t_eq "--version: exit code" "$T_RC" 0
t_has "names the version" "$T_OUT" "1.0.5"
try bash "$INSTALLER" --help
t_eq "--help: exit code" "$T_RC" 0
t_has "shows the options" "$T_OUT" "--admin-password-file"
t_lacks "the first line of the file is not part of the help" "$T_OUT" "#!/usr/bin/env bash"
t_eq "nothing was written by any of these" "$(install_dir_there)" 0
docker_log_reset
t_eq "and Docker was not asked anything" "$(docker_calls)" 0

t_group "an external database: the connection comes from the environment"
external_db_all() {
    export DB_HOST=192.0.2.10 DB_PORT=3307 DB_DATABASE=remote DB_USERNAME=remote DB_PASSWORD='Pw-With!Symbols9x'
    installer_main "$@"
}
external_db_no_port() {
    export DB_HOST=192.0.2.10 DB_DATABASE=remote DB_USERNAME=remote DB_PASSWORD='Pw-With!Symbols9x'
    installer_main "$@"
}
t_installerf "with all five values it passes the checks (dry run)" 0 external_db_all --yes --dry-run --db external
t_has "the plan names the database" "$T_OUT" "external"
t_installerf "without the port: the same (dry run)" 0 external_db_no_port --yes --dry-run --db external
external_db_no_host() {
    export DB_DATABASE=remote DB_USERNAME=remote DB_PASSWORD='Pw-With!Symbols9x'
    installer_main "$@"
}
t_installerf "without the address it is refused" 2 external_db_no_host --yes --dry-run --db external

t_group "a dry run changes nothing"
docker_log_reset
t_installer "without Docker on the machine" 0 --yes --dry-run
t_has "says Docker would be installed" "$T_OUT" "download.docker.com"
t_has "says it is a dry run" "$T_OUT" "Dry run"
t_has "the plan: image" "$T_OUT" "dashsaman/mytel-remote:1.0.5"
t_has "the plan: database" "$T_OUT" "sqlite"
t_has "the plan: data directory" "$T_OUT" "/var/lib/mytel-remote"
t_has "the plan: password" "$T_OUT" "generated, shown once"
t_eq "no installation directory" "$(install_dir_there)" 0
t_lacks "nothing is downloaded or run" "$(docker_log)" "<pull>"
t_lacks "no container is started" "$(docker_log)" "<run>"
t_lacks "Docker is not installed" "$(docker_log)" "<apt-get>"
t_installer "with a name and built-in TLS" 0 --yes --dry-run --domain remote.example.com --tls builtin
t_has "the name in the plan" "$T_OUT" "remote.example.com"
docker_ready_with_image
t_installer "with Docker and the image there, the checks of the image run too" 0 --yes --dry-run --data-dir "$T_WORK/data"
t_has "the libraries were taken out of the image" "$(docker_log)" "<run> <--rm> <--network> <none> <--user> <82:82> <--entrypoint> <tar> <dashsaman/mytel-remote:1.0.5> <-C> </opt/mytel-remote> <-cf> <-> <cli>"
t_lacks "the image is there: nothing is downloaded" "$(docker_log)" "<pull>"
t_eq "still no installation directory" "$(install_dir_there)" 0

t_group "the address of the installation when it has no name"
# (DEF-092) Without a name and without an address, desktop and mobile apps were
# told the servers are at "localhost", which only works on the host itself. The
# installer now finds the address of the machine on its network and has apps
# use that, unless another one is given; the browser client follows the address
# the console is opened with either way.
t_eq "found: the source address of the default route" "$(host_ipv4)" 203.0.113.7
mv "$T_WORK/bin/ip" "$T_WORK/ip.stand-in"
t_eq "without a default route: the first address of the machine" "$(host_ipv4)" 198.51.100.9
mv "$T_WORK/ip.stand-in" "$T_WORK/bin/ip"
t_installer "an address that is not one is refused" 2 --yes --dry-run --public-ipv4 203.0.113.999
t_has "and says what it takes" "$T_OUT" "is not an IPv4 address"
t_installer "one of its numbers above 255 is refused too" 2 --yes --dry-run --public-ipv4 203.0.113.300
t_installer "an address given is taken" 0 --yes --dry-run --public-ipv4 198.51.100.4
t_has "in the plan" "$T_OUT" "address:   198.51.100.4"
t_installer "without one, the address of the machine is in the plan" 0 --yes --dry-run
t_has "the plan names the address found" "$T_OUT" "address:   203.0.113.7"
t_installer "with a name, no address is looked for" 0 --yes --dry-run --domain remote.example.com --tls builtin
t_lacks "the plan has no address line" "$T_OUT" "address:"
t_installer "a name and an address together are allowed" 0 --yes --dry-run --domain remote.example.com --tls proxy --public-ipv4 198.51.100.4
t_lacks "the plan has no address line there either" "$T_OUT" "address:"
# Without Docker and without the image, the installer shows its first plan and
# returns before the libraries of the image are there: the address is found there too.
rm -f "$SHIM_DIR/docker-up" "$SHIM_DIR/label-dashsaman_mytel-remote_1.0.5"
t_installer "the first plan, without Docker and the image" 0 --yes --dry-run
t_has "names the address found" "$T_OUT" "address:       203.0.113.7"
touch "$SHIM_DIR/docker-up"
printf '1.0.5\n' > "$SHIM_DIR/label-dashsaman_mytel-remote_1.0.5"

t_group "a whole installation, against the stand-in"
docker_ready_with_image
fresh_install_dir
docker_log_reset
run_installer --yes --data-dir "$T_WORK/data"
out="$T_OUT"
t_eq "exit code" "$T_RC" 0
t_has "reports the installation" "$out" "is installed"
t_has "says the password was generated" "$out" "generated but not printed"
t_has "says how to get it" "$out" "MYTEL_REMOTE_ADMIN_PASSWORD="
t_has "the address of the console is the address found on the machine" "$out" "http://203.0.113.7:8080"
t_has "the administrator" "$out" "Administrator: admin"
t_has "reminds of plain HTTP" "$out" "plain HTTP"
t_has "the tool" "$out" "status|doctor|backup|update|help"
t_lacks "a public address: no word of clients from other networks" "$out" "port forward"
t_eq ".env exists, for root only" "$(stat -c %a "$T_WORK/install/.env")" 600
password="$(env_get MYTEL_REMOTE_ADMIN_PASSWORD)"
t_matches "a password was generated for the administrator" "$password" '^[A-Za-z0-9]{20}$'
t_count
if grep -qF -- "$password" <<<"$out"; then t_fail "the password is not in the output"; else t_pass "the password is not in the output"; fi
t_eq "settings: version" "$(env_get MYTEL_REMOTE_VERSION)" 1.0.5
t_eq "settings: the address apps are told" "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)" 203.0.113.7
t_eq "settings: image" "$(env_get MYTEL_REMOTE_IMAGE)" dashsaman/mytel-remote:1.0.5
t_eq "settings: database" "$(env_get MYTEL_REMOTE_DB)" sqlite
t_eq "settings: TLS" "$(env_get MYTEL_REMOTE_TLS)" none
t_eq "settings: port" "$(env_get MYTEL_REMOTE_HTTP_PORT)" 8080
t_eq "settings: data directory" "$(env_get MYTEL_REMOTE_DATA_DIR)" "$T_WORK/data"
t_lacks "APP_NAME is not set anywhere" "$(cat "$T_WORK/install/.env")" "APP_NAME"
t_eq "compose.files" "$(cat "$T_WORK/install/compose.files")" compose.yml
t_eq "the state records the version" "$(state_get MYTEL_REMOTE_INSTALLED_VERSION)" 1.0.5
for f in $DEPLOY_FILES; do t_eq "$f is installed" "$(test -f "$T_WORK/install/$f" && echo yes)" yes; done
t_eq "the tool is installed, executable" "$(test -x "$T_WORK/bin/mytel-remote" && echo yes)" yes
t_eq "the libraries are installed next to it" "$(entry_names "$T_WORK/lib")" "app-tool.php common.sh deploy.sh preflight.sh "
t_eq "the data directory is made, closed to others" "$(stat -c %a "$T_WORK/data")" 711
t_matches "Compose was started for this project, with its directory and file" "$(docker_log)" '<compose> <--project-name> <mytel-remote> <--project-directory> <.+> <-f> <.+/compose.yml> <up> <-d> <--remove-orphans>'
t_eq "nothing of the stages is left" "$(count_existing "${TMPDIR:-/tmp}"/mytel-remote-stage.* "${TMPDIR:-/tmp}"/mytel-remote-install.*)" 0

t_group "running the installer again over an installation: .env and data stay"
old_password="$password"
sed -i 's/version one/version two/' "$SHIM_DIR/run-tar-from/deploy/compose.yml"
printf '1.0.6\n' > "$SHIM_DIR/label-mytel-remote_1.0.6"
printf 'mytel-remote-app running healthy mytel-remote:1.0.6\n' > "$SHIM_DIR/inspect"
printf 'Fitting-Passw0rdFromFile\n' > "$T_WORK/password-file"
docker_log_reset
run_installer --yes --image mytel-remote:1.0.6 --http-port 9090 --admin-username operator --admin-password-file "$T_WORK/password-file" --data-dir "$T_WORK/data"
out="$T_OUT"
t_eq "exit code" "$T_RC" 0
t_has "says it is installed already" "$out" "already installed"
t_has "and that .env and the data are kept" "$out" "keeps .env and the data"
t_has "shows the version change" "$out" "1.0.5 -> 1.0.6"
t_has "shows the image change" "$out" "dashsaman/mytel-remote:1.0.5 -> mytel-remote:1.0.6"
t_has "shows what changes in the files" "$out" "+# version two"
t_has "says the password file was not used" "$out" "was not used"
t_has "and how a password is changed" "$out" "reset-password USER"
t_count
if grep -qF -- "Fitting-Passw0rdFromFile" <<<"$out"; then t_fail "the password of the file is not in the output"; else t_pass "the password of the file is not in the output"; fi
t_eq "the administrator's password is the one of the first installation" "$(env_get MYTEL_REMOTE_ADMIN_PASSWORD)" "$old_password"
t_eq "the administrator's name is kept" "$(env_get MYTEL_REMOTE_ADMIN_USERNAME)" admin
t_lacks "nothing is exported, so nothing is named as not kept" "$out" "in .env:"
t_eq "the image is the new one" "$(env_get MYTEL_REMOTE_IMAGE)" mytel-remote:1.0.6
t_eq "the version is the one the image reports" "$(env_get MYTEL_REMOTE_VERSION)" 1.0.6
t_eq "the port was changed, as given" "$(env_get MYTEL_REMOTE_HTTP_PORT)" 9090
t_eq "the previous file is kept" "$(cat "$T_WORK/install/previous/compose.yml")" "# version one"
t_installer "another database is refused: exit code 12" 12 --yes --db mariadb --data-dir "$T_WORK/data"
t_has "and why" "$T_OUT" "cannot change the database type"
t_installer "another data directory is refused: exit code 12" 12 --yes --data-dir "$T_WORK/other-data"
t_has "and why" "$T_OUT" "cannot move it"
t_eq "a refused change leaves .env as it was" "$(env_get MYTEL_REMOTE_DB)" sqlite
t_eq "an address that was not given is left as it was" "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)" 203.0.113.7
run_installer --yes --public-ipv4 10.20.30.40 --data-dir "$T_WORK/data"
out="$T_OUT"
t_eq "an address given on an existing installation: exit code" "$T_RC" 0
t_eq "it is written" "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)" 10.20.30.40
t_has "the console is shown at it" "$out" "http://10.20.30.40:9090"
t_has "and that clients from other networks need the public address" "$out" "address translation or a port forward"

t_group "the version the image reports"
fresh_install_dir
printf '1.9.0\n' > "$SHIM_DIR/label-dashsaman_mytel-remote_1.0.5"
docker_log_reset
t_installer "the released image under another version than this installer: exit code 8" 8 --yes --data-dir "$T_WORK/data"
t_has "names both" "$T_OUT" "reports version 1.9.0, not 1.0.5"
t_has "says nothing was changed" "$T_OUT" "nothing was changed"
t_eq "nothing was installed" "$(install_dir_there)" 0
t_eq "and nothing was started" "$(grep -c -- '--remove-orphans' "$SHIM_LOG")" 0
# The "v" a tag carries is not part of the version: a label that has it is read without it.
docker_ready_with_image
printf 'v1.0.5\n' > "$SHIM_DIR/label-dashsaman_mytel-remote_1.0.5"
t_installer "the released image with a 'v' before its version in its label: installed" 0 --yes --data-dir "$T_WORK/data"
t_eq "with the version of this installer" "$(env_get MYTEL_REMOTE_VERSION)" 1.0.5
fresh_install_dir
printf '2.0.0\n' > "$SHIM_DIR/label-mytel-remote_2.0.0"
docker_ready_with_image
t_installer "an image given by name is taken as it names itself" 0 --yes --data-dir "$T_WORK/data" --image mytel-remote:2.0.0
t_eq "with its own version" "$(env_get MYTEL_REMOTE_VERSION)" 2.0.0
fresh_install_dir
docker_ready_with_image
# The image is not on this machine, and it cannot be downloaded.
rm -f "$SHIM_DIR/label-dashsaman_mytel-remote_1.0.5"
touch "$SHIM_DIR/pull-fails"
docker_log_reset
t_installer "the image cannot be downloaded: exit code 10" 10 --yes --data-dir "$T_WORK/data"
t_has "says what to check" "$T_OUT" "registry can be reached"
t_has "and names the way without Internet" "$T_OUT" "load the image from its file"
t_eq "nothing was installed" "$(install_dir_there)" 0
t_eq "and nothing was started" "$(grep -c -- '--remove-orphans' "$SHIM_LOG")" 0
rm -f "$SHIM_DIR/pull-fails"
docker_ready_with_image
docker_log_reset
run_installer --yes --data-dir "$T_WORK/data"
out="$T_OUT"
t_eq "an image that is on the machine already is not downloaded again" "$T_RC" 0
t_lacks "no pull" "$(docker_log)" "<pull>"
t_has "and it says so" "$out" "is on this machine already"
fresh_install_dir

t_group "MariaDB: two passwords are made, and neither is shown"
docker_ready_with_image
fresh_install_dir
run_installer --yes --db mariadb --data-dir "$T_WORK/data"
out="$T_OUT"
t_eq "exit code" "$T_RC" 0
t_has "the database is announced" "$out" "mariadb"
t_eq "compose.files" "$(cat "$T_WORK/install/compose.files")" $'compose.yml\ncompose.mariadb.yml'
for key in DB_PASSWORD MYTEL_REMOTE_DB_ROOT_PASSWORD; do
    value="$(env_get "$key")"
    t_matches "$key was generated" "$value" '^[A-Za-z0-9]{20}$'
    t_count
    if grep -qF -- "$value" <<<"$out"; then t_fail "$key is not in the output"; else t_pass "$key is not in the output"; fi
done
t_eq "the application's database user" "$(env_get DB_USERNAME)" mytel
t_eq "the database name" "$(env_get DB_DATABASE)" mytel_remote
t_eq "and it is the private service" "$(env_get DB_HOST)" db
run_installer --yes --db mariadb --data-dir "$T_WORK/data"
out="$T_OUT"
t_eq "running it again keeps the database passwords" "$(env_get MYTEL_REMOTE_DB_ROOT_PASSWORD)" "$value"
t_has "nothing about generating a password this time" "$out" "is installed"
t_lacks "no password shown" "$out" "shown this once"

t_group "servers of one's own: the settings are checked before anything is done"
# The .env of a valid installation with servers of its own; KEY, when given,
# is the name under which the public key of the ID server is written.
own_servers_env() {
    fresh_install_dir
    mkdir -p "$T_WORK/install"
    printf 'MYTEL_REMOTE_ADMIN_PASSWORD=%s\nMYTEL_REMOTE_ID_SERVER=hbbs.example.com:21116\nMYTEL_REMOTE_RELAY_SERVER=hbbs.example.com:21117\n' "$(new_password)" > "$T_WORK/install/.env"
    [ -z "${1:-}" ] || printf '%s=%s\n' "$1" "$(head -c 32 /dev/urandom | base64 | tr -d '\n')" >> "$T_WORK/install/.env"
}
own_servers_env
t_rc "without the key of the ID server: exit code 12" "$EXIT_CONFIG" try validate_settings
t_has "names the setting that is missing" "$T_OUT" "MYTEL_REMOTE_SERVER_PUBLIC_KEY"
own_servers_env MYTEL_REMOTE_SERVER_PUBLIC_KEY
t_rc "with MYTEL_REMOTE_SERVER_PUBLIC_KEY: accepted" 0 try validate_settings
own_servers_env CORTENDESK_PUBLIC_KEY
t_rc "the key under the application's own name: accepted as before" 0 try validate_settings
own_servers_env MYTEL_REMOTE_SERVER_PUBLIC_KEY
sed -i '/^MYTEL_REMOTE_RELAY_SERVER=/d' "$T_WORK/install/.env"
t_rc "the ID server without the relay server: exit code 12" "$EXIT_CONFIG" try validate_settings
t_has "says both are needed" "$T_OUT" "set both MYTEL_REMOTE_ID_SERVER and MYTEL_REMOTE_RELAY_SERVER"
fresh_install_dir

t_group "a variable exported to the installer: named when it is not kept, never with its value"
# DEF-022. Compose reads an exported variable before the same key in .env, so an
# exported value is in effect for one start of the stack only: the next start by
# the tool reads .env again. The installer keeps only what it writes into .env,
# so before the start it names what it does not keep: the names, never a value.
# (The paths the tests move, MYTEL_REMOTE_CLI_*, are exported all along here.)
docker_ready_with_image
fresh_install_dir
mkdir -p "$T_WORK/install"
printf '%s\n' 'MYTEL_REMOTE_TLS=none' 'MYTEL_REMOTE_HTTP_PORT=8080' 'MYTEL_REMOTE_HSTS=on' 'DB_PORT=3306' > "$T_WORK/install/.env"
# Each is the note, run in a given environment (try runs it in a subshell, so
# what one exports stays there).
nothing_exported() { note_unkept_environment; }
set_not_exported() { MYTEL_REMOTE_TRUSTED_PROXIES=203.0.113.7 DB_PASSWORD='Set-Not-Exported-Passw0rd'; note_unkept_environment; }
exported_as_in_the_file() { export MYTEL_REMOTE_TLS=none MYTEL_REMOTE_HTTP_PORT=8080 MYTEL_REMOTE_HSTS=on DB_PORT=3306; note_unkept_environment; }
exported_not_in_the_file() { export MYTEL_REMOTE_TRUSTED_PROXIES=203.0.113.7; note_unkept_environment; }
exported_with_another_value() { export MYTEL_REMOTE_TLS=proxy; note_unkept_environment; }
exported_password() { export DB_PASSWORD='Exported-Not-Kept-Passw0rd'; note_unkept_environment; }
exported_several() { export MYTEL_REMOTE_TRUSTED_PROXIES=203.0.113.7 DB_CONNECTION=sqlite MYTEL_REMOTE_HSTS=off DB_PORT=3307; note_unkept_environment; }
exported_empty() { export MYTEL_REMOTE_TRUSTED_PROXIES='' MYTEL_REMOTE_HSTS=''; note_unkept_environment; }
exported_no_settings() {
    # The names that begin like a setting but are not one (docs/DEPLOYMENT.md).
    export MYTEL_REMOTE_BOOTSTRAP_VERSION=9.9.9 MYTEL_REMOTE_RELEASES_URL=file:///nowhere MYTEL_REMOTE_INSTALL_SHA256=0000000000000000000000000000000000000000000000000000000000000000 \
        MYTEL_REMOTE_INSTALLED_VERSION=9.9.9 MYTEL_REMOTE_INSTALLED_AT=2020-01-01T00:00:00Z MYTEL_REMOTE_UPDATED_AT=2020-01-01T00:00:00Z MYTEL_REMOTE_PREVIOUS_IMAGE=none \
        MYTEL_REMOTE_CLI_PROC_NET=/elsewhere
    note_unkept_environment
}
exported_no_setting_names() { export db_host=elsewhere MYTEL_REMOTE_noSetting=x; note_unkept_environment; }
exported_with_a_line_break() { export SOME_OTHER_VARIABLE=$'line one\nDB_HOST=looks-like-a-variable'; note_unkept_environment; }
t_rc "nothing exported: exit code" 0 try nothing_exported
t_eq "nothing exported: nothing is said" "$T_OUT" ''
t_rc "set in the shell but not exported: exit code" 0 try set_not_exported
t_eq "set in the shell but not exported: nothing is said (it does not reach the engine)" "$T_OUT" ''
t_rc "exported with the values the file holds: exit code" 0 try exported_as_in_the_file
t_eq "exported with the values the file holds: nothing is said" "$T_OUT" ''
t_rc "exported and not in the file: exit code" 0 try exported_not_in_the_file
t_has "exported and not in the file: it is named" "$T_OUT" "not in .env: MYTEL_REMOTE_TRUSTED_PROXIES"
t_has "and it says where the setting belongs" "$T_OUT" "A setting belongs in $T_WORK/install/.env"
t_has "and how it is put into effect" "$T_OUT" "run: $T_WORK/bin/mytel-remote start"
t_lacks "its value is not printed" "$T_OUT" "203.0.113.7"
t_rc "exported with another value than the file: exit code" 0 try exported_with_another_value
t_has "exported with another value than the file: it is named" "$T_OUT" "another value than in .env: MYTEL_REMOTE_TLS"
t_lacks "the exported value is not printed" "$T_OUT" "proxy"
t_lacks "and a variable that agrees with the file is not named with it" "$T_OUT" "MYTEL_REMOTE_HTTP_PORT"
t_rc "an exported password: exit code" 0 try exported_password
t_has "an exported password: the name is given" "$T_OUT" "not in .env: DB_PASSWORD"
t_lacks "an exported password: the password is not" "$T_OUT" 'Exported-Not-Kept-Passw0rd'
t_rc "several at once: exit code" 0 try exported_several
t_matches "those missing from the file, in the order of the environment" "$T_OUT" '^ *not in \.env: DB_CONNECTION MYTEL_REMOTE_TRUSTED_PROXIES$'
t_matches "those with another value, in the order of the environment" "$T_OUT" '^ *another value than in \.env: DB_PORT MYTEL_REMOTE_HSTS$'
t_rc "exported as empty: exit code" 0 try exported_empty
t_lacks "exported as empty, with no key in the file: not named, it changes nothing" "$T_OUT" "MYTEL_REMOTE_TRUSTED_PROXIES"
t_has "exported as empty, where the file holds a value: named (the empty value is what the containers get)" "$T_OUT" "another value than in .env: MYTEL_REMOTE_HSTS"
t_rc "names that are no settings: exit code" 0 try exported_no_settings
t_eq "names that are no settings (the bootstrap's, the tool's own, the state's): nothing is said" "$T_OUT" ''
t_rc "names that are not setting names: exit code" 0 try exported_no_setting_names
t_eq "names that are not setting names (lower-case): nothing is said, nothing is refused" "$T_OUT" ''
t_rc "a value with a line break that looks like a variable: exit code" 0 try exported_with_a_line_break
t_eq "a value with a line break that looks like a variable: nothing is said" "$T_OUT" ''

# Through the installer, against the stand-in.
fresh_install_dir
install_hsts_exported() { export MYTEL_REMOTE_HSTS=on; installer_main "$@"; }
t_installerf "a whole installation with a setting exported to it" 0 install_hsts_exported --yes --data-dir "$T_WORK/data"
t_has "the installer names the variable it does not keep" "$T_OUT" "not in .env: MYTEL_REMOTE_HSTS"
t_has "and installs all the same" "$T_OUT" "is installed"
t_count
if env_has MYTEL_REMOTE_HSTS; then t_fail "it is not kept: nothing is written into .env"; else t_pass "it is not kept: nothing is written into .env"; fi
note_line="$(printf '%s\n' "$T_OUT" | grep -n -F 'not in .env: MYTEL_REMOTE_HSTS' | cut -d: -f1)"
start_line="$(printf '%s\n' "$T_OUT" | grep -n -F 'Starting MyTel Remote.' | cut -d: -f1)"
t_count
if [ -n "$note_line" ] && [ -n "$start_line" ] && [ "$note_line" -lt "$start_line" ]; then t_pass "it is said before the stack is started"; else t_fail "it is said before the stack is started" "named on line '${note_line:-none}', start on line '${start_line:-none}'"; fi
t_installerf "the installer again over the installation, the variable still exported" 0 install_hsts_exported --yes --data-dir "$T_WORK/data"
t_has "still not kept, so it is named again" "$T_OUT" "not in .env: MYTEL_REMOTE_HSTS"
run_installer --yes --data-dir "$T_WORK/data"
t_eq "nothing exported: exit code" "$T_RC" 0
t_lacks "nothing exported: nothing is named" "$T_OUT" "in .env:"

fresh_install_dir
external_db_kept() {
    export DB_HOST=192.0.2.10 DB_PORT=3307 DB_DATABASE=remote DB_USERNAME=remote DB_PASSWORD='Pw-With!Symbols9x'
    installer_main "$@"
}
external_db_kept_no_port() {
    export DB_HOST=192.0.2.10 DB_DATABASE=remote DB_USERNAME=remote DB_PASSWORD='Pw-With!Symbols9x'
    installer_main "$@"
}
external_db_other_address() {
    export DB_HOST=192.0.2.99 DB_DATABASE=remote DB_USERNAME=remote DB_PASSWORD='Pw-With!Symbols9x'
    installer_main "$@"
}
# --db external is the one case where the installer takes settings from its
# environment: it writes them into .env as they are, so they are kept and not named.
t_installerf "an external database: the connection from the environment is kept" 0 external_db_kept --yes --db external --data-dir "$T_WORK/data"
t_eq "the address is in .env" "$(env_get DB_HOST)" 192.0.2.10
t_eq "the port is in .env" "$(env_get DB_PORT)" 3307
t_eq "the password is in .env" "$(env_get DB_PASSWORD)" 'Pw-With!Symbols9x'
t_lacks "kept, so none of it is named" "$T_OUT" "DB_"
fresh_install_dir
t_installerf "without the port: kept, and the port with its default" 0 external_db_kept_no_port --yes --db external --data-dir "$T_WORK/data"
t_eq "the port in .env" "$(env_get DB_PORT)" 3306
t_lacks "kept, so none of it is named" "$T_OUT" "DB_"
t_installerf "the installer again over it, with another address exported" 0 external_db_other_address --yes --db external --data-dir "$T_WORK/data"
t_has ".env is left as it is on an existing installation, so the exported address is named" "$T_OUT" "another value than in .env: DB_HOST"
t_eq "and .env still holds its own" "$(env_get DB_HOST)" 192.0.2.10
t_lacks "the exported address is not printed" "$T_OUT" "192.0.2.99"

fresh_install_dir
admin_password_exported() { export MYTEL_REMOTE_ADMIN_PASSWORD='Exported-Admin-Passw0rd'; installer_main "$@"; }
t_installerf "an administrator password exported to the installer" 0 admin_password_exported --yes --data-dir "$T_WORK/data"
t_has "the installer does not read it: it generates one, and names the exported one" "$T_OUT" "another value than in .env: MYTEL_REMOTE_ADMIN_PASSWORD"
t_eq "and .env holds the generated one" "$(env_get MYTEL_REMOTE_ADMIN_PASSWORD | sed -E 's/^[A-Za-z0-9]{20}$/generated/')" generated
t_lacks "the exported password is not in the output" "$T_OUT" 'Exported-Admin-Passw0rd'
fresh_install_dir
data_dir_exported() { export MYTEL_REMOTE_DATA_DIR=/elsewhere/mytel-remote; installer_main "$@"; }
t_installerf "a data directory exported to the installer" 0 data_dir_exported --yes --data-dir "$T_WORK/data"
t_has "the directory comes from --data-dir only, so the exported one is named" "$T_OUT" "another value than in .env: MYTEL_REMOTE_DATA_DIR"
t_eq "and the one given is in .env" "$(env_get MYTEL_REMOTE_DATA_DIR)" "$T_WORK/data"

fresh_install_dir
printf '1.0.6\n' > "$SHIM_DIR/label-mytel-remote_1.0.6"
# The installer as a script of its own, with the released image and version
# exported: it assigns both its own values before anything reads them (an
# exported name stays exported), and writes those into .env.
try env MYTEL_REMOTE_IMAGE=mytel-remote:1.0.6 MYTEL_REMOTE_VERSION=9.9.9 bash "$INSTALLER" --yes --data-dir "$T_WORK/data" </dev/null
t_eq "no image given: the installer's own image is installed (exit code)" "$T_RC" 0
t_eq "and written into .env" "$(env_get MYTEL_REMOTE_IMAGE)" dashsaman/mytel-remote:1.0.5
t_lacks "the environment and .env agree, so nothing is named" "$T_OUT" "in .env:"
try env MYTEL_REMOTE_IMAGE=mytel-remote:1.0.6 MYTEL_REMOTE_VERSION=9.9.9 bash "$INSTALLER" --yes --data-dir "$T_WORK/data" --image mytel-remote:1.0.6 </dev/null
t_eq "an image given: installed (exit code)" "$T_RC" 0
t_has "the exported values are not what was written, so both are named" "$T_OUT" "another value than in .env: MYTEL_REMOTE_IMAGE MYTEL_REMOTE_VERSION"
t_eq "and .env holds what was given" "$(env_get MYTEL_REMOTE_IMAGE)" mytel-remote:1.0.6
fresh_install_dir

t_group "Docker is installed under the code name of the release of this system"
# The package manager and the network are stood in for: their calls are
# recorded, and the key of the repository is the fixture of these tests.
# (Docker's repository names its suites jammy, noble, bookworm, trixie, and
# has no release by its number: 22.04 is not a suite there.)
fake_bin="$T_WORK/fake-bin"
mkdir -p "$fake_bin"
cat > "$fake_bin/apt-get" <<'STANDIN'
#!/usr/bin/env bash
printf '%s\n' "$*" >> "$APT_LOG"
case "$*" in install*docker-ce*) touch "$SHIM_DIR/docker-up" ;; esac
STANDIN
cat > "$fake_bin/apt-cache" <<'STANDIN'
#!/usr/bin/env bash
printf '     500 https://download.docker.com/linux/ubuntu jammy/stable amd64 Packages\n'
STANDIN
cat > "$fake_bin/curl" <<'STANDIN'
#!/usr/bin/env bash
out='' url=''
while [ $# -gt 0 ]; do
    case "$1" in
        -o) out="$2"; shift 2 ;;
        -w) shift 2 ;;
        -*) shift ;;
        *) url="$1"; shift ;;
    esac
done
printf '%s\n' "$url" >> "$CURL_LOG"
case "$url" in
    */gpg) cp "$FIXTURE_KEY" "$out" ;;
    *) if [ -e "$SUITE_MISSING" ]; then printf 404; elif [ -e "$NETWORK_DOWN" ]; then printf 000; else printf 200; fi ;;
esac
STANDIN
chmod +x "$fake_bin"/*
os_release() { printf 'ID=%s\nVERSION_ID="%s"\nVERSION_CODENAME=%s\n' "$1" "$2" "$3" > "$T_WORK/os-release-$3"; }
os_release ubuntu 22.04 jammy
os_release ubuntu 24.04 noble
os_release debian 12 bookworm
os_release debian 13 trixie
printf 'ID=linuxmint\nVERSION_ID="22"\nVERSION_CODENAME=vanessa\n' > "$T_WORK/os-release-other"
printf 'ID=ubuntu\nVERSION_ID="99.04"\n' > "$T_WORK/os-release-nocode"
# ensure_docker_as SYSTEM ETC: pf_ensure_docker on a machine whose system is
# the file os-release-SYSTEM and whose /etc is ETC, with Docker not answering.
ensure_docker_as() {
    rm -f "$SHIM_DIR/docker-up"
    PATH="$fake_bin:$PATH" MYTEL_INSTALL_ETC="$2" MYTEL_INSTALL_OS_RELEASE="$T_WORK/os-release-$1" \
        APT_LOG="$T_WORK/apt.log" CURL_LOG="$T_WORK/curl.log" FIXTURE_KEY="$TESTS_DIR/fixtures/docker.asc" \
        SUITE_MISSING="$T_WORK/suite-missing" NETWORK_DOWN="$T_WORK/network-down" pf_ensure_docker
}
for s in jammy noble bookworm trixie; do
    case "$s" in jammy | noble) id=ubuntu ;; *) id=debian ;; esac
    try ensure_docker_as "$s" "$T_WORK/etc-$s"
    t_eq "the installer ends well on $s (exit code)" "$T_RC" 0
    t_eq "the repository for $s is named by the code name of the release" "$(grep -E '^(URIs|Suites):' "$T_WORK/etc-$s/apt/sources.list.d/docker.sources" | tr '\n' ' ')" "URIs: https://download.docker.com/linux/$id Suites: $s "
done
t_has "Docker and its Compose plugin are asked for" "$(cat "$T_WORK/apt.log")" "install -y -qq --no-install-recommends docker-ce docker-ce-cli containerd.io docker-compose-plugin"
t_has "the release of the suite is read on the repository before anything depends on it" "$(cat "$T_WORK/curl.log")" "https://download.docker.com/linux/debian/dists/trixie/InRelease"
try ensure_docker_as nocode "$T_WORK/etc-nocode"
t_eq "a system that names no code name: exit code" "$T_RC" 4
t_has "says what is missing" "$T_OUT" "VERSION_CODENAME"
t_eq "and nothing was written" "$(count_existing "$T_WORK/etc-nocode")" 0
try ensure_docker_as other "$T_WORK/etc-other"
t_eq "a system this installer is not written for: exit code" "$T_RC" 4
touch "$T_WORK/suite-missing"
try ensure_docker_as jammy "$T_WORK/etc-none"
rm -f "$T_WORK/suite-missing"
t_eq "a release the repository has none for: exit code" "$T_RC" 4
t_has "names the system, not the network" "$T_OUT" "no release for this system (ubuntu, jammy)"
t_eq "no source was written" "$(count_existing "$T_WORK/etc-none/apt/sources.list.d")" 0
touch "$T_WORK/network-down"
try ensure_docker_as noble "$T_WORK/etc-down"
rm -f "$T_WORK/network-down"
t_eq "the repository not reachable at that point: exit code" "$T_RC" 10
t_has "names the network" "$T_OUT" "could not read the release for noble"
stale="$T_WORK/etc-stale/apt/sources.list.d"
mkdir -p "$stale"
printf 'Types: deb\nURIs: https://download.docker.com/linux/ubuntu\nSuites: 22.04\nComponents: stable\n' > "$stale/docker.sources"
try ensure_docker_as jammy "$T_WORK/etc-stale"
t_eq "a file written before under the number of the release is replaced" "$(grep '^Suites:' "$stale/docker.sources")" "Suites: jammy"
own="$T_WORK/etc-own/apt"
mkdir -p "$own"
printf 'deb https://download.docker.com/linux/ubuntu jammy stable\n' > "$own/sources.list"
try ensure_docker_as jammy "$T_WORK/etc-own"
t_eq "a source of the customer's own is left alone: no file is added" "$(count_existing "$own/sources.list.d")" 0
rm -f "$SHIM_DIR/docker-up"

t_group "the bootstrap checks the checksum before it runs the installer"
rel="$T_WORK/release"
mkdir -p "$rel"
cp "$INSTALLER" "$rel/install.sh"
out="$(MYTEL_REMOTE_RELEASES_URL="file://$rel" sh "$TESTS_DIR/../bootstrap.sh" --version 2>&1 </dev/null)"
t_eq "without the checksum file: exit code 10" "$?" 10
t_has "names the file" "$out" "install.sha256"
( cd "$rel" && sha256sum install.sh > install.sha256 )
out="$(MYTEL_REMOTE_RELEASES_URL="file://$rel" sh "$TESTS_DIR/../bootstrap.sh" --version 2>&1 </dev/null)"
t_eq "with it: the installer runs" "$?" 0
t_has "and answers" "$out" "1.0.5"
printf '%s  install.sh\n' 2222222222222222222222222222222222222222222222222222222222222222222 > "$rel/install.sha256"
out="$(MYTEL_REMOTE_RELEASES_URL="file://$rel" sh "$TESTS_DIR/../bootstrap.sh" --version 2>&1 </dev/null)"
t_eq "a changed installer: exit code 11" "$?" 11
t_has "and nothing was run" "$out" "Nothing was run"
t_eq "the temporary directory is gone" "$(count_existing "${TMPDIR:-/tmp}"/mytel-remote-install.*)" 0
# The other form of the address: the folder that holds the folders of the versions.
base="$T_WORK/release-base/v9.9.9"
mkdir -p "$base"
cp "$rel/install.sh" "$base/"
( cd "$base" && sha256sum install.sh > install.sha256 )
out="$(MYTEL_REMOTE_BOOTSTRAP_VERSION=9.9.9 MYTEL_REMOTE_RELEASES_URL="file://$T_WORK/release-base" sh "$TESTS_DIR/../bootstrap.sh" --version 2>&1 </dev/null)"
t_eq "given the folder that holds the folders of the versions: the installer runs" "$?" 0
out="$(MYTEL_REMOTE_BOOTSTRAP_VERSION=9.9.9 MYTEL_REMOTE_RELEASES_URL="file://$T_WORK/release-base/" sh "$TESTS_DIR/../bootstrap.sh" --version 2>&1 </dev/null)"
t_eq "the same with a slash at the end (exit code)" "$?" 0

t_group "the bootstrap of the installation without a container checks the checksum, and names the version to the installer"
# A folder that holds an installer and its checksum, as a release does. The
# installer is a stand-in: it writes what it was given, one argument per line.
rel="$T_WORK/release-native/v9.9.9"
mkdir -p "$rel"
cat > "$rel/install-native.sh" <<'STANDIN'
#!/usr/bin/env bash
printf '%s\n' "$@" > "$NATIVE_TEST_ARGS"
STANDIN
args="$T_WORK/native-args"
native_bootstrap() {
    NATIVE_TEST_ARGS="$args" MYTEL_REMOTE_BOOTSTRAP_VERSION=9.9.9 MYTEL_REMOTE_RELEASES_URL="file://$T_WORK/release-native" \
        sh "$TESTS_DIR/../bootstrap-native.sh" --yes --domain remote.example.com 2>&1 </dev/null
}
rm -f "$args"
out="$(native_bootstrap)"
t_eq "without the checksum file: exit code 10" "$?" 10
t_has "names the file" "$out" "install-native.sha256"
( cd "$rel" && sha256sum install-native.sh > install-native.sha256 )
rm -f "$args"
out="$(native_bootstrap)"
t_eq "with it: the installer runs" "$?" 0
t_eq "and is given the version of the bootstrap first, then the options" "$(tr '\n' ' ' < "$args")" "--version 9.9.9 --yes --domain remote.example.com "
rm -f "$args"
out="$(MYTEL_REMOTE_BOOTSTRAP_VERSION=9.9.9 MYTEL_REMOTE_RELEASES_URL="file://$rel" NATIVE_TEST_ARGS="$args" sh "$TESTS_DIR/../bootstrap-native.sh" --yes --domain remote.example.com 2>&1 </dev/null)"
t_eq "given the folder of the version itself, the other form of the address: the installer runs" "$?" 0
t_eq "with the same options" "$(tr '\n' ' ' < "$args")" "--version 9.9.9 --yes --domain remote.example.com "
printf '%s  install-native.sh\n' 2222222222222222222222222222222222222222222222222222222222222222222 > "$rel/install-native.sha256"
rm -f "$args"
out="$(native_bootstrap)"
t_eq "a changed installer: exit code 11" "$?" 11
t_has "and nothing was run" "$out" "Nothing was run"
t_eq "the stand-in was not started" "$(count_existing "$args")" 0
t_eq "the temporary directory is gone" "$(count_existing "${TMPDIR:-/tmp}"/mytel-remote-native-install.*)" 0

t_group "Docker is addressed only through the gate"
# Outside common.sh (the gate) and install.sh (it runs before the libraries
# exist), a docker command would be a way around the gate. Comments and quoted
# text (messages that name a command) are not commands.
strip() { grep -v -E '^[^:]+:[0-9]+:[[:space:]]*#' | sed -E 's/"[^"]*"/""/g' | grep -n -E '(^|[^A-Za-z_-])docker +[a-z-]' | grep -v -E ':[[:space:]]*#' || true; }
out="$(grep -n -E '.' "$TESTS_DIR"/../lib/preflight.sh "$TESTS_DIR"/../lib/deploy.sh "$TESTS_DIR"/../lib/doctor.sh "$TESTS_DIR"/../lib/backup.sh "$TESTS_DIR"/../mytel-remote "$TESTS_DIR"/../bootstrap.sh | strip)"
t_eq "no docker command outside the gate" "$out" ''
# What the installer and the gate ask of Docker, as a set of subcommands.
out="$(grep -n -E '.' "$INSTALLER" "$TESTS_DIR/../lib/common.sh" | grep -v -E '^[^:]+:[0-9]+:[[:space:]]*#' | sed -E 's/"[^"]*"/""/g' | grep -o -E 'docker +[a-z-]+' | sed -E 's/^docker +//' | sort -u | tr '\n' ' ')"
t_eq "and only these subcommands" "$out" "compose image info ps pull run "

t_group "every start of the stack names first what it does not keep"
# update, rollback, restore and start are run by the end-to-end test only, so
# their sources are read here: in every function that starts the whole stack,
# the note comes before the start.
out="$(awk '
    /^[A-Za-z_][A-Za-z0-9_]*\(\) \{/ { fn = $0; sub(/\(\).*/, "", fn); named = 0 }
    /^[[:space:]]*#/ { next }
    /^[[:space:]]*note_unkept_environment[[:space:]]*$/ { named = 1 }
    /dc up -d --remove-orphans/ { if (!named) print FILENAME ":" FNR ": " fn }
' "$TESTS_DIR"/../lib/deploy.sh "$TESTS_DIR"/../lib/backup.sh "$TESTS_DIR"/../mytel-remote)"
t_eq "in every function that starts the whole stack, the note comes first" "$out" ''
# (DEF-095) `restart` used to restart the containers, which keeps the settings
# they were made with: a changed settings file never reached them. It makes
# them again now, as a start does.
t_eq "the whole stack is started in five places: the installer, update and rollback, restore, start and restart" \
    "$(cat "$TESTS_DIR"/../lib/deploy.sh "$TESTS_DIR"/../lib/backup.sh "$TESTS_DIR"/../mytel-remote | grep -c -E '^[^#]*dc up -d --remove-orphans')" 5
t_eq "and the containers are never merely restarted" \
    "$(cat "$TESTS_DIR"/../lib/deploy.sh "$TESTS_DIR"/../lib/backup.sh "$TESTS_DIR"/../mytel-remote | grep -c -E '^[^#]*dc restart')" 0

t_group "the daily backup schedule is written the way the guide writes it"
# (DEF-024) `backup --schedule --daily 02:30 --keep 7` is the command of the guide and of the
# help. The parser took the next word as the argument of --schedule, so the command stopped
# with "unknown option", and --keep never reached the timer. The parser of the tool is run
# here with a stand-in for what installs the timer, so that no systemd is needed.
schedule_probe() (
    set +e
    load_libs common preflight deploy doctor backup
    eval "$(sed '$d' "$TESTS_DIR/../mytel-remote")"
    # shellcheck disable=SC2329  # called by the parser of the tool, not from here
    backup_schedule() { printf 'schedule %s time=%s keep=%s recipient=%s\n' "$1" "${BACKUP_TIME:-02:30}" "${BACKUP_KEEP:-}" "${BACKUP_RECIPIENT:-}"; }
    cmd_backup "$@"
)
out="$(schedule_probe --schedule --daily 02:30 --keep 7 2>&1)"
t_eq "the command of the guide installs the timer with its time and its retention" "$out" "schedule on time=02:30 keep=7 recipient="
out="$(schedule_probe --schedule on --daily 03:10 2>&1)"
t_eq "on may be written" "$out" "schedule on time=03:10 keep= recipient="
out="$(schedule_probe --schedule off 2>&1)"
t_eq "off removes the timer" "$out" "schedule off time=02:30 keep= recipient="
out="$(schedule_probe --schedule 2>&1)"
t_eq "alone, it means on at the default time" "$out" "schedule on time=02:30 keep= recipient="
out="$(schedule_probe --schedule --keep 4 --daily 05:00 2>&1)"
t_eq "the order of the options is free" "$out" "schedule on time=05:00 keep=4 recipient="
t_rc "another word after --schedule is refused" "$EXIT_USAGE" schedule_probe --schedule maybe
t_has "and says what it takes" "$T_OUT" "--schedule takes on or off"
t_rc "a retention that is not a number is refused" "$EXIT_USAGE" schedule_probe --schedule --daily 02:30 --keep seven
# Without systemd the timer cannot be installed; the command printed for another scheduler
# carries the retention, which the manual backup alone used to read.
# shellcheck disable=SC2329  # the stand-ins are called by backup_schedule, not from here
out="$(load_libs common backup; systemd_running() { return 1; }; BACKUP_KEEP=7; backup_schedule on 2>&1)"
t_has "the command for another scheduler carries the retention" "$out" "backup --scheduled --keep 7"
# The timer itself, where systemd is absent: a stand-in for systemctl takes the calls, and
# the unit files are written the same way.
mkdir -p "$T_WORK/bin"
printf '%s\n' '#!/bin/sh' "echo \"call: \$*\" >> '$T_WORK/systemctl.log'" > "$T_WORK/bin/systemctl"
chmod +x "$T_WORK/bin/systemctl"
PATH="$T_WORK/bin:$PATH"
rm -f /etc/systemd/system/mytel-remote-backup.service /etc/systemd/system/mytel-remote-backup.timer
: > "$T_WORK/systemctl.log"
# shellcheck disable=SC2329
out="$(load_libs common backup; systemd_running() { return 0; }; BACKUP_TIME=02:30; BACKUP_KEEP=7; backup_schedule on 2>&1)"
t_has "and says when" "$out" "A backup is made every day around 02:30."
t_eq "the service runs the tool with the retention" "$(sed -n 's/^ExecStart=//p' /etc/systemd/system/mytel-remote-backup.service)" "$T_WORK/bin/mytel-remote backup --scheduled --keep 7"
t_eq "the timer fires every day at that time" "$(sed -n 's/^OnCalendar=//p' /etc/systemd/system/mytel-remote-backup.timer)" "*-*-* 02:30:00"
t_has "and catches up a run the machine was off for" "$(cat /etc/systemd/system/mytel-remote-backup.timer)" "Persistent=true"
t_eq "the timer is enabled" "$(cat "$T_WORK/systemctl.log")" "$(printf 'call: daemon-reload\ncall: enable --now mytel-remote-backup.timer\ncall: list-timers mytel-remote-backup.timer --no-pager')"
: > "$T_WORK/systemctl.log"
# shellcheck disable=SC2329
out="$(load_libs common backup; systemd_running() { return 0; }; backup_schedule off 2>&1)"
t_has "off says what it did" "$out" "The scheduled backup was removed."
t_eq "the files are gone" "$(find /etc/systemd/system -maxdepth 1 -name 'mytel-remote-backup.*' | wc -l)" 0
t_eq "and the timer was stopped" "$(cat "$T_WORK/systemctl.log")" "$(printf 'call: disable --now mytel-remote-backup.timer\ncall: daemon-reload')"
rm -f "$T_WORK/bin/systemctl" /etc/systemd/system/mytel-remote-backup.service /etc/systemd/system/mytel-remote-backup.timer

t_group "a wrong retention or a wrong time is refused before anything happens, and nothing half-made stays"
# (DEF-083) `backup --keep abc` wrote the backup, printed an error of the shell and
# ended with the exit code 0. (DEF-084) `--daily 25:00` was taken, systemd refused
# the timer later, and its two unit files stayed on the disk.
backup_probe() (
    set +e
    load_libs common preflight deploy doctor backup
    eval "$(sed '$d' "$TESTS_DIR/../mytel-remote")"
    # shellcheck disable=SC2329  # the stand-ins are called by the parser of the tool, not from here
    backup_make() { printf 'A BACKUP WAS MADE\n'; }
    # shellcheck disable=SC2329  # called by the parser of the tool, not from here
    require_installed() { :; }
    cmd_backup "$@"
)
out="$(backup_probe --keep abc 2>&1)"
t_has "a retention that is not a number is refused with a message" "$out" "--keep needs a number such as 7"
t_lacks "with the line of an unexpected stop" "$out" "stopped unexpectedly"
for value in 0 -1 1.5 seven; do
    t_lacks "the retention '$value' writes no backup" "$(backup_probe --keep "$value" 2>&1)" "A BACKUP WAS MADE"
done
out="$(backup_probe --keep 7 2>&1)"
t_has "a number is taken" "$out" "A BACKUP WAS MADE"
t_rc "a time of day that is no time of day is refused" "$EXIT_USAGE" schedule_probe --schedule --daily 25:00
t_has "and says what it takes" "$T_OUT" "a time of day from 00:00 to 23:59"
t_rc "so is a minute past 59" "$EXIT_USAGE" schedule_probe --schedule on --daily 12:71
# The timer that systemd cannot enable: the two unit files written a moment before
# are removed again, instead of staying as a timer that never runs.
mkdir -p "$T_WORK/bin"
# shellcheck disable=SC2016  # the stand-in is a script of its own; it expands $* when systemctl is called
printf '%s\n' '#!/bin/sh' "echo \"call: \$*\" >> '$T_WORK/systemctl.log'" 'case "$1" in enable) exit 1 ;; esac' > "$T_WORK/bin/systemctl"
chmod +x "$T_WORK/bin/systemctl"
PATH="$T_WORK/bin:$PATH"
rm -f /etc/systemd/system/mytel-remote-backup.service /etc/systemd/system/mytel-remote-backup.timer
: > "$T_WORK/systemctl.log"
# shellcheck disable=SC2329  # the stand-in is called by backup_schedule, not from here
schedule_that_cannot_be_enabled() ( load_libs common backup; systemd_running() { return 0; }; backup_schedule on )
t_rc "a timer that cannot be enabled ends with an error" "$EXIT_ERROR" schedule_that_cannot_be_enabled
t_has "and says that nothing was left behind" "$T_OUT" "nothing was left behind"
t_eq "the unit files are gone" "$(find /etc/systemd/system -maxdepth 1 -name 'mytel-remote-backup.*' | wc -l)" 0
t_has "the disk was told twice" "$(cat "$T_WORK/systemctl.log")" "$(printf 'call: daemon-reload\ncall: enable --now mytel-remote-backup.timer\ncall: daemon-reload')"
rm -f "$T_WORK/bin/systemctl"

t_group "logs: the number of lines is written either way"
# `logs --tail 50`, as the usage says, was refused; only `--tail=50` was taken.
logs_probe() (
    set +e
    load_libs common preflight deploy doctor
    eval "$(sed '$d' "$TESTS_DIR/../mytel-remote")"
    # shellcheck disable=SC2329  # the stand-in is called by the parser of the tool, not from here
    require_installed() { :; }
    cmd_logs "$@"
)
t_rc "a number of lines that is not a number is refused" "$EXIT_USAGE" logs_probe --tail abc app
t_has "and says what it takes" "$T_OUT" "a whole number"
t_rc "so is one written without a number" "$EXIT_USAGE" logs_probe --tail
t_has "with the message of the missing value" "$T_OUT" "--tail needs a number of lines"
# What the Compose call carries: the installation directory of these tests holds a
# list of Compose files again, and every call reaches the stand-in for Docker.
mkdir -p "$T_WORK/install"
printf '%s\n' compose.yml > "$T_WORK/install/compose.files"
printf 'services: {}\n' > "$T_WORK/install/compose.yml"
docker_log_reset
out="$(logs_probe --tail 5 app 2>&1)"
t_has "written with a space" "$(tail -n 1 "$SHIM_LOG")" '<logs> <--tail=5> <app>'
t_lacks "and a failure of the call prints Docker's message, not the trailer of an unexpected stop" "$out" "stopped unexpectedly"
docker_log_reset
out="$(logs_probe --tail=7 db 2>&1)"
t_has "written with an equals sign" "$(tail -n 1 "$SHIM_LOG")" '<logs> <--tail=7> <db>'
docker_log_reset
out="$(logs_probe app 2>&1)"
t_has "and 200 lines unless said" "$(tail -n 1 "$SHIM_LOG")" '<logs> <--tail=200> <app>'

t_group "doctor finishes its round when a check fails"
# (DEF-091) On an installation with built-in TLS whose name does not resolve,
# doctor printed the FAILED line and then stopped with the trailer of an
# unexpected stop: the certificate probe fails, and a failing pipeline in an
# assignment ends the command under `set -e`. The checks after it and the
# summary never ran. The checks that need Docker are stood in for here.
rm -rf "$T_WORK/install"
mkdir -p "$T_WORK/install"
doctor_env() {
    # The directory of the installation of these tests, as doctor needs it.
    # shellcheck disable=SC2317  # called below, in this file
    printf '%s\n' compose.yml compose.tls.yml > "$T_WORK/install/compose.files"
    printf 'services: {}\n' > "$T_WORK/install/compose.yml"
    printf '# stand-in\n' > "$T_WORK/install/Caddyfile"
    printf '%s\n' 'MYTEL_REMOTE_VERSION=1.0.5' 'MYTEL_REMOTE_IMAGE=dashsaman/mytel-remote:1.0.5' \
        "MYTEL_REMOTE_DOMAIN=${1-remote.test}" "MYTEL_REMOTE_TLS=${2:-builtin}" 'MYTEL_REMOTE_DB=sqlite' \
        'MYTEL_REMOTE_HTTP_PORT=8080' "MYTEL_REMOTE_DATA_DIR=$T_WORK/doctor-data" \
        "MYTEL_REMOTE_PUBLIC_IPV4=${3-}" 'MYTEL_REMOTE_ADMIN_USERNAME=admin' "MYTEL_REMOTE_ADMIN_PASSWORD=$(new_password)" \
        > "$T_WORK/install/.env"
    chmod 600 "$T_WORK/install/.env"
}
doctor_probe() (
    set +e
    load_libs common preflight deploy doctor backup
    eval "$(sed '$d' "$TESTS_DIR/../mytel-remote")"
    # shellcheck disable=SC2329  # the stand-ins are called by doctor_run, not from here
    docker_usable() { return 0; }
    # shellcheck disable=SC2329
    compose_version() { echo 5.8.1; }
    # shellcheck disable=SC2329
    project_containers() { :; }
    # shellcheck disable=SC2329
    dr_containers() { :; }
    # shellcheck disable=SC2329
    dr_console() { :; }
    # shellcheck disable=SC2329
    dr_application() { :; }
    # shellcheck disable=SC2329
    dr_keys() { :; }
    cmd_doctor
)
# A stand-in for openssl that cannot connect: nothing answers on the name.
printf '%s\n' '#!/bin/sh' 'echo "call: $*" >> "'"$T_WORK"'/openssl.log"' 'exit 1' > "$T_WORK/bin/openssl"
chmod +x "$T_WORK/bin/openssl"
: > "$T_WORK/openssl.log"
doctor_env
out="$(doctor_probe 2>&1)"
rc=$?
t_eq "a name that does not resolve: exit code" "$rc" 1
t_has "the name is reported" "$out" "remote.test does not resolve"
t_has "the certificate is reported" "$out" "no TLS service answers on remote.test:443"
t_has "the probe was made for the name" "$(cat "$T_WORK/openssl.log")" "-connect remote.test:443"
t_has "the round is finished with its summary" "$out" "check(s) failed"
t_lacks "and without the trailer of an unexpected stop" "$out" "stopped unexpectedly"
t_has "the memory of the machine is still checked after it" "$out" "MB of memory"
rm -f "$T_WORK/bin/openssl"
doctor_env '' none ''
out="$(doctor_probe 2>&1)"
t_has "without a name or an address, doctor names the address of this machine for the apps" "$out" "MYTEL_REMOTE_PUBLIC_IPV4=203.0.113.7"
doctor_env '' none 10.20.30.40
out="$(doctor_probe 2>&1)"
t_has "a private address: a note, not a warning" "$out" "note     MYTEL_REMOTE_PUBLIC_IPV4 is 10.20.30.40, an address of a private network"
t_lacks "a private address: the installation is not called into question" "$out" "warning  MYTEL_REMOTE_PUBLIC_IPV4"
doctor_env '' proxy ''
out="$(doctor_probe 2>&1)"
t_lacks "behind a reverse proxy: no word of plain HTTP" "$out" "plain HTTP"
doctor_env '' none ''
out="$(doctor_probe 2>&1)"
t_has "without TLS and without a name: the limit of plain HTTP is said" "$out" "warning  The console is served over plain HTTP"
doctor_env '' none 203.0.113.7
out="$(doctor_probe 2>&1)"
t_lacks "a public address: no warning about it" "$out" "MYTEL_REMOTE_PUBLIC_IPV4"
doctor_env remote.example.com builtin 10.20.30.40
out="$(doctor_probe 2>&1)"
t_lacks "with a name, the address is not asked about" "$out" "MYTEL_REMOTE_PUBLIC_IPV4"
rm -f "$T_WORK/openssl.log"
rm -rf "$T_WORK/install"

t_group "the answer \"none\" to the address is a change for an existing installation"
# (review of 2026-12-22) "none" in the questions left the address that an
# earlier run had written in place, while the plan had said "none". The
# questions need a terminal, so what they decide is a function of its own.
# (The directory of the installation of these tests is where env_get reads.)
address_none() { load_libs common preflight; PLAN_IPV4=''; PLAN_IPV4_NONE=1; address_is_a_change; }
address_held() { load_libs common preflight; PLAN_IPV4='10.20.30.40'; PLAN_IPV4_NONE=0; address_is_a_change; }
address_other() { load_libs common preflight; PLAN_IPV4='198.51.100.4'; PLAN_IPV4_NONE=0; address_is_a_change; }
address_nothing() { load_libs common preflight; PLAN_IPV4=''; PLAN_IPV4_NONE=0; address_is_a_change; }
mkdir -p "$T_WORK/install"
doctor_env '' none 10.20.30.40
t_rc "\"none\" while the settings hold an address: a change" 0 try address_none
t_rc "the address of the settings accepted with Enter: no change" 1 try address_held
t_rc "another address: a change" 0 try address_other
doctor_env '' none ''
t_rc "\"none\" while the settings hold no address: no change" 1 try address_none
t_rc "nothing found and nothing held: no change" 1 try address_nothing
plan_none() {
    PLAN_VERSION=1.0.5 PLAN_IMAGE=dashsaman/mytel-remote:1.0.5 PLAN_DB=sqlite PLAN_TLS=none PLAN_DOMAIN='' \
        PLAN_HTTP_PORT=8080 PLAN_IPV4='' PLAN_IPV4_NONE=1 PLAN_DATA_DIR=/var/lib/mytel-remote \
        PLAN_ADMIN_USER=admin PLAN_PASSWORD_FILE=''
    show_plan
}
t_has "the plan says that the address is removed" "$(plan_none)" "address:       none (an address written before is removed)"
rm -rf "$T_WORK/install"

t_group "update to a name that moves: the image behind the name is compared"
# (DEF-094) `update --image` with the name the installation already uses said
# "already uses" and did nothing, although the registry held another image
# under that name (a name like "main" moves with every build). The name is now
# fetched and the images compared; the image that ran is kept by its digest,
# so that the rollback goes back to it. What a real switch does besides the
# decision is stood in for here.
rm -rf "$T_WORK/install"
mkdir -p "$T_WORK/install"
printf '%s\n' compose.yml > "$T_WORK/install/compose.files"
printf 'services: {}\n' > "$T_WORK/install/compose.yml"
printf '%s\n' 'MYTEL_REMOTE_VERSION=old' 'MYTEL_REMOTE_IMAGE=example/remote:main' 'MYTEL_REMOTE_TLS=none' 'MYTEL_REMOTE_DB=sqlite' \
    'MYTEL_REMOTE_HTTP_PORT=8080' "MYTEL_REMOTE_DATA_DIR=$T_WORK/data" 'MYTEL_REMOTE_ADMIN_USERNAME=admin' \
    "MYTEL_REMOTE_ADMIN_PASSWORD=$(new_password)" > "$T_WORK/install/.env"
chmod 600 "$T_WORK/install/.env"
printf '%s\n' 'mytel-remote-app running healthy example/remote:main' > "$SHIM_DIR/inspect"
printf '%s\n' 'main' > "$SHIM_DIR/label-example_remote_main"
touch "$SHIM_DIR/docker-up"
switch_probe() (
    set +e
    load_libs common preflight deploy doctor backup
    # shellcheck disable=SC2329  # the stand-ins are called by switch_image, not from here
    require_installed() { :; }
    # shellcheck disable=SC2329
    validate_settings() { :; }
    # shellcheck disable=SC2329
    # shellcheck disable=SC2034  # read by switch_image after the backup
    backup_make() { BACKUP_MADE=/tmp/a-backup.tar.gz; }
    # shellcheck disable=SC2329
    stage_image() { STAGE_DIR="$T_WORK/stage"; }
    # shellcheck disable=SC2329
    install_deployment_files() { :; }
    # shellcheck disable=SC2329
    install_cli() { :; }
    # shellcheck disable=SC2329
    show_file_changes() { :; }
    # shellcheck disable=SC2329
    dc() { echo "compose up" >> "$T_WORK/switch.log"; }
    # shellcheck disable=SC2329
    wait_healthy() { return 0; }
    : > "$T_WORK/switch.log"
    switch_image unknown "$1"
)
out="$(switch_probe example/remote:main 2>&1)"
t_has "the same image behind the name: nothing is done" "$out" "already uses example/remote:main"
t_eq "no backup was made and nothing was started" "$(cat "$T_WORK/switch.log")" ''
t_eq "the name stays in .env" "$(env_get MYTEL_REMOTE_IMAGE)" example/remote:main
# The registry now holds another image under the same name: the console
# container was made from the old one (its id), the name now leads to the new one.
printf '%s\n' 'sha256:1111111111111111111111111111111111111111111111111111111111111111' > "$SHIM_DIR/image-of-mytel-remote-app"
printf '%s\n' 'sha256:2222222222222222222222222222222222222222222222222222222222222222' > "$SHIM_DIR/id-example_remote_main"
printf '%s\n' 'example/remote@sha256:3333333333333333333333333333333333333333333333333333333333333333' \
    > "$SHIM_DIR/digest-sha256_1111111111111111111111111111111111111111111111111111111111111111"
docker_log_reset
out="$(switch_probe example/remote:main 2>&1)"
t_has "another image behind the name: the installation moves to it" "$out" "now stands for another image"
t_has "the name was fetched first" "$(docker_log)" "<pull> <--quiet> <example/remote:main>"
t_has "and the stack was started" "$(cat "$T_WORK/switch.log")" "compose up"
t_eq "the name stays in .env there too" "$(env_get MYTEL_REMOTE_IMAGE)" example/remote:main
t_eq "the version is the one the image reports" "$(env_get MYTEL_REMOTE_VERSION)" main
t_eq "the image that ran is kept by its digest for the rollback" "$(state_get MYTEL_REMOTE_PREVIOUS_IMAGE)" \
    example/remote@sha256:3333333333333333333333333333333333333333333333333333333333333333
rm -f "$SHIM_DIR/digest-sha256_1111111111111111111111111111111111111111111111111111111111111111"
printf '%s\n' 'sha256:4444444444444444444444444444444444444444444444444444444444444444' > "$SHIM_DIR/image-of-mytel-remote-app"
printf '%s\n' 'sha256:2222222222222222222222222222222222222222222222222222222222222222' > "$SHIM_DIR/id-example_remote_main"
out="$(switch_probe example/remote:main 2>&1)"
t_has "an image loaded from a file has no digest: it moves all the same" "$out" "now stands for another image"
t_has "the image that runs is kept under a name of its own" "$out" "it is kept as mytel-remote-previous:444444444444"
t_eq "and that name is kept for the rollback" "$(state_get MYTEL_REMOTE_PREVIOUS_IMAGE)" mytel-remote-previous:444444444444
t_has "the image running was tagged with it" "$(docker_log)" "<tag> <sha256:4444444444444444444444444444444444444444444444444444444444444444> <mytel-remote-previous:444444444444>"
touch "$SHIM_DIR/tag-fails"
: > "$T_WORK/switch.log"
out="$(switch_probe example/remote:main 2>&1)"
t_has "when it cannot be kept under a name, nothing is done" "$out" "could not be kept under a name of its own. Nothing was changed"
t_eq "no backup was made and nothing was started" "$(cat "$T_WORK/switch.log")" ''
rm -f "$SHIM_DIR/tag-fails" "$SHIM_DIR/image-of-mytel-remote-app" "$SHIM_DIR/id-example_remote_main" "$SHIM_DIR/label-example_remote_main" "$T_WORK/switch.log"
rm -rf "$T_WORK/install" "$T_WORK/stage"

t_group "the tool of the installation without a container"
# (DEF-085 to DEF-089) its commands are run here with a stand-in for systemctl;
# no installation is needed.
native_tool() (
    set +e
    eval "$(sed '$d' "$TESTS_DIR/../../native/cli/mytel-remote")"
    # shellcheck disable=SC2329  # the stand-in is called by the tool, not from here
    require_installed() { :; }
    # shellcheck disable=SC2034  # read by the commands of the tool, once they run
    [ -z "${NATIVE_LOG_DIR:-}" ] || LOG_DIR="$NATIVE_LOG_DIR"
    "$@"
)
# A command of the tool, as an operator types it.
native_cmd() (
    set +e
    eval "$(sed '$d' "$TESTS_DIR/../../native/cli/mytel-remote")"
    # shellcheck disable=SC2329  # the stand-in is called by the tool, not from here
    require_installed() { :; }
    # shellcheck disable=SC2034  # read by the commands of the tool, once they run
    [ -z "${NATIVE_LOG_DIR:-}" ] || LOG_DIR="$NATIVE_LOG_DIR"
    cmd_main "$@"
)
native_wrong_command() { native_cmd nosuchcommand; }
t_rc "an unknown command is refused" 2 native_wrong_command
t_has "with a message" "$T_OUT" "there is no command 'nosuchcommand'"
t_lacks "and without the trailer of an unexpected stop" "$T_OUT" "stopped unexpectedly"
native_wrong_keep() { native_cmd backup --keep abc; }
t_rc "a retention that is not a number is refused" 2 native_wrong_keep
t_has "with a message" "$T_OUT" "--keep needs a number such as 7"
t_lacks "and without the trailer of an unexpected stop" "$T_OUT" "stopped unexpectedly"
mkdir -p "$T_WORK/logs"
seq 1 300 > "$T_WORK/logs/nginx.log"
export NATIVE_LOG_DIR="$T_WORK/logs"
native_logs() { native_cmd logs "$@"; }
t_eq "the default shows the last 200 lines" "$(native_logs nginx 2>&1 | head -n 1)" "101"
t_eq "written with a space" "$(native_logs --tail 3 nginx 2>&1)" "$(printf '298\n299\n300')"
t_eq "written with an equals sign" "$(native_logs --tail=2 nginx 2>&1)" "$(printf '299\n300')"
native_wrong_tail() { native_cmd logs --tail abc nginx; }
t_rc "a number of lines that is not a number is refused" 2 native_wrong_tail
t_lacks "with the message only" "$T_OUT" "stopped unexpectedly"
# A stop waits for the services: it stops the target, then each unit by name, and
# asks each one's state before it returns.
printf '%s\n' '#!/bin/sh' "echo \"call: \$*\" >> '$T_WORK/systemctl.log'" > "$T_WORK/bin/systemctl"
chmod +x "$T_WORK/bin/systemctl"
: > "$T_WORK/systemctl.log"
native_stop() { PATH="$T_WORK/bin:$PATH" native_tool stop_all; }
t_rc "the stop ends well" 0 native_stop
t_eq "the target and the seven units are stopped" "$(grep -c '^call: stop ' "$T_WORK/systemctl.log")" 8
t_eq "and the state of each unit is asked once" "$(grep -c '^call: show ' "$T_WORK/systemctl.log")" 7
t_eq "the target first" "$(head -n 1 "$T_WORK/systemctl.log")" "call: stop mytel-remote-native.target"
rm -f "$T_WORK/bin/systemctl"
# (review of 2026-12-22) A service that is still ending after ten seconds: the
# stop says which one and returns 1, so that a restore or a rollback does not
# move the data while something may still write to it. The wait is stood in
# for, so that the ten seconds pass at once.
# shellcheck disable=SC2016  # the stand-in is a script of its own; it reads its arguments when it runs
printf '%s\n' '#!/bin/sh' "echo \"call: \$*\" >> '$T_WORK/systemctl.log'" \
    '[ "$1" = show ] && [ "$2" = mytel-remote-native-nginx.service ] && { echo deactivating; exit 0; }' \
    'exit 0' > "$T_WORK/bin/systemctl"
printf '%s\n' '#!/bin/sh' 'exit 0' > "$T_WORK/bin/sleep"
chmod +x "$T_WORK/bin/systemctl" "$T_WORK/bin/sleep"
: > "$T_WORK/systemctl.log"
native_stop_stuck() { PATH="$T_WORK/bin:$PATH" native_tool stop_all; }
t_rc "a service still ending after ten seconds: the stop does not end well" 1 native_stop_stuck
t_has "and says which one" "$T_OUT" "Some services are still ending after 10 seconds: nginx."
t_eq "the state of each was asked ten times" "$(grep -c '^call: show mytel-remote-native-nginx.service' "$T_WORK/systemctl.log")" 10
t_eq "and nothing was stopped a second time" "$(grep -c '^call: stop ' "$T_WORK/systemctl.log")" 8
native_cmd_stop_stuck() { PATH="$T_WORK/bin:$PATH" native_cmd stop; }
t_rc "stop: the command ends with an error and not with success" 1 native_cmd_stop_stuck
t_has "and does not say that the installation is stopped" "$T_OUT" "is not fully stopped"
t_lacks "stop: the sentence of a stop that worked is not printed" "$T_OUT" "is stopped. The data is kept."
rm -f "$T_WORK/bin/systemctl" "$T_WORK/bin/sleep"
# The disk check of the doctor of the native installation (DEF-111, DEF-114): the
# number once, a disk under the limit failed, a disk that cannot be asked failed
# with a line that says so.
native_disk() { native_tool doctor_disk "$1" /data; }
t_has "the disk line of the doctor names the number once" "$(native_disk 840429 2>&1)" "ok    840429 MB free for the data"
t_lacks "and not a second time after it" "$(native_disk 840429 2>&1)" "data840429"
t_has "a disk under the limit fails" "$(native_disk 12 2>&1)" "FAIL  12 MB free for the data"
t_has "a disk that cannot be asked fails and says so" "$(native_disk '' 2>&1)" "FAIL  the free space under /data could not be read"
t_matches "the free space of a directory is a number" "$(native_tool disk_free_mb /)" '^[0-9]+$'
t_eq "and of a directory that does not exist, nothing" "$(native_tool disk_free_mb /no-such-directory-9f3a)" ''
# The unit of the web server: its stop ends with exit code 131, which systemd does
# not count as a clean stop unless the unit says so.
t_has "the unit of the web server counts its stop as a clean one" "$(cat "$TESTS_DIR/../../native/systemd/mytel-remote-native-nginx.service")" "SuccessExitStatus=131"

t_done
