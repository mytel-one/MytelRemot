#!/bin/sh
# Starts nginx in the foreground with its two log streams kept apart:
#
#   stdout  the access log, written by nginx itself (already without query
#           strings, see log_format in nginx.conf.template)
#   stderr  the error log, through a filter
#
# nginx's error messages quote the full request line, query string included,
# e.g. when an upload exceeds the body limit or a request times out. Share
# links, signed upload URLs, invitations and sign-in codes travel in that
# query string, so everything from a "?" up to the next space or quote is cut
# before the line reaches the container log. awk with fflush keeps the line
# buffered (BusyBox sed has no unbuffered mode).
#
# Called from supervisord (MYTEL_RUNTIME_DIR is set by docker/entrypoint.sh) or
# by the unit of an installation without a container, which also names the web
# server of its bundle in MYTEL_NGINX_BIN.
set -eu

: "${MYTEL_RUNTIME_DIR:?MYTEL_RUNTIME_DIR must be set by the entry point}"

# The original stdout is saved on fd 3 first: inside the left side of the
# pipeline, fd 1 already is the pipe to awk.
exec 3>&1
"${MYTEL_NGINX_BIN:-/usr/sbin/nginx}" -e /dev/stderr -c "$MYTEL_RUNTIME_DIR/nginx.conf" -g 'daemon off;' 2>&1 1>&3 3>&- \
    | awk '{ gsub(/\?[^ "]*/, "?[redacted]"); print; fflush() }' 3>&- >&2
