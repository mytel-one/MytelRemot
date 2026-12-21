# shellcheck shell=bash
# `mytel-remote doctor`: one pass of checks. Each answers ok, warning or
# FAILED with what to do about it; the command exits 1 when anything failed.

DR_FAILED=0
DR_WARNED=0
dr_ok() { say "ok       $*"; }
# A line to read and act on only when apps from other networks are wanted.
dr_note() { say "note     $*"; }
dr_warn() { say "warning  $*"; DR_WARNED=$((DR_WARNED + 1)); }
dr_fail() { say "FAILED   $*"; DR_FAILED=$((DR_FAILED + 1)); }

# Settings of the installation, filled by dr_settings.
DOCTOR_TLS=none
DOCTOR_DB=sqlite
DOCTOR_EXTERNAL=0

# 1. Files and settings.
dr_settings() {
    local f problem db tls external listed port found
    while IFS= read -r f; do
        [ -n "$f" ] || continue
        [ -f "$INSTALL_DIR/$f" ] || dr_fail "$INSTALL_DIR/$f is listed in compose.files but is missing."
    done < "$(compose_files_file)"
    [ -f "$INSTALL_DIR/compose.yml" ] || dr_fail "$INSTALL_DIR/compose.yml is missing."
    db="$(env_get MYTEL_REMOTE_DB)"; [ -n "$db" ] || db=sqlite
    tls="$(env_get MYTEL_REMOTE_TLS)"; [ -n "$tls" ] || tls=none
    external=0
    external_servers && external=1
    DOCTOR_TLS="$tls" DOCTOR_DB="$db" DOCTOR_EXTERNAL="$external"
    if [ "$tls" = builtin ] && [ ! -f "$INSTALL_DIR/Caddyfile" ]; then
        dr_fail "$INSTALL_DIR/Caddyfile is missing (needed with built-in TLS)."
    fi
    listed=" $(tr '\n' ' ' < "$(compose_files_file)")"
    if [ "$tls" = builtin ]; then
        case "$listed" in *" compose.tls.yml "*) ;; *) dr_fail "MYTEL_REMOTE_TLS=builtin but compose.tls.yml is not in compose.files." ;; esac
    elif [[ "$listed" == *" compose.tls.yml "* ]]; then
        dr_fail "compose.tls.yml is in compose.files but MYTEL_REMOTE_TLS is $tls."
    fi
    if [ "$db" = mariadb ]; then
        case "$listed" in *" compose.mariadb.yml "*) ;; *) dr_fail "MYTEL_REMOTE_DB=mariadb but compose.mariadb.yml is not in compose.files." ;; esac
    elif [[ "$listed" == *" compose.mariadb.yml "* ]]; then
        dr_fail "compose.mariadb.yml is in compose.files but MYTEL_REMOTE_DB is $db."
    fi
    if [ "$external" = 1 ]; then
        case "$listed" in *" compose.external-server.yml "*) ;; *) dr_warn "external servers are configured but compose.external-server.yml is not in compose.files, so the ports 21115-21119 are still published." ;; esac
    fi
    if problem="$(validate_settings 2>&1)"; then
        dr_ok "the settings in .env are consistent"
    else
        dr_fail "${problem#ERROR: }"
    fi
    port="$(env_get MYTEL_REMOTE_HTTP_PORT)"; [ -n "$port" ] || port=8080
    case " $NATIVE_PORTS_TCP " in
        *" $port "*) dr_fail "MYTEL_REMOTE_HTTP_PORT=$port is one of the protocol's own ports; choose another in .env." ;;
    esac
    if is_yes "$(env_get MYTEL_REMOTE_HSTS)" && [ "$tls" != builtin ]; then
        dr_warn "MYTEL_REMOTE_HSTS has an effect with built-in TLS only."
    fi
    if [ -z "$(env_get MYTEL_REMOTE_DOMAIN)" ]; then
        if [ -z "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)" ]; then
            # (DEF-090) The browser client follows the address the console is
            # opened with; the desktop and mobile apps need an address.
            found="$(host_ipv4)"
            if [ -n "$found" ]; then
                dr_warn "MYTEL_REMOTE_DOMAIN and MYTEL_REMOTE_PUBLIC_IPV4 are both empty: the browser client connects on the address it is opened with, but desktop and mobile apps are told the servers are at 127.0.0.1, which only works on this host. Set MYTEL_REMOTE_PUBLIC_IPV4=$found in .env (the address of this machine) and restart."
            else
                dr_warn "MYTEL_REMOTE_DOMAIN and MYTEL_REMOTE_PUBLIC_IPV4 are both empty: the browser client connects on the address it is opened with, but desktop and mobile apps are told the servers are at 127.0.0.1, which only works on this host. Set MYTEL_REMOTE_PUBLIC_IPV4 in .env to the address apps reach and restart."
            fi
        elif ipv4_private "$(env_get MYTEL_REMOTE_PUBLIC_IPV4)"; then
            # An address of the machine's own network is what the installer writes
            # for a machine without a name: the usual case, and the installation
            # works. A line to read, not a warning.
            dr_note "MYTEL_REMOTE_PUBLIC_IPV4 is $(env_get MYTEL_REMOTE_PUBLIC_IPV4), an address of a private network: apps reach the servers inside that network. For apps outside it, set the public address in .env and restart, or give the installation a name (MYTEL_REMOTE_DOMAIN)."
        fi
        # Without HTTPS the browser client has no WebCodecs and shows only
        # devices that send H.264 video. Behind a reverse proxy that serves
        # HTTPS the console is reached over HTTPS all the same, name or no name.
        if [ "$tls" = none ]; then
            dr_warn "The console is served over plain HTTP (no MYTEL_REMOTE_DOMAIN): the browser client then shows only devices that send H.264 video. Give the installation a name with a certificate, or reach other devices with the desktop and mobile apps."
        fi
    fi
}

# 2. Docker.
dr_docker() {
    if docker_usable; then
        dr_ok "Docker $(dk version --format '{{.Server.Version}}') with Compose $(compose_version)"
    else
        dr_fail "Docker does not answer. Is the service running? See: systemctl status docker"
    fi
}

# 3. Containers.
dr_containers() {
    local -a expected=("$(ctr app)")
    local c status rest image
    [ "$DOCTOR_DB" != mariadb ] || expected+=("$(ctr db)")
    [ "$DOCTOR_TLS" != builtin ] || expected+=("$(ctr caddy)")
    for c in "${expected[@]}"; do
        status="$(dk container inspect --format '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}' "$c" 2>/dev/null)" || status="missing none"
        rest="${status#* }"
        case "${status%% *}" in
            running) ;;
            missing) dr_fail "$c does not exist. Start the installation: $BIN_PATH start"; continue ;;
            *) dr_fail "$c is ${status%% *}. Start it: $BIN_PATH start"; continue ;;
        esac
        [ "$c" != "$(ctr app)" ] || {
            case "$rest" in
                healthy) dr_ok "$c is running and healthy" ;;
                starting | none) dr_warn "$c is running; its health is not known yet ($rest)" ;;
                *) dr_fail "$c is $rest. See: $BIN_PATH logs app" ;;
            esac
            image="$(dk container inspect --format '{{.Config.Image}}' "$c" 2>/dev/null || true)"
            if [ "$image" = "$(env_get MYTEL_REMOTE_IMAGE)" ]; then
                dr_ok "the console runs the image named in .env ($image)"
            else
                dr_fail "the console runs $image but .env names $(env_get MYTEL_REMOTE_IMAGE). Apply it: $BIN_PATH start"
            fi
        }
    done
    for c in $(project_containers); do
        case " ${expected[*]} " in
            *" $c "*) ;;
            *) dr_warn "$c belongs to this installation but to no service in use; it is removed by: $BIN_PATH start" ;;
        esac
    done
}

# 4. The console answers.
dr_console() {
    local out code body
    out="$(http_probe /health/ready)"
    code="${out##*$'\n'}"
    body="${out%$'\n'*}"
    case "$code" in
        200) dr_ok "the console is ready ($body)" ;;
        503) dr_fail "the console is up but not ready ($body)" ;;
        429) dr_warn "the health endpoint is probed too often and refuses for a minute; run this again shortly" ;;
        000 | '') dr_fail "the console does not answer. See: $BIN_PATH logs app" ;;
        *) dr_fail "the console's health endpoint answered $code" ;;
    esac
}

# 5. Database and administrator, read from inside the application.
dr_application() {
    local out
    # (docker container exec has no -T: without -t no terminal is allocated.)
    out="$(dk container exec -u "$RUN_UID:$RUN_GID" -w /app "$(ctr app)" php "$APP_TOOL_IN_IMAGE" state 2>/dev/null || true)"
    if [ -z "$out" ]; then
        dr_warn "the application's own state could not be read (the helper of this tool is missing in the running image?)."
        return 0
    fi
    if grep -q '"database":"ok"' <<<"$out"; then
        dr_ok "the database answers ($DOCTOR_DB)"
    else
        dr_fail "the application cannot use its database: $(sed -n 's/.*"database":"\([^"]*\)".*/\1/p' <<<"$out" | cut -c1-200)"
    fi
    if grep -Eq '"administrators":\[[^]]' <<<"$out"; then
        dr_ok "an administrator account exists"
    else
        dr_fail "no administrator exists. Set MYTEL_REMOTE_ADMIN_PASSWORD in .env and restart ($BIN_PATH restart)."
    fi
}

# 6. Server keys and permissions, read from inside the console container.
dr_keys() {
    local out kind a b owner
    if [ "$DOCTOR_EXTERNAL" = 1 ]; then
        dr_ok "the ID server and relay run elsewhere: no key pair is kept here"
        return 0
    fi
    out="$(dk container exec -u "$RUN_UID:$RUN_GID" "$(ctr app)" sh -c '
        for f in /data/.app_key /data/.server_secret /data/rustdesk/id_ed25519; do
            if [ -e "$f" ]; then printf "file|%s|%s|%s\n" "$f" "$(stat -c %a "$f")" "$(stat -c %u "$f")"
            else printf "missing|%s\n" "$f"; fi
        done
        if [ -f /data/rustdesk/id_ed25519 ]; then
            sk="$(tr -d " \r\n" < /data/rustdesk/id_ed25519)"
            if [ "$(printf "%s" "$sk" | base64 -d 2>/dev/null | wc -c)" = 64 ]; then printf "keyfile|valid\n"; else printf "keyfile|invalid\n"; fi
            derived="$(printf "%s" "$sk" | base64 -d 2>/dev/null | tail -c 32 | base64 | tr -d "\n")"
            pub="$(tr -d "\r\n" < /data/rustdesk/id_ed25519.pub 2>/dev/null)"
            if [ -n "$pub" ] && [ "$pub" = "$derived" ]; then printf "pubkey|match\n"; else printf "pubkey|mismatch\n"; fi
        fi
            for d in /data /data/rustdesk /data/downloads /data/backups /app/bootstrap/cache /app/storage; do
                if [ -d "$d" ] && [ -w "$d" ]; then printf "writable|%s\n" "$d"; else printf "unwritable|%s\n" "$d"; fi
            done
        ' 2>/dev/null || true)"
    [ -n "$out" ] || { dr_fail "the data volume could not be examined."; return 0; }
    while IFS='|' read -r kind a b owner; do
        case "$kind" in
            missing) dr_fail "$a is missing. Restore it from a backup (docs/BACKUP_RESTORE.md)." ;;
            file)
                if [ "$b" != 600 ] || [ "$owner" != "$RUN_UID" ]; then
                    dr_fail "$a has mode $b and owner $owner. It must be 600 and owned by $RUN_UID: it holds a secret."
                fi
                ;;
            keyfile)
                if [ "$a" = valid ]; then dr_ok "the server's private key is valid"; else dr_fail "the server's private key is not valid. Restore the key pair from a backup."; fi
                ;;
            pubkey)
                if [ "$a" = match ]; then dr_ok "the server's public key matches its private key"; else dr_fail "id_ed25519.pub does not match the private key; it is rewritten from it at the next start."; fi
                ;;
            writable) : ;;
            unwritable) dr_fail "$a is not writable by the runtime user. A restart repairs the ownership; otherwise check the permissions of the data directory." ;;
        esac
    done <<<"$out"
}

# 7. Network: the name, the certificate, the ports.
dr_network() {
    local domain addrs mine match a end left msg port
    domain="$(env_get MYTEL_REMOTE_DOMAIN)"
    if [ -n "$domain" ]; then
        addrs="$({ getent ahostsv4 "$domain" 2>/dev/null || true; } | awk '{ print $1 }' | sort -u | tr '\n' ' ')"
        if [ -z "${addrs// /}" ]; then
            dr_fail "$domain does not resolve. Point its address record at this host's public address."
        else
            mine=" $(hostname -I 2>/dev/null) $(env_get MYTEL_REMOTE_PUBLIC_IPV4) "
            match=0
            for a in $addrs; do
                [[ "$mine" == *" $a "* ]] && match=1
            done
            if [ "$match" = 1 ]; then
                dr_ok "$domain resolves to this host"
            else
                dr_warn "$domain resolves to ${addrs% }, not to an address of this machine. Expected behind address translation or a CDN; otherwise correct the address record."
            fi
        fi
        if [ "$DOCTOR_TLS" != none ]; then
            # The probe fails when nothing answers (DEF-091): a failing pipeline
            # in an assignment ended the whole command under `set -e`, after
            # the FAILED line and before the checks that follow.
            end="$( { timeout 15 openssl s_client -connect "$domain:443" -servername "$domain" </dev/null 2>/dev/null | openssl x509 -noout -enddate 2>/dev/null | sed 's/notAfter=//'; } || true)"
            if [ -z "$end" ]; then
                dr_fail "no TLS service answers on $domain:443. Check the firewall, the certificate ($BIN_PATH logs caddy) and that $domain reaches this host."
            else
                left=$(( ($(date -ud "$end" +%s) - $(date -u +%s)) / 86400 ))
                if [ "$left" -lt 0 ]; then
                    dr_fail "the certificate of $domain expired on $end."
                elif [ "$left" -lt 21 ]; then
                    dr_warn "the certificate of $domain expires in $left days ($end)."
                else
                    dr_ok "the certificate of $domain is valid for $left more days"
                fi
            fi
        fi
    fi
    port="$(env_get MYTEL_REMOTE_HTTP_PORT)"; [ -n "$port" ] || port=8080
    if msg="$(pf_check_ports "$DOCTOR_TLS" "$port" "$DOCTOR_EXTERNAL" 2>&1)"; then
        dr_ok "the ports of this installation are free"
    else
        dr_fail "${msg#ERROR: }"
    fi
    if [ "$DOCTOR_TLS" = builtin ]; then
        addrs="$({ dk container port "$(ctr app)" 8080/tcp 2>/dev/null || true; } | tr '\n' ' ')"
        case "$addrs" in
            '' | '127.0.0.1:'*) dr_ok "the plain HTTP port of the console is on this host only; HTTPS is served by Caddy" ;;
            *) dr_fail "the console's plain HTTP port is published on all interfaces ($addrs) although TLS is built in. Apply the deployment again: $BIN_PATH start" ;;
        esac
    fi
}

# 8. Disk and memory.
dr_resources() {
    local data mb available name usage total
    data="$(data_mount)"
    case "$data" in /*) ;; *) data='/var/lib/docker' ;; esac
    mb="$(pf_free_disk_mb "$data")"
    if [ -n "$mb" ]; then
        if [ "$mb" -lt 1024 ]; then
            dr_fail "only ${mb} MB of disk are free. Free space: the installation will fail."
        elif [ "$mb" -lt "$MIN_FREE_DISK_MB" ]; then
            dr_warn "only ${mb} MB of disk are free; ${MIN_FREE_DISK_MB} MB are recommended."
        else
            dr_ok "${mb} MB of disk are free"
        fi
    fi
    total="$(pf_memory_mb)"
    available="$(awk '/^MemAvailable:/ { print int($2 / 1024) }' /proc/meminfo 2>/dev/null)"
    if [ "${total:-0}" -lt "$MIN_MEMORY_MB" ]; then
        dr_fail "this machine has ${total:-?} MB of memory; at least ${MIN_MEMORY_MB} MB are needed."
    elif [ "${available:-999999}" -lt 150 ]; then
        dr_warn "only ${available} MB of memory are available; the installation may become slow or fail."
    else
        dr_ok "${total} MB of memory on this machine, ${available} MB available"
    fi
    for name in $(project_containers); do
        usage="$(dk container stats --no-stream --format '{{.MemUsage}}' "$name" 2>/dev/null || true)"
        [ -n "$usage" ] && note "$name uses $usage"
    done
}

# ERROR_REPORTED is set here and read by the exit trap of mytel-remote, which
# sources this library from its own directory.
# shellcheck disable=SC2034
doctor_run() {
    DR_FAILED=0
    DR_WARNED=0
    if ! is_installed; then
        dr_fail "MyTel Remote is not installed in $INSTALL_DIR (no .env or compose.files)."
        ERROR_REPORTED=1
        return 1
    fi
    say "MyTel Remote $(env_get MYTEL_REMOTE_VERSION) in $INSTALL_DIR"
    say
    dr_settings
    dr_docker
    dr_containers
    dr_console
    dr_application
    dr_keys
    dr_network
    dr_resources
    say
    if [ "$DR_FAILED" -gt 0 ]; then
        say "$DR_FAILED check(s) failed and $DR_WARNED raised a warning. The lines marked FAILED say what to do."
        ERROR_REPORTED=1
        return 1
    fi
    say "All checks passed ($DR_WARNED warning(s))."
}
