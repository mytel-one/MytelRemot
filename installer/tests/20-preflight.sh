#!/usr/bin/env bash
# Checks of the host before anything is installed: ports, disk, memory, the
# system. The kernel's socket tables are built here as they look in /proc/net,
# so every case can be had without binding a port.
set -u
. "${TESTS_DIR:?}/lib.sh"
T_WORK="$(mktemp -d)"
export T_WORK
make_docker_shim
touch "$SHIM_DIR/docker-up"
load_libs common preflight

# An empty set of the kernel's socket tables.
procnet() {
    local f
    mkdir -p "$1"
    for f in tcp tcp6 udp udp6; do printf '  sl  local_address rem_address   st tx_queue rx_queue tr tm->when retrnsmt   uid  timeout inode\n' > "$1/$f"; done
}
# A TCP socket: listen_tcp DIR PORT [ADDRESS] [STATE]  (ADDRESS as in /proc/net)
listen_tcp() {
    printf '   0: %s:%04X 00000000:0000 %s 00000000:00000000 00:00000000 00000000     0        0 10000 1 0000000000000000 100 0 0 10 0\n' \
        "${3:-00000000}" "$2" "${4:-0A}" >> "$1/tcp"
}
listen_tcp6() {
    printf '   0: %s:%04X 00000000000000000000000000000000:0000 %s 00000000:00000000 00:00000000 00000000     0        0 10001 1 0000000000000000 100 0 0 10 0\n' \
        "${3:-00000000000000000000000000000000}" "$2" "${4:-0A}" >> "$1/tcp6"
}
bind_udp() {
    printf '   0: %s:%04X 00000000:0000 00 00000000:00000000 00:00000000 00000000     0        0 10002 2 0000000000000000\n' \
        "${3:-00000000}" "$2" >> "$1/udp"
}
# From now on the tables of this scenario are read, and Docker lists this.
use_net() { export MYTEL_REMOTE_CLI_PROC_NET="$1"; }
use_ps() { printf '%s\n' "$1" > "$SHIM_DIR/ps"; }
# t_ports "what" CODE TLS HTTP_PORT EXTERNAL
t_ports() { t_rc "$1" "$2" try pf_check_ports "$3" "$4" "$5"; }

t_group "what listens is read from the kernel's tables, ports as decimal"
procnet "$T_WORK/net"
listen_tcp "$T_WORK/net" 80
listen_tcp "$T_WORK/net" 8080 0100007F
listen_tcp "$T_WORK/net" 443 00000000 06
listen_tcp6 "$T_WORK/net" 8443
bind_udp "$T_WORK/net" 21116
use_net "$T_WORK/net"
try listening_ports
t_eq "exit code" "$T_RC" 0
t_eq "listening TCP sockets (IPv4 and IPv6) and bound UDP sockets, sorted" "$(printf '%s' "$T_OUT" | tr '\n' ' ')" "tcp 80 tcp 8080 tcp 8443 udp 21116"
t_lacks "a socket in another state does not count" "$T_OUT" "tcp 443"

t_group "a web port that is taken"
procnet "$T_WORK/busy-web"
listen_tcp "$T_WORK/busy-web" 80
listen_tcp "$T_WORK/busy-web" 8080 0100007F
use_net "$T_WORK/busy-web"
use_ps 'other-web|0.0.0.0:80->80/tcp'
t_ports "TLS none, the port of the console is taken: exit code 7" 7 none 8080 0
t_has "the port is named" "$T_OUT" "8080"
t_matches "with what can be done" "$T_OUT" "another port with --http-port"
t_ports "TLS proxy: the same" 7 proxy 8080 0
t_ports "TLS none, another port for the console: free" 0 none 9090 0
t_ports "TLS builtin: port 80 is taken" 7 builtin 8080 0
t_has "80 is named" "$T_OUT" " 80"
t_lacks "the console port is not published with built-in TLS and is not named" "$T_OUT" "8080"
t_ports "external servers change nothing for the web port" 7 none 8080 1

t_group "a port that a container of another project publishes is taken, also where no listener is seen"
procnet "$T_WORK/foreign-only"
use_net "$T_WORK/foreign-only"
use_ps 'other-project-web|0.0.0.0:8080->8080/tcp'
t_ports "the port of the console: exit code 7" 7 none 8080 0
t_has "with the container that has it" "$T_OUT" "8080 (container 'other-project-web')"
t_ports "another port for the console is free" 0 none 9090 0
use_ps 'mytel-remote-app|0.0.0.0:8080->8080/tcp'
t_ports "the port this installation's own container publishes does not count" 0 none 8080 0
use_ps 'mytel-remote-test-app|0.0.0.0:8080->8080/tcp'
t_ports "a container whose name merely begins like this installation's is someone else's: exit code 7" 7 none 8080 0
use_ps 'other-project-relay|0.0.0.0:21116->21116/udp'
t_ports "the UDP port of the protocol, published by a container of another project: exit code 7" 7 none 8080 0
t_has "named with its protocol" "$T_OUT" "21116/udp (container 'other-project-relay')"
use_ps 'other-project-dns|0.0.0.0:8080->53/udp'
t_ports "a UDP port of another project is not the TCP port of the console" 0 none 8080 0
use_ps 'other-project-mdns|0.0.0.0:5353->5353/udp'
t_ports "a UDP port of another project elsewhere is of no concern" 0 none 8080 0

t_group "ports of the protocol are fixed"
procnet "$T_WORK/busy-native"
listen_tcp "$T_WORK/busy-native" 21116
listen_tcp "$T_WORK/busy-native" 21118
bind_udp "$T_WORK/busy-native" 21116
use_net "$T_WORK/busy-native"
use_ps 'other-server|0.0.0.0:21116->21116/tcp'
t_ports "a taken protocol port: exit code 7" 7 none 8080 0
t_has "21116 is named with what owns it" "$T_OUT" "21116 (container 'other-server')"
t_has "21118 is named" "$T_OUT" "21118"
t_has "21116/udp is named" "$T_OUT" "21116/udp"
t_has "says the ports are fixed" "$T_OUT" "fixed by the protocol"
t_ports "with external servers they are not needed" 0 none 8080 1

t_group "ports of TLS"
procnet "$T_WORK/busy-tls"
listen_tcp "$T_WORK/busy-tls" 80
listen_tcp6 "$T_WORK/busy-tls" 443
use_net "$T_WORK/busy-tls"
use_ps ''
t_ports "built-in TLS with 80 and 443 taken" 7 builtin 8080 0
t_has "80" "$T_OUT" " 80"
t_has "443" "$T_OUT" " 443"
t_ports "without built-in TLS they are of no concern" 0 none 8080 0

t_group "connections of the machine itself are not listeners"
procnet "$T_WORK/connections"
listen_tcp "$T_WORK/connections" 8080 0100007F 06
listen_tcp "$T_WORK/connections" 21116 0100007F 01
bind_udp "$T_WORK/connections" 5353 0100007F
use_net "$T_WORK/connections"
use_ps ''
t_ports "nothing listens on the ports: free" 0 none 8080 0

t_group "the ports this installation publishes now do not count"
procnet "$T_WORK/own"
for p in 8080 21115 21116 21117 21118 21119; do listen_tcp "$T_WORK/own" "$p"; done
bind_udp "$T_WORK/own" 21116
use_net "$T_WORK/own"
use_ps 'mytel-remote-app|0.0.0.0:8080->8080/tcp, 0.0.0.0:21115-21119->21115-21119/tcp, 0.0.0.0:21116->21116/udp'
t_ports "running again over a running installation: free" 0 none 8080 0
listen_tcp "$T_WORK/own" 80
listen_tcp "$T_WORK/own" 443
listen_tcp "$T_WORK/own" 8080 0100007F
use_ps $'mytel-remote-app|127.0.0.1:8080->8080/tcp, 0.0.0.0:21115-21119->21115-21119/tcp, 0.0.0.0:21116->21116/udp\nmytel-remote-caddy|0.0.0.0:80->80/tcp, 0.0.0.0:443->443/tcp, [::]:80->80/tcp, [::]:443->443/tcp'
t_ports "the same with built-in TLS" 0 builtin 8080 0
# The published ports of a container of another project are not "ours", even
# when it publishes the same ports.
use_ps $'other-stack-app|0.0.0.0:8080->8080/tcp, 0.0.0.0:21115-21119->21115-21119/tcp, 0.0.0.0:21116->21116/udp'
t_ports "the ports of another stack that publishes the same ports are a conflict" 7 none 8080 0

t_group "root, processor, disk and memory"
t_rc "root" 0 try pf_require_root
if command -v setpriv >/dev/null 2>&1 && id nobody >/dev/null 2>&1; then
    out="$(setpriv --reuid=nobody --regid=nogroup --clear-groups bash -c '. "$1/lib/common.sh"; . "$1/lib/preflight.sh"; pf_require_root' _ "$TESTS_DIR/.." 2>&1 </dev/null)"
    rc=$?
    t_matches "not root: exit code 3 and how to fix it" "rc=$rc $out" 'rc=3 .*ERROR: run this as root'
fi
case "$(uname -m)" in
    x86_64) t_eq "processor" "$(pf_architecture)" amd64 ;;
    aarch64) t_eq "processor" "$(pf_architecture)" arm64 ;;
esac
t_rc "disk with the default minimum" 0 try pf_check_disk /
MIN_FREE_DISK_MB=$(( $(pf_free_disk_mb /) + 100000 ))
t_rc "disk below the minimum: exit code 5" 5 try pf_check_disk /
t_matches "with the numbers and the way out" "$T_OUT" "are needed.*--data-dir"
t_rc "a path that does not exist yet is judged by its parent" 5 try pf_check_disk "$T_WORK/not-yet/sub"
unset MIN_FREE_DISK_MB
# The two minimums are the library's constants; its checks below read them.
# shellcheck disable=SC2034
MIN_FREE_DISK_MB=10240
t_rc "disk with the default minimum, again" 0 try pf_check_disk /
t_rc "memory with the default minimum" 0 try pf_check_memory
MIN_MEMORY_MB=99999999
t_rc "memory below the minimum: exit code 6" 6 try pf_check_memory
t_has "with the number" "$T_OUT" "MB are needed"
# shellcheck disable=SC2034
MIN_MEMORY_MB=1024

t_group "the system"
os_release() {
    printf 'NAME="%s"\nID=%s\nVERSION_ID=%s\nPRETTY_NAME="%s %s"\n' "$1" "$1" "$2" "$1" "$2" > "$T_WORK/os-release-$1-$2"
    echo "$T_WORK/os-release-$1-$2"
}
export MYTEL_REMOTE_CLI_OS_RELEASE
for v in 22.04 24.04 25.10 26.04; do
    MYTEL_REMOTE_CLI_OS_RELEASE="$(os_release ubuntu "$v")"
    try pf_distribution
    t_eq "Ubuntu $v: exit code" "$T_RC" 0
    t_has "Ubuntu $v is named" "$T_OUT" "ubuntu $v"
    if [ "$v" = 22.04 ] || [ "$v" = 24.04 ] || [ "$v" = 26.04 ]; then t_lacks "Ubuntu $v was tested: no warning" "$T_OUT" "WARNING"; else t_has "Ubuntu $v was not tested: a warning" "$T_OUT" "WARNING"; fi
done
for v in 12 13 11; do
    MYTEL_REMOTE_CLI_OS_RELEASE="$(os_release debian "$v")"
    try pf_distribution
    t_eq "Debian $v: exit code" "$T_RC" 0
    t_has "Debian $v is named" "$T_OUT" "debian $v"
    if [ "$v" = 11 ]; then t_has "Debian 11 was not tested: a warning" "$T_OUT" "WARNING"; else t_lacks "Debian $v was tested: no warning" "$T_OUT" "WARNING"; fi
done
for id in alpine linuxmint fedora centos; do
    MYTEL_REMOTE_CLI_OS_RELEASE="$(os_release "$id" 1)"
    try pf_distribution
    t_eq "$id: exit code 4" "$T_RC" "$EXIT_UNSUPPORTED"
    t_has "$id: points to the manual way" "$T_OUT" "docs/DEPLOYMENT.md"
done
MYTEL_REMOTE_CLI_OS_RELEASE="$T_WORK/no-such-os-release"
t_rc "no os-release file: exit code 4" 4 try pf_distribution

t_done
