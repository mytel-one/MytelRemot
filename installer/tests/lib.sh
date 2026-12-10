# shellcheck shell=bash
# Test harness of the installer tests. Sourced by the test files; they run as
# root inside a container (scripts/dev/test-installer.sh starts it).
#
#   t_group "name"                     starts a group of checks
#   try COMMAND [arguments...]         runs it in a subshell; T_OUT holds
#                                      everything it printed, T_RC its exit code
#   t_rc      "what" CODE [try] COMMAND...   must end with CODE
#   t_eq      "what" ACTUAL EXPECTED
#   t_has     "what" "text" "part"     text contains part
#   t_lacks   "what" "text" "part"     text does not contain part
#   t_matches "what" "text" "ERE"      text matches an extended regular expression
#   t_ok      "what" COMMAND...        the command succeeds
#   t_done                             summary; exits with 1 when anything failed

TESTS_RUN=0
TESTS_FAILED=0
T_OUT=''
T_RC=0

t_pass() { printf 'ok    %s\n' "$1"; }
t_fail() { TESTS_FAILED=$((TESTS_FAILED + 1)); printf 'FAIL  %s\n      %s\n' "$1" "${2:-}"; }
t_count() { TESTS_RUN=$((TESTS_RUN + 1)); }
t_group() { printf '\n== %s ==\n' "$1"; }

# A command substitution is a subshell: a function which exits ends only that.
try() {
    T_OUT="$("$@" 2>&1)"
    T_RC=$?
    return 0
}

t_short() { printf '%s' "$1" | tail -n 3 | tr '\n' ' ' | cut -c1-320; }

# The command runs through try (a "try" in front of it is accepted, so that
# the line reads the same whichever form a test uses).
t_rc() {
    local what="$1" code="$2"
    shift 2
    [ "${1:-}" != try ] || shift
    try "$@"
    t_count
    if [ "$T_RC" = "$code" ]; then t_pass "$what"; else t_fail "$what" "exit code $T_RC, expected $code: $(t_short "$T_OUT")"; fi
}

t_eq() {
    t_count
    if [ "$2" = "$3" ]; then t_pass "$1"; else t_fail "$1" "got '$2', expected '$3'"; fi
}

# t_ge "what" ACTUAL AT_LEAST: a count that is not below another.
t_ge() {
    t_count
    case "$2:$3" in *[!0-9:]* | :* | *:) t_fail "$1" "not numbers: '$2', '$3'"; return ;; esac
    if [ "$2" -ge "$3" ]; then t_pass "$1"; else t_fail "$1" "got '$2', expected at least '$3'"; fi
}

t_has() {
    t_count
    if printf '%s' "$2" | grep -qF -- "$3"; then t_pass "$1"; else t_fail "$1" "not found: $3 (in: $(t_short "$2"))"; fi
}

t_lacks() {
    t_count
    if printf '%s' "$2" | grep -qF -- "$3"; then t_fail "$1" "found: $3"; else t_pass "$1"; fi
}

t_matches() {
    t_count
    if printf '%s\n' "$2" | grep -qE -- "$3"; then t_pass "$1"; else t_fail "$1" "no match for: $3 (in: $(t_short "$2"))"; fi
}

t_ok() {
    local what="$1" out rc
    shift
    t_count
    out="$("$@" 2>&1)"
    rc=$?
    if [ "$rc" = 0 ]; then t_pass "$what"; else t_fail "$what" "exit code $rc: $(t_short "$out")"; fi
}

t_done() {
    printf '\n%s checks, %s failed.\n' "$TESTS_RUN" "$TESTS_FAILED"
    [ "$TESTS_FAILED" -eq 0 ]
}

# ---- the stand-in for Docker ----------------------------------------------------
# Puts a script named "docker" first on the PATH (tests/docker-shim.sh). It
# records every call in $SHIM_LOG and answers from files in $SHIM_DIR. A call
# the tool must never make is therefore in the log, or its absence is proof.
make_docker_shim() {
    SHIM_DIR="$T_WORK/shim"
    SHIM_LOG="$SHIM_DIR/log"
    mkdir -p "$SHIM_DIR" "$T_WORK/bin"
    : > "$SHIM_LOG"
    cp "$TESTS_DIR/docker-shim.sh" "$T_WORK/bin/docker"
    chmod +x "$T_WORK/bin/docker"
    export PATH="$T_WORK/bin:$PATH"
    export SHIM_DIR SHIM_LOG
}

# Number of Docker calls made so far.
docker_calls() { grep -c '^call:' "$SHIM_LOG" 2>/dev/null || true; }
docker_log() { cat "$SHIM_LOG"; }
docker_log_reset() { : > "$SHIM_LOG"; }

# True when a function of the sourced library carries out its Docker call as
# given: the last line of the log is exactly "<arg> <arg> ...".
last_call_is() { [ "$(tail -n 1 "$SHIM_LOG")" = "call:$(printf ' <%s>' "$@")" ]; }

# Sources the libraries of the tool with every path pointing into T_WORK.
#   load_libs [library...]      default: common preflight
load_libs() {
    local -a libs=("$@")
    local lib
    [ "${#libs[@]}" -gt 0 ] || libs=(common preflight)
    export MYTEL_REMOTE_CLI_INSTALL_DIR="$T_WORK/install" \
        MYTEL_REMOTE_CLI_LIB_DIR="$TESTS_DIR/../lib" \
        MYTEL_REMOTE_CLI_BACKUP_DIR="$T_WORK/backups" \
        MYTEL_REMOTE_CLI_BIN="$T_WORK/bin/mytel-remote" \
        MYTEL_REMOTE_CLI_PROC_NET="${MYTEL_REMOTE_CLI_PROC_NET:-$T_WORK/no-proc-net}"
    set +e
    for lib in "${libs[@]}"; do
        # The files are the tool's own; only the tests are under test here.
        # shellcheck source=/dev/null
        . "$TESTS_DIR/../lib/$lib.sh"
    done
}
