# shellcheck shell=bash
# Checks of the host, shared by the installer and by `mytel-remote doctor`.
# Every check that can block an installation exits with its own exit code and
# a message that says what to do. (Installing Docker when it is missing is in
# the installer itself: it has to work before these libraries are available.)

pf_require_root() {
    [ "$(id -u)" -eq 0 ] || die "$EXIT_NOT_ROOT" "run this as root (sudo)."
}

# Prints amd64 or arm64.
pf_architecture() {
    case "$(uname -m)" in
        x86_64 | amd64) say amd64 ;;
        aarch64 | arm64) say arm64 ;;
        *) die "$EXIT_UNSUPPORTED" "this machine has a $(uname -m) processor; the image exists for x86-64 (amd64) and arm64." ;;
    esac
}

# Prints "<distribution> <version>". Written and tested for Ubuntu 22.04, 24.04
# and 26.04 and Debian 12 and 13; other versions of the same two are allowed with
# a warning, anything else is refused. (MYTEL_REMOTE_CLI_OS_RELEASE lets a
# test present another system.)
pf_distribution() (
    [ -r "${MYTEL_REMOTE_CLI_OS_RELEASE:-/etc/os-release}" ] || die "$EXIT_UNSUPPORTED" "this system has no /etc/os-release; it is not Ubuntu or Debian."
    # The system's own file that names its distribution, not one of this repository.
    # shellcheck source=/dev/null
    . "${MYTEL_REMOTE_CLI_OS_RELEASE:-/etc/os-release}"
    case "${ID:-}" in
        ubuntu)
            case "${VERSION_ID:-}" in
                22.04 | 24.04 | 26.04) ;;
                *) warn "Ubuntu ${VERSION_ID:-?} was not tested; only 22.04, 24.04 and 26.04 were." ;;
            esac
            ;;
        debian)
            case "${VERSION_ID:-}" in
                12 | 13) ;;
                *) warn "Debian ${VERSION_ID:-?} was not tested; only 12 and 13 were." ;;
            esac
            ;;
        *)
            die "$EXIT_UNSUPPORTED" "this installer is written for Ubuntu 22.04, 24.04 and 26.04 and Debian 12 and 13; ${PRETTY_NAME:-${ID:-this system}} is none of them. Install Docker yourself and use the Compose deployment (docs/DEPLOYMENT.md)."
            ;;
    esac
    say "${ID} ${VERSION_ID:-}"
)

pf_free_disk_mb() { { df -Pk "$1" 2>/dev/null || true; } | awk 'NR == 2 { print int($4 / 1024) }'; }

pf_check_disk() {
    local dir mb
    for dir in "$@"; do
        # A path that does not exist yet is judged by the nearest directory
        # above it, which is where its space comes from.
        while [ ! -e "$dir" ]; do dir="$(dirname "$dir")"; done
        mb="$(pf_free_disk_mb "$dir")"
        [ -n "$mb" ] || continue
        [ "$mb" -ge "$MIN_FREE_DISK_MB" ] || die "$EXIT_DISK" "only ${mb} MB are free on $dir; at least ${MIN_FREE_DISK_MB} MB (10 GB) are needed for the image, the data and an update. Free space, or put the data on another disk with --data-dir."
    done
}

pf_memory_mb() { awk '/^MemTotal:/ { print int($2 / 1024) }' /proc/meminfo 2>/dev/null; }

pf_check_memory() {
    local mb
    mb="$(pf_memory_mb)"
    [ "${mb:-0}" -ge "$MIN_MEMORY_MB" ] || die "$EXIT_MEMORY" "this machine has ${mb:-?} MB of memory; at least ${MIN_MEMORY_MB} MB are needed."
}

# Prints one "protocol port" line per socket that listens or is bound in this
# network namespace, read from the kernel's own tables.
listening_ports() {
    local file proto entry
    for file in "$MYTEL_REMOTE_CLI_PROC_NET"/tcp "$MYTEL_REMOTE_CLI_PROC_NET"/tcp6 "$MYTEL_REMOTE_CLI_PROC_NET"/udp "$MYTEL_REMOTE_CLI_PROC_NET"/udp6; do
        [ -r "$file" ] || continue
        case "$file" in
            *tcp*) proto=tcp ;;
            *) proto=udp ;;
        esac
        if [ "$proto" = tcp ]; then
            # tcp: state 0A is LISTEN.
            while read -r entry; do printf '%s %d\n' tcp "$((16#${entry##*:}))"; done < <(awk '$4 == "0A" { print $2 }' "$file")
        else
            # udp: every bound socket counts, whatever its state.
            while read -r entry; do printf '%s %d\n' udp "$((16#${entry##*:}))"; done < <(awk 'NR > 1 { print $2 }' "$file")
        fi
    done | sort -u
}

# usage: pf_check_ports TLS HTTP_PORT EXTERNAL(0|1)
# The ports this installation is about to publish must be free. Ports that
# the containers of this installation publish now do not count: they are
# being replaced. A port is in use when something listens on it here, or when
# a container of another project publishes it: Docker holds that port on the
# host of the engine, also where its listener cannot be seen from here.
pf_check_ports() {
    local tls="$1" http_port="$2" external="$3"
    local tcp="$NATIVE_PORTS_TCP" p listeners published foreign ours owner conflicts=''
    [ "$external" = 1 ] && tcp=""
    if [ "$tls" = builtin ]; then tcp="$TLS_PORTS $tcp"; else tcp="$http_port $tcp"; fi
    listeners="$(listening_ports)"
    published="$(docker_published_ports)"
    # This installation's containers are exactly its three, by name; a name
    # that merely begins the same way belongs to someone else.
    # "<port> <protocol> <container>" of the containers that are not its own.
    foreign="$(awk -v a="$(ctr app)" -v d="$(ctr db)" -v c="$(ctr caddy)" '$1 != a && $1 != d && $1 != c { print $2, $3, $1 }' <<<"$published")"
    ours="$(awk -v a="$(ctr app)" -v d="$(ctr db)" -v c="$(ctr caddy)" '$1 == a || $1 == d || $1 == c { print $2 }' <<<"$published" | tr '\n' ' ')"
    for p in $tcp; do
        case " $ours " in *" $p "*) continue ;; esac
        owner="$(awk -v p="$p" '$1 == p && $2 == "tcp" { print $3; exit }' <<<"$foreign")"
        if [ -n "$owner" ]; then
            conflicts="$conflicts $p (container '$owner')"
        elif grep -qx "tcp $p" <<<"$listeners"; then
            conflicts="$conflicts $p"
        fi
    done
    for p in $NATIVE_PORTS_UDP; do
        [ "$external" = 1 ] && continue
        case " $ours " in *" $p "*) continue ;; esac
        owner="$(awk -v p="$p" '$1 == p && $2 == "udp" { print $3; exit }' <<<"$foreign")"
        if [ -n "$owner" ]; then
            conflicts="$conflicts $p/udp (container '$owner')"
        elif grep -qx "udp $p" <<<"$listeners"; then
            conflicts="$conflicts $p/udp"
        fi
    done
    [ -z "$conflicts" ] || die "$EXIT_PORT" "these ports are already in use:$conflicts. For the web console choose another port with --http-port. The ports 21115-21119 (TCP) and 21116 (UDP) are fixed by the protocol and must be free: stop what uses them, or run the servers of this product on another host."
}

systemd_running() { [ -d /run/systemd/system ]; }
