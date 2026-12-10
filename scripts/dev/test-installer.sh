#!/usr/bin/env bash
# Runs the tests of the installer inside containers. Meant for Linux, or for
# Windows through WSL (bash /mnt/.../scripts/dev/test-installer.sh); no step
# installs anything on the machine it is started from.
#
#   scripts/dev/test-installer.sh
#       The unit tests, on Debian 12 and on Ubuntu 24.04: the Docker gate of
#       the mytel-remote tool, the checks of the host, and the installer up to
#       a whole installation. No engine is needed and nothing is published:
#       Docker is a stand-in that records every call
#       (installer/tests/docker-shim.sh) and the containers have no network.
#   scripts/dev/test-installer.sh --distro debian:13
#       The same on another Debian or Ubuntu (--distro may be repeated).
#   scripts/dev/test-installer.sh --e2e mytel-remote:1.0.0
#       A real installation. A container is the "host" (Debian 12, with the Docker
#       command line of this machine); the engine is the one DOCKER_HOST names,
#       else the local one, whose socket is mounted into that container.
#       installer/tests/e2e.sh installs, backs up, restores, updates, rolls back,
#       resets the password and uninstalls, and checks after each step that
#       nothing of another project was touched.
#   scripts/dev/test-installer.sh --e2e mytel-remote:1.0.0 --also-unit
#       Both.   Other options: --scratch DIR, --rebuild, -h
#
# The end-to-end test publishes the ports of the product on the engine's host
# (80, 443, 8080 and 21115-21119), so nothing else may use them there. It puts
# the installation directory, the data, the backups and its temporary files
# under --scratch DIR (default /var/tmp/mytel-remote-test) instead of the
# product's default paths, and mounts that directory at the same path into
# the "host" container: the engine resolves the path of every bind mount on
# its own host. For another engine than the local one that host must have the
# directory at the same path, the Docker command line at the paths this
# machine has it, and E2E_CONSOLE_HOST and E2E_DOCKER_HOST must say where the
# container reaches the engine's host and the engine.
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
TESTS="$ROOT/installer/tests"
UNIT_TESTS=(10-common 20-preflight 30-install)
DISTROS=()
scratch=/var/tmp/mytel-remote-test
mode=unit
image=''
rebuild=0
rc=0

say() { printf '%s\n' "$*"; }
die() { printf 'ERROR: %s\n' "$*" >&2; exit 2; }
usage() { awk 'NR > 1 && /^#/ { sub(/^# ?/, ""); print; next } NR > 1 { exit }' "${BASH_SOURCE[0]}"; }

while [ $# -gt 0 ]; do
    case "$1" in
        --e2e) [ $# -ge 2 ] || die "--e2e needs an image reference"; image="$2"; mode=e2e; shift ;;
        --also-unit) [ -n "$image" ] || die "--also-unit comes with --e2e IMAGE"; mode=both ;;
        --distro) [ $# -ge 2 ] || die "--distro needs an image"; DISTROS+=("$2"); shift ;;
        --scratch) [ $# -ge 2 ] || die "--scratch needs a directory"; scratch="$2"; shift ;;
        --rebuild) rebuild=1 ;;
        -h | --help) usage; exit 0 ;;
        *) die "unknown option '$1'" ;;
    esac
    shift
done
if [ "${#DISTROS[@]}" -eq 0 ]; then
    if [ "$mode" = unit ]; then DISTROS=(debian:12 ubuntu:24.04); else DISTROS=(debian:12); fi
fi

docker info >/dev/null 2>&1 || die "Docker does not answer. Start it (or set DOCKER_HOST) and run this again."
[ -f "$TESTS/lib.sh" ] || die "the installer tests are not at $TESTS"
if [ "$mode" != unit ]; then
    docker image inspect "$image" >/dev/null 2>&1 || die "the image $image is not on the engine (load it there first)."
fi

# The image of the "host", one per distribution. It is built from a temporary
# copy of installer/tests/Dockerfile.sandbox next to the certificate bundle of
# this machine, so that the package mirrors can be used over HTTPS.
sandbox_tag() { printf 'mytel-remote-installer-test:%s' "$(printf '%s' "$1" | tr '/:' '__')"; }
build_sandbox() {
    local tag context bundle='' b
    tag="$(sandbox_tag "$1")"
    if [ "$rebuild" = 1 ] || ! docker image inspect "$tag" >/dev/null 2>&1; then
        for b in /etc/ssl/certs/ca-certificates.crt /etc/ssl/certs/ca-bundle.crt /etc/pki/tls/certs/ca-bundle.crt /etc/ssl/cert.pem; do
            if [ -s "$b" ]; then bundle="$b"; break; fi
        done
        context="$(mktemp -d "${TMPDIR:-/tmp}/mytel-remote-installer-test.XXXXXX")"
        cp "$TESTS/Dockerfile.sandbox" "$context/Dockerfile"
        if [ -n "$bundle" ]; then cp "$bundle" "$context/ca-certificates.crt"; else : > "$context/ca-certificates.crt"; fi
        say "Building the test machine for $1 ..."
        docker build -q --build-arg BASE="$1" -t "$tag" "$context" >/dev/null
        local r=$?
        rm -rf "$context"
        [ "$r" = 0 ] || die "could not build the test machine for $1 (the base image or the package mirror was not reachable?)."
    fi
}

run_unit() {
    local distro="$1" r
    say
    say "=== Unit tests on $distro ==="
    docker run --rm --name "mytel-remote-installer-unit-$$" --network none \
        -v "$ROOT:/src:ro" -e TESTS_DIR=/src/installer/tests -e UNIT_TESTS="${UNIT_TESTS[*]}" \
        "$(sandbox_tag "$distro")" timeout 600 bash -c '
            rc=0
            for t in $UNIT_TESTS; do
                # One suite that ends by the timeout counts as failed.
                timeout 240 bash "$TESTS_DIR/$t.sh" || rc=1
            done
            exit $rc'
    r=$?
    if [ "$r" = 0 ]; then say "Unit tests on $distro: passed"; else say "Unit tests on $distro: FAILED"; fi
    return $r
}

# The Docker command line of this machine, for the "host" container: where the
# binary is, and where its Compose plugin is. Overrides: DOCKER_CLI, COMPOSE_BIN.
host_docker_cli() {
    local plugin
    DOCKER_CLI="${DOCKER_CLI:-$(command -v docker || true)}"
    [ -n "$DOCKER_CLI" ] && [ -x "$DOCKER_CLI" ] || die "no docker command line was found here; give it with DOCKER_CLI=/path/to/docker."
    plugin="${COMPOSE_BIN:-}"
    if [ -z "$plugin" ]; then
        plugin="$(docker info --format '{{range .ClientInfo.Plugins}}{{if eq .Name "compose"}}{{.Path}}{{"\n"}}{{end}}{{end}}' 2>/dev/null | head -n 1)"
        plugin="${plugin%$'\r'}"
        [ -n "$plugin" ] && [ -x "$plugin" ] || plugin=""
    fi
    if [ -z "$plugin" ]; then
        for plugin in "${DOCKER_CONFIG:-$HOME/.docker}/cli-plugins/docker-compose" /usr/libexec/docker/cli-plugins/docker-compose \
            /usr/lib/docker/cli-plugins/docker-compose /usr/local/lib/docker/cli-plugins/docker-compose; do
            [ -x "$plugin" ] && break
            plugin=""
        done
    fi
    [ -n "$plugin" ] || die "the Compose plugin of this machine was not found; give it with COMPOSE_BIN=/path/to/docker-compose."
    COMPOSE_BIN="$(readlink -f "$plugin")"
    DOCKER_CLI="$(readlink -f "$DOCKER_CLI")"
    DOCKER_CLI_DIR="$(dirname "$DOCKER_CLI")"
    COMPOSE_BIN_DIR="$(dirname "$COMPOSE_BIN")"
}

# Where the engine of this machine is reached: DOCKER_HOST, else the endpoint
# of the current context (the default: the socket /var/run/docker.sock).
engine_endpoint() {
    if [ -n "${DOCKER_HOST:-}" ]; then
        printf '%s\n' "$DOCKER_HOST"
    else
        docker context inspect --format '{{.Endpoints.docker.Host}}' 2>/dev/null || printf '%s\n' 'unix:///var/run/docker.sock'
    fi
}

run_e2e() {
    local distro="$1" d r endpoint socket gateway
    host_docker_cli
    mkdir -p "$scratch" && chmod 711 "$scratch"
    for d in opt mytel-remote-data backups tmp; do mkdir -p "$scratch/$d"; done
    endpoint="$(engine_endpoint)"
    say
    say "=== End to end on $distro: image $image, engine $endpoint ==="
    # The Docker command line of this machine is mounted at its own paths,
    # which the engine must know too. --scratch is mounted at the same path
    # on both sides and holds the installation directory, the data, the
    # backups and the temporary files of the test: the engine resolves every
    # path of a bind mount on its own host.
    local -a run=(-v "$ROOT:/src:ro" -v "$scratch:$scratch"
        -v "$DOCKER_CLI:$DOCKER_CLI:ro" -v "$COMPOSE_BIN:$COMPOSE_BIN:ro"
        -e PATH="$DOCKER_CLI_DIR:$COMPOSE_BIN_DIR:/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"
        -e TESTS_DIR=/src/installer/tests -e E2E_IMAGE="$image" -e E2E_SHARED="$scratch")
    case "$endpoint" in
        unix://*)
            # The engine of this machine: its socket is mounted into the
            # "host" container. The ports it publishes answer for that
            # container at the gateway of Docker's default bridge, which is
            # another machine to them: a port the engine binds to the
            # loopback interface of the host alone does not answer there.
            socket="${endpoint#unix://}"
            [ -S "$socket" ] || die "the socket of the engine ($socket) does not exist."
            gateway="$(docker network inspect bridge --format '{{(index .IPAM.Config 0).Gateway}}' 2>/dev/null || true)"
            [ -n "$gateway" ] || die "the gateway of Docker's default bridge network could not be read."
            run+=(-v "$socket:$socket" -e DOCKER_HOST="$endpoint" -e E2E_CONSOLE_HOST="${E2E_CONSOLE_HOST:-$gateway}")
            ;;
        *)
            # Another engine: E2E_CONSOLE_HOST says where its ports are reached
            # from the container, E2E_DOCKER_HOST where the container reaches
            # the engine (DOCKER_HOST itself when not given). A loopback
            # address of this machine is no use to the container: it is the
            # container's own.
            if [ -z "${E2E_DOCKER_HOST:-}" ]; then
                case "$endpoint" in
                    tcp://127.* | tcp://localhost:* | tcp://\[::1\]:*)
                        die "DOCKER_HOST names the loopback address of this machine ($endpoint), which the container that is the host cannot reach. Leave DOCKER_HOST out to use the engine's socket, or set E2E_DOCKER_HOST to the address the container reaches." ;;
                esac
            fi
            run+=(-e DOCKER_HOST="${E2E_DOCKER_HOST:-$endpoint}" -e E2E_CONSOLE_HOST="${E2E_CONSOLE_HOST:-127.0.0.1}"
                -e DOCKER_TLS_VERIFY -e DOCKER_CERT_PATH -e DOCKER_CONFIG)
            ;;
    esac
    docker run --rm --name "mytel-remote-installer-e2e-$$" "${run[@]}" "$(sandbox_tag "$distro")" bash /src/installer/tests/e2e.sh
    r=$?
    if [ "$r" = 0 ]; then say "End to end on $distro: passed"; else say "End to end on $distro: FAILED"; fi
    return $r
}

for distro in "${DISTROS[@]}"; do
    build_sandbox "$distro" || exit 2
done
# The unit tests take every --distro given; the end-to-end test the first.
if [ "$mode" = unit ] || [ "$mode" = both ]; then
    for distro in "${DISTROS[@]}"; do run_unit "$distro" || rc=1; done
fi
if [ "$mode" = e2e ] || [ "$mode" = both ]; then
    run_e2e "${DISTROS[0]}" || rc=1
fi
say
if [ "$rc" = 0 ]; then say "The installer tests passed."; else say "Installer tests FAILED (exit code $rc)."; fi
exit $rc
