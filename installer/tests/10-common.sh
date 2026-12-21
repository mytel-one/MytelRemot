#!/usr/bin/env bash
# What every command relies on: the Docker gate (dk, dc), settings in .env,
# passwords and state. Docker is the stand-in of tests/docker-shim.sh, so a
# call the tool must never make is in its log, and its absence is the proof.
set -u
. "${TESTS_DIR:?}/lib.sh"
T_WORK="$(mktemp -d)"
export T_WORK
make_docker_shim
touch "$SHIM_DIR/docker-up"
load_libs common

# A call that must be refused: exit code 1, the reason, and Docker not asked.
t_refused() {
    local what="$1" part="$2" before
    shift 2
    before="$(docker_calls)"
    try dk "$@"
    t_eq "$what: exit code" "$T_RC" "$EXIT_ERROR"
    t_has "$what: says why" "$T_OUT" "$part"
    t_eq "$what: Docker was not called" "$(docker_calls)" "$before"
}

# A call that must reach Docker exactly as given.
t_allowed() {
    local what="$1" before
    shift
    before="$(docker_calls)"
    try dk "$@"
    t_eq "$what: exit code" "$T_RC" 0
    if last_call_is "$@"; then t_pass "$what: passed on unchanged"; else t_count; t_fail "$what: passed on unchanged" "$(tail -n 1 "$SHIM_LOG")"; fi
    t_eq "$what: one Docker call" "$(($(docker_calls) - before))" 1
}

t_group "dk: pruning and system-wide commands are refused"
for args in "system prune" "system prune -a --volumes" "system info" "prune" "container prune" "container prune -f" \
    "image prune" "image prune -a" "volume prune" "network prune" "builder prune" "rm -f other-web" "stop other-web" "rmi x" \
    "inspect other-web" "exec other-web true" "kill other-web" "restart other-web" "logs other-web" "info --format x prune"; do
    # shellcheck disable=SC2086
    t_refused "'docker $args'" refused $args
done

t_group "dk: anything of another project is refused"
for args in "container rm -f other-web" "container stop other-web" "container kill other-web" "container restart other-web" \
    "container inspect other-web" "container inspect --format {{.Id}} other-web" "container exec other-web true" \
    "container exec -u 0 other-web true" "container exec -w /app other-web true" "container exec -e A=1 other-web true" \
    "container exec -T -u 82:82 -w /app other-web true" "container logs other-web" "container logs --tail 30 other-web" \
    "container logs -f other-web" "container attach other-web" "container stats other-web" "container port other-web" \
    "container top other-web" "container wait other-web" "container pause other-web" "container start other-web" \
    "container stop mytel-remote-app other-web" "container stop -t 20 other-web" "container stop -t 20 mytel-remote-app other-web" \
    "image rm other/image:1" "image rm mytel-remote:0.9.0" "image tag mytel-remote:1.0.3 x" "image save mytel-remote:1.0.3" \
    "image tag mytel-remote:1.0.3 other-project-previous:444444444444" \
    "volume rm other-data" "volume rm mytel-remote-data" "volume create x" \
    "network rm mytel-remote_mytel-remote" "network create x" "network disconnect mytel-remote_mytel-remote mytel-remote-app" \
    "container rename mytel-remote-app x" "container update --memory 1g mytel-remote-app" "container cp x mytel-remote-app:/y" \
    "container create --name x mytel-remote:1.0.3"; do
    # shellcheck disable=SC2086
    t_refused "'docker $args'" refused $args
done
# A name that only begins like this project's is not this project's.
t_refused "a name that merely begins with the project name" refused container stop mytel-remote-test-app
t_refused "a name that merely begins with the project name (2)" refused container exec mytel-remote-anything true
# Wherever the word appears, even as a value or in a command run in a container.
t_refused "prune as an option's value" refused container inspect --format prune mytel-remote-app
t_refused "prune in what would run inside the container" refused container exec mytel-remote-app docker system prune
t_refused "system as the value of an option" refused container logs --tail system mytel-remote-app
t_refused "an option value is not taken for a container" refused container stop --format other-web
t_refused "Compose without the project named" refused compose up -d
t_refused "Compose ps without the project named" refused compose ps
t_allowed "which Compose is at hand" compose version --short

t_group "dk: this installation's own containers, images and volumes pass unchanged"
printf 'mytel-remote-app running healthy mytel-remote:1.0.3\nmytel-remote-db running none mytel-remote-db:1\n' > "$SHIM_DIR/inspect"
for ref in mytel-remote_1.0.3 dashsaman_mytel-remote_1.0.3; do printf '1.0.3\n' > "$SHIM_DIR/label-$ref"; done
t_allowed "inspect with a format" container inspect --format '{{.State.Status}}' mytel-remote-app
t_allowed "inspect with the short form of the format" container inspect -f '{{.State.Status}}' mytel-remote-app
# What the stand-in answers has to be what Docker answers for that format.
#   shim_says CONTAINER FORMAT
shim_says() { docker container inspect --format "$2" "$1"; }
t_eq "the stand-in: the format of the status" "$(shim_says mytel-remote-app '{{.State.Status}}')" running
t_eq "the stand-in: the format of the health" "$(shim_says mytel-remote-app '{{.State.Health.Status}}')" healthy
t_eq "the stand-in: the format of the image" "$(shim_says mytel-remote-app '{{.Config.Image}}')" mytel-remote:1.0.3
doctor_format='{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}'
t_eq "the stand-in: the format the doctor asks with (status, then health)" "$(shim_says mytel-remote-app "$doctor_format")" "running healthy"
t_eq "the stand-in: the same for a container without a health check" "$(shim_says mytel-remote-db "$doctor_format")" "running none"
t_allowed "exec with user and working directory" container exec -i -u 82:82 -w /app mytel-remote-app php /opt/mytel-remote/cli/lib/app-tool.php state
t_allowed "exec with an environment option" container exec -i -e A=1 mytel-remote-app true
t_allowed "exec with the value written apart" container exec -i -u 82:82 mytel-remote-app id
t_allowed "logs with a tail" container logs --tail 30 mytel-remote-app
t_allowed "logs, following" container logs -f mytel-remote-app
t_allowed "logs with tail and timestamps" container logs -n 50 -t mytel-remote-app
t_allowed "stop with a timeout" container stop -t 20 mytel-remote-app
t_allowed "stop with the long form" container stop --timeout=20 mytel-remote-app
t_allowed "several of this installation" container stop mytel-remote-app mytel-remote-db mytel-remote-caddy
t_allowed "the database service" container exec -i mytel-remote-db true
t_allowed "port" container port mytel-remote-app 8080/tcp
t_allowed "stats with a format" container stats --no-stream --format '{{.MemUsage}}' mytel-remote-app
t_allowed "image inspect" image inspect --format '{{.Id}}' mytel-remote:1.0.3
t_allowed "image inspect (last argument is the reference)" image inspect -f '{{index .Config.Labels "v"}}' mytel-remote:1.0.3
t_allowed "image ls" image ls
t_allowed "image pull" image pull dashsaman/mytel-remote:1.0.3
t_allowed "image tag under the name a rollback finds (an image without a repository digest)" image tag \
    sha256:4444444444444444444444444444444444444444444444444444444444444444 mytel-remote-previous:444444444444
t_allowed "volume rm of this project's volume" volume rm mytel-remote_mytel-remote-data
t_allowed "volume rm, forced, of this project's volume" volume rm -f mytel-remote_mytel-remote-data
t_allowed "volume ls" volume ls
t_allowed "volume inspect" volume inspect mytel-remote_mytel-remote-db
t_allowed "network ls" network ls
t_allowed "top-level ps" ps
t_allowed "top-level info" info
t_allowed "top-level pull" pull --quiet mytel-remote:1.0.3
t_allowed "top-level run (a helper container)" run --rm --network none --entrypoint tar mytel-remote:1.0.3 -C /opt/mytel-remote -cf - cli

t_group "dk: only images this installation used may be removed"
mkdir -p "$T_WORK/install"
printf "MYTEL_REMOTE_IMAGE=mytel-remote:1.0.4\n" > "$T_WORK/install/.env"
printf "MYTEL_REMOTE_PREVIOUS_IMAGE=mytel-remote:1.0.3\n" > "$T_WORK/install/state.env"
t_allowed "the running image" image rm mytel-remote:1.0.4
t_allowed "the image before the update" image rm mytel-remote:1.0.3
t_allowed "the released image" image rm dashsaman/mytel-remote:1.0.3
t_refused "a version never used here" refused image rm mytel-remote:1.0.5
try project_image_refs
t_eq "the image references, without doubles" "$(printf '%s' "$T_OUT" | sort | tr '\n' ' ')" "dashsaman/mytel-remote:1.0.3 mytel-remote:1.0.3 mytel-remote:1.0.4 "
rm -rf "$T_WORK/install"

t_group "dk: a call reaches Docker exactly as it was made"
t_eq "the command is not changed by the checks" "$(tail -n 1 "$SHIM_LOG")" "call: <image> <rm> <dashsaman/mytel-remote:1.0.3>"
printf '1.0.4\n' > "$SHIM_DIR/label-mytel-remote_1.0.4"
try dk container exec -i -u 82:82 -w /app mytel-remote-app php /opt/mytel-remote/cli/lib/app-tool.php state
t_eq "a long call: exit code" "$T_RC" 0
t_eq "and word for word" "$(tail -n 1 "$SHIM_LOG")" "call: <container> <exec> <-i> <-u> <82:82> <-w> </app> <mytel-remote-app> <php> </opt/mytel-remote/cli/lib/app-tool.php> <state>"
# What the tool sends must be what Docker accepts: "container exec" refuses -T
# (the stand-in refuses it the same way, with Docker's exit code 125).
t_rc "the stand-in refuses -T, as Docker does" 125 try dk container exec -T -u 82:82 mytel-remote-app php x state
t_has "with Docker's message" "$T_OUT" "unknown shorthand flag: 'T' in -T"

t_group "ctr: only services of this project"
try ctr app
t_eq "app" "$T_OUT" mytel-remote-app
try ctr db
t_eq "db" "$T_OUT" mytel-remote-db
try ctr caddy
t_eq "caddy" "$T_OUT" mytel-remote-caddy
t_rc "an unknown service is refused" "$EXIT_ERROR" try ctr other
t_has "and named" "$T_OUT" "not a service of this project"

t_group "dc: every Compose call names the project, the directory and the files"
mkdir -p "$T_WORK/install"
printf 'compose.yml\ncompose.mariadb.yml\n' > "$T_WORK/install/compose.files"
: > "$T_WORK/install/compose.yml"
: > "$T_WORK/install/compose.mariadb.yml"
printf 'A=1\n' > "$T_WORK/install/.env"
docker_log_reset
t_rc "compose up" 0 try dc up -d
if last_call_is compose --project-name mytel-remote --project-directory "$T_WORK/install" -f "$T_WORK/install/compose.yml" -f "$T_WORK/install/compose.mariadb.yml" up -d; then
    t_pass "project name, directory and files are always given"
else
    t_count
    t_fail "project name, directory and files are always given" "$(tail -n 1 "$SHIM_LOG")"
fi
t_eq "one Docker call" "$(docker_calls)" 1
: > "$SHIM_DIR/compose-fails"
t_rc "a failing Compose call fails" 1 try dc up -d
rm "$SHIM_DIR/compose-fails"
: > "$T_WORK/install/compose.custom.yml"
t_rc "config" 0 try dc config --services
if last_call_is compose --project-name mytel-remote --project-directory "$T_WORK/install" -f "$T_WORK/install/compose.yml" -f "$T_WORK/install/compose.mariadb.yml" -f "$T_WORK/install/compose.custom.yml" config --services; then
    t_pass "the operator's own additions are applied last"
else
    t_count
    t_fail "the operator's own additions are applied last" "$(tail -n 1 "$SHIM_LOG")"
fi
printf 'compose.yml\ncompose.missing.yml\n' > "$T_WORK/install/compose.files"
docker_log_reset
t_rc "a listed file that is missing" "$EXIT_CONFIG" try dc up -d
t_has "is named" "$T_OUT" "compose.missing.yml is listed in compose.files but is missing"
t_eq "and Docker is not asked" "$(docker_calls)" 0
printf '' > "$T_WORK/install/compose.files"
t_rc "an empty list" "$EXIT_CONFIG" try dc up -d
rm -rf "$T_WORK/install"
t_rc "without an installation" "$EXIT_CONFIG" try dc up -d
t_has "says so" "$T_OUT" "not installed"

t_group "settings in .env: read, never replaced, stored the way Compose reads them"
mkdir -p "$T_WORK/install"
printf '%s\n' '# a comment' 'MYTEL_REMOTE_IMAGE=first' 'KEPT=kept' > "$T_WORK/install/.env"
try env_set MYTEL_REMOTE_VERSION 1.0.3
t_eq "exit code" "$T_RC" 0
t_eq "the other lines stay, in their place" "$(grep -c . "$T_WORK/install/.env")" 4
t_eq "a plain value is written as it is" "$(env_get MYTEL_REMOTE_VERSION)" 1.0.3
try env_set MYTEL_REMOTE_VERSION 2.0.0
t_eq "a key is replaced, not doubled" "$(grep -c '^MYTEL_REMOTE_VERSION=' "$T_WORK/install/.env")" 1
t_eq "and the comment survives" "$(grep -c '^# a comment' "$T_WORK/install/.env")" 1
try env_set MYTEL_REMOTE_DOMAIN remote.EXAMPLE.com
t_eq "nothing is changed in a value" "$(env_get MYTEL_REMOTE_DOMAIN)" remote.EXAMPLE.com
t_eq "file mode" "$(stat -c %a "$T_WORK/install/.env")" 600
t_lacks "no CR in the file" "$(cat "$T_WORK/install/.env")" $'\r'

n=0
# Among the values is one that looks like a variable reference: it must be
# stored as these characters, never expanded here.
# shellcheck disable=SC2016
for value in 'a b' 'x#y' '$HOME${X}' 'a"b' 'a\b' 'a`b' 'a!b' 'a*b' 'a(b)' ' leading' 'trailing ' 'a=b' '%{y}' 'a;b' 'a|b' 'a&b' 'a<b>' 'a?b' ''; do
    n=$((n + 1))
    try env_set "TEST_VALUE_$n" "$value"
    t_eq "value '$value': exit code" "$T_RC" 0
    t_eq "value '$value' comes back unchanged" "$(env_get "TEST_VALUE_$n")" "$value"
done
for value in "it's" 'ünïcode' $'line1\nline2' $'tab\tx'; do
    try env_set TEST_REFUSED "$value"
    t_eq "value '$value' is refused (exit code)" "$T_RC" "$EXIT_CONFIG"
    t_has "value '$value': with the reason" "$T_OUT" "cannot be stored in .env"
done
try env_set TEST_BAD-KEY x
t_rc "a key that is no setting name" "$EXIT_USAGE" try env_set 'BAD-KEY' x
try env_get 'NO SUCH'
t_rc "reading needs a setting name too" "$EXIT_USAGE" try env_get 'NO SUCH'

t_group "config: every secret masked, nothing else"
# The passwords are made when the test runs: none stands written in this file.
admin_password="$(new_password)"
db_password="$(new_password)"
root_password="$(new_password)"
# A public key is not a secret: it has to be shown.
public_key="$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
printf '%s\n' '# comment' 'MYTEL_REMOTE_ADMIN_USERNAME=admin' "MYTEL_REMOTE_ADMIN_PASSWORD=$admin_password" \
    "DB_PASSWORD=$db_password" "MYTEL_REMOTE_DB_ROOT_PASSWORD=$root_password" 'SOMETHING_SECRET=abc' 'API_TOKEN=abc' 'MY_API_KEY=abc' \
    "MYTEL_REMOTE_SERVER_PUBLIC_KEY=$public_key" \
    'MYTEL_REMOTE_DOMAIN=remote.example.com' 'MYTEL_REMOTE_ADMIN_PASSWORD_EMPTY=' > "$T_WORK/install/.env"
try config_show
t_eq "exit code" "$T_RC" 0
for secret in "$admin_password" "$db_password" "$root_password"; do
    t_lacks "a generated password is not shown" "$T_OUT" "$secret"
done
t_has "a public key is shown: it is not a secret" "$T_OUT" "MYTEL_REMOTE_SERVER_PUBLIC_KEY=$public_key"
t_matches "passwords are marked as set" "$T_OUT" '^MYTEL_REMOTE_ADMIN_PASSWORD=\*+ \(set\)$'
t_matches "secrets are marked as set" "$T_OUT" '^SOMETHING_SECRET=\*+ \(set\)$'
t_matches "tokens are marked as set" "$T_OUT" '^API_TOKEN=\*+ \(set\)$'
t_matches "keys are marked as set" "$T_OUT" '^MY_API_KEY=\*+ \(set\)$'
t_has "an empty secret stays empty" "$T_OUT" 'MYTEL_REMOTE_ADMIN_PASSWORD_EMPTY='
t_has "other settings are shown" "$T_OUT" 'MYTEL_REMOTE_DOMAIN=remote.example.com'
t_has "the comment stays" "$T_OUT" '# comment'
rm -rf "$T_WORK/install"

t_group "passwords"
weak() { t_eq "'$1' is refused" "$(password_problem "$1")" "$2"; }
weak 'Short1a' 'it is shorter than 12 characters'
weak 'aaaaaaaaaaaa1' 'it needs upper-case and lower-case letters'
weak 'AAAAAAAAAAA1' 'it needs upper-case and lower-case letters'
weak 'aaaaaaaaAAAA' 'it needs a number'
weak 'aaaaaaaaAAA1 ' 'it may only contain printable characters without accents, and no whitespace or quotes'
weak 'aaaaaaaaAAA1"x' 'it may only contain printable characters without accents, and no whitespace or quotes'
weak "aaaaaaaaAAA1'x" "it may only contain printable characters without accents, and no whitespace or quotes"
weak 'aaaaaaaaAAA1`x' 'it may only contain printable characters without accents, and no whitespace or quotes'
weak 'aaaaaaaaAAAä1' 'it may only contain printable characters without accents, and no whitespace or quotes'
weak $'aaaaaaaaAAA1\tx' 'it may only contain printable characters without accents, and no whitespace or quotes'
weak '' 'it is shorter than 12 characters'
t_eq 'a good password is accepted' "$(password_problem 'Fitting-Passw0rd')" ''
for i in 1 2 3 4 5; do
    pw="$(new_password)"
    t_eq "generated password $i satisfies the policy" "$(password_problem "$pw")" ''
    t_eq "generated password $i has the asked length" "${#pw}" 20
done
t_eq "another length" "$(new_password 32 | wc -c | tr -d ' ')" 32
a="$(new_password 20)"
b="$(new_password 20)"
t_count
if [ "$a" != "$b" ]; then t_pass "two generated passwords differ"; else t_fail "two generated passwords differ"; fi

t_group "a secret is shown once, on a terminal, and otherwise not at all"
export SECRET_FOR_TEST='OneTimeSecret9xQ'
out="$(bash -c '. "$1"; reveal "$SECRET_FOR_TEST" && echo SHOWN || echo NOT_SHOWN' _ "$TESTS_DIR/../lib/common.sh" 2>/dev/null </dev/null)"
t_eq "no terminal: not shown, and the caller is told" "$out" "NOT_SHOWN"
out="$(bash -c '. "$1"; reveal "$SECRET_FOR_TEST" && echo SHOWN || echo NOT_SHOWN' _ "$TESTS_DIR/../lib/common.sh" 2>/dev/null </dev/null | grep -c OneTimeSecret9xQ)"
t_eq "nothing of it is on standard output or error" "$out" 0
if command -v script >/dev/null 2>&1; then
    out="$(script -qec "bash -c '. \"\$1\"; reveal \"\$SECRET_FOR_TEST\"' _ '$TESTS_DIR/../lib/common.sh'" /dev/null </dev/null | tr -d '\r')"
    t_has "with a terminal: shown there" "$out" "OneTimeSecret9xQ"
fi
unset SECRET_FOR_TEST

t_group "confirm: --yes answers yes; without a terminal the default is used"
# ASSUME_YES is what --yes sets in mytel-remote; confirm, in the library, reads it.
# shellcheck disable=SC2034
ASSUME_YES=1
t_rc "--yes answers yes to a question whose default is no" 0 try confirm "Remove it?" no
t_rc "--yes answers yes to a question whose default is yes" 0 try confirm "Update now?" yes
# shellcheck disable=SC2034
ASSUME_YES=0
t_rc "without a terminal: the default (no)" 1 try confirm "Remove it?" no
t_rc "without a terminal: the default (yes)" 0 try confirm "Update now?" yes
t_eq "and nothing is asked" "$T_OUT" ''

t_group "state file"
mkdir -p "$T_WORK/install"
try state_set MYTEL_REMOTE_PREVIOUS_IMAGE mytel-remote:1.0.3
t_eq "exit code" "$T_RC" 0
t_eq "read back" "$(state_get MYTEL_REMOTE_PREVIOUS_IMAGE)" mytel-remote:1.0.3
t_eq "file mode" "$(stat -c %a "$T_WORK/install/state.env")" 600
try state_set MYTEL_REMOTE_PREVIOUS_IMAGE mytel-remote:1.0.4
t_eq "replaced" "$(state_get MYTEL_REMOTE_PREVIOUS_IMAGE)" mytel-remote:1.0.4
t_eq "not doubled" "$(grep -c MYTEL_REMOTE_PREVIOUS_IMAGE "$T_WORK/install/state.env")" 1
t_rc "a value with a space is refused" "$EXIT_ERROR" try state_set A 'x y'
t_eq "a missing key reads as empty" "$(state_set A '' ; state_get A)" ''
rm -rf "$T_WORK/install"
t_eq "without a state file: empty" "$(state_get NOTHING)" ''
try is_installed
t_eq "not installed without the files" "$T_RC" 1
t_rc "require_installed" "$EXIT_CONFIG" try require_installed
mkdir -p "$T_WORK/install"
: > "$T_WORK/install/compose.files"
printf 'A=1\n' > "$T_WORK/install/.env"
t_rc "an empty compose.files is not an installation either" "$EXIT_CONFIG" try require_installed
printf 'compose.yml\n' > "$T_WORK/install/compose.files"
t_rc "installed" 0 try require_installed
rm -rf "$T_WORK/install"

t_group "published ports are read from what Docker lists"
printf '%s\n' 'mytel-remote-app|0.0.0.0:8080->8080/tcp, 0.0.0.0:21115-21119->21115-21119/tcp, 0.0.0.0:21116->21116/udp, [::]:21116->21116/udp' \
    'other-web|0.0.0.0:80->80/tcp, [::]:80->80/tcp, 127.0.0.1:8443->8443/tcp' > "$SHIM_DIR/ps"
try docker_published_ports
t_eq "every published port, one line each" "$(printf '%s\n' "$T_OUT" | wc -l | tr -d ' ')" 11
t_has "with its container" "$T_OUT" "mytel-remote-app 21117"
t_has "the other container" "$T_OUT" "other-web 80"
t_lacks "the port of the container side is not a published one" "$T_OUT" "other-web 8444"
t_eq "TCP ports say so" "$(printf '%s\n' "$T_OUT" | grep -c ' tcp$')" 9
t_eq "UDP ports say so (both address families)" "$(printf '%s\n' "$T_OUT" | grep -c 'mytel-remote-app 21116 udp$')" 2
printf 'mytel-remote-app\nmytel-remote-db\n' > "$SHIM_DIR/ps-a"
try project_containers
t_eq "the containers of the project" "$(printf '%s' "$T_OUT" | tr '\n' ' ')" "mytel-remote-app mytel-remote-db"

t_done
