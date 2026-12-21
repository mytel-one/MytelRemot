#!/usr/bin/env bash
# The stand-in for Docker used by the installer tests (never run elsewhere).
#
# It is put first on the PATH as "docker". Every call is recorded in
# $SHIM_LOG as one line "call: <arg> <arg> ...". What it answers comes from
# files in $SHIM_DIR:
#
#   docker-up            exists: Docker answers (otherwise "info" fails)
#   ps, ps-a             output of "docker ps [--format ...]" and "docker ps -a"
#   inspect              lines "<container> <status> <health|none> <image>"
#   label-REF            what "docker image inspect --format ... REF" prints
#   id-REF               what it prints for the format {{.Id}} (else: label-REF)
#   digest-REF           what it prints for a RepoDigests format (else: label-REF)
#   image-of-CONTAINER   the id of the image a container runs ("container inspect --format {{.Image}}")
#   pull-fails           exists: every pull fails
#   tag-fails            exists: every image tag fails
#   run-fails            exists: every run fails
#   run-tar-from         a directory: "run ... -cf - PATH" answers a tar of it
#   run-stdout           printed by run
#   exec-fails           exists: exec fails
#   exec-stdout          printed by exec
#   port                 printed by "container port"
#   compose-fails        exists: every compose call fails
log() { printf '%s\n' "$*" >> "$SHIM_LOG"; }
log "call:$(printf ' <%s>' "$@")"
case "$1" in
    info | version)
        [ -e "$SHIM_DIR/docker-up" ] || exit 1
        [ "${2:-}" = --format ] && [ "${3:-}" = '{{.DockerRootDir}}' ] && echo /var/lib/docker
        ;;
    compose)
        [ -e "$SHIM_DIR/docker-up" ] || exit 1
        [ "${2:-}" = version ] && { echo "Docker Compose version v2.40.0"; exit 0; }
        [ ! -e "$SHIM_DIR/compose-fails" ] || exit 1
        ;;
    ps)
        if printf '<%s> ' "$@" | grep -q '<-a>'; then f="ps-a"; else f="ps"; fi
        [ ! -f "$SHIM_DIR/$f" ] || cat "$SHIM_DIR/$f"
        ;;
    image)
        case "$2" in
            inspect)
                # The reference is the last argument; "/" and ":" cannot be in a file name.
                for a; do :; done
                ref="$(printf '%s' "$a" | tr '/:' '__')"
                case "$*" in
                    *'{{.Id}}'*) f="id-$ref" ;;
                    *RepoDigests*) f="digest-$ref" ;;
                    *) f="label-$ref" ;;
                esac
                [ -f "$SHIM_DIR/$f" ] || f="label-$ref"
                if [ -f "$SHIM_DIR/$f" ]; then cat "$SHIM_DIR/$f"; else echo "Error: No such image: $a" >&2; exit 1; fi
                ;;
            pull) [ ! -e "$SHIM_DIR/pull-fails" ] || exit 1 ;;
            tag) [ ! -e "$SHIM_DIR/tag-fails" ] || exit 1 ;;
        esac
        ;;
    container)
        case "$2" in
            inspect)
                [ -f "$SHIM_DIR/inspect" ] || { echo "Error: No such object" >&2; exit 1; }
                for a; do :; done
                line="$(awk -v n="$a" '$1 == n' "$SHIM_DIR/inspect")"
                [ -n "$line" ] || { echo "Error: No such object: $a" >&2; exit 1; }
                rest="${line#* }"
                status="${rest%% *}"
                rest="${rest#* }"
                health="${rest%% *}"
                image="${rest#* }"
                case "$*" in
                    # The format the doctor asks with comes first: it holds the
                    # health's format as well.
                    *'.State.Status}} {{'*) echo "$status $health" ;;
                    *'{{.State.Health.Status}}'*) [ "$health" = none ] || echo "$health" ;;
                    *'{{.State.Status}}'*) echo "$status" ;;
                    *'{{.Config.Image}}'*) echo "$image" ;;
                    *'{{.Image}}'*) [ ! -f "$SHIM_DIR/image-of-$a" ] || cat "$SHIM_DIR/image-of-$a" ;;
                    *) echo "{}" ;;
                esac
                ;;
            exec)
                # Like the real command line: "container exec" has no -T (only
                # "docker exec" has). Without -t no terminal is allocated.
                shift 2
                while [ $# -gt 0 ] && [[ "$1" == -* ]]; do
                    case "$1" in
                        -e | --env | --env-file | -u | --user | -w | --workdir) shift 2 ;;
                        -T)
                            echo "unknown shorthand flag: 'T' in -T" >&2
                            echo "Usage:  docker container exec [OPTIONS] CONTAINER COMMAND [ARG...]" >&2
                            exit 125 ;;
                        *) shift ;;
                    esac
                done
                [ ! -e "$SHIM_DIR/exec-fails" ] || exit 1
                [ ! -f "$SHIM_DIR/exec-stdout" ] || cat "$SHIM_DIR/exec-stdout"
                ;;
            port) [ ! -f "$SHIM_DIR/port" ] || cat "$SHIM_DIR/port" ;;
            stats) echo "12.3MiB / 512MiB" ;;
        esac
        ;;
    run)
        [ ! -e "$SHIM_DIR/run-fails" ] || exit 1
        if [ -d "$SHIM_DIR/run-tar-from" ]; then
            for a; do :; done
            tar -C "$SHIM_DIR/run-tar-from" -cf - "$a"
        fi
        [ ! -f "$SHIM_DIR/run-stdout" ] || cat "$SHIM_DIR/run-stdout"
        ;;
    pull) [ ! -e "$SHIM_DIR/pull-fails" ] || exit 1 ;;
esac
exit 0
