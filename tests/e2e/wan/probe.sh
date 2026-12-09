#!/usr/bin/env bash
# Probe the public entry points of a MyTel Remote deployment from wherever this runs.
# Run it from a network outside the server's own network to test the real public path.
#
#   E2E_SERVER=<public host> E2E_CONSOLE_URL=<console base url> tests/e2e/wan/probe.sh
#
# Exits non-zero when an entry point does not answer as expected.
set -u

SERVER="${E2E_SERVER:?E2E_SERVER is required}"
CONSOLE_URL="${E2E_CONSOLE_URL:?E2E_CONSOLE_URL is required}"
CONSOLE_URL="${CONSOLE_URL%/}"
EXPECT_HTTP_REDIRECT="${E2E_EXPECT_HTTP_REDIRECT:-1}"

failures=0
fail() {
    echo "   FAIL $1"
    failures=$((failures + 1))
}

# One plain TCP connection. curl reports the moment the connection was established;
# a zero means it was never established (refused, unreachable or timed out).
tcp_connects() {
    local seconds
    seconds=$(curl --silent --connect-timeout 10 --max-time 12 --output /dev/null \
        --write-out '%{time_connect}' "telnet://$SERVER:$1/" </dev/null 2>/dev/null) || true
    awk -v t="$seconds" 'BEGIN { exit (t > 0) ? 0 : 1 }'
}

certificate_of() {
    echo | openssl s_client -servername "$1" -connect "$1:443" 2>/dev/null
}

echo "== name resolution"
getent ahosts "$SERVER" | awk '{print $1}' | sort -u | sed 's/^/   /' || fail "cannot resolve $SERVER"

echo "== TCP ports (HTTPS, NAT test, signalling, relay, browser signalling, browser relay)"
for port in 443 21115 21116 21117 21118 21119; do
    if tcp_connects "$port"; then
        echo "   open   $SERVER:$port"
    else
        fail "no answer on $SERVER:$port"
    fi
done

console_host="${CONSOLE_URL#*://}"
console_host="${console_host%%/*}"
console_host="${console_host%%:*}"

echo "== console over TLS"
code=$(curl --silent --output /dev/null --write-out '%{http_code}' --max-time 20 "$CONSOLE_URL/api/version") || code=000
echo "   $CONSOLE_URL/api/version -> HTTP $code"
if [ "$code" = "200" ]; then
    echo "   version answer: $(curl --silent --max-time 20 "$CONSOLE_URL/api/version")"
else
    fail "console did not answer with HTTP 200"
fi
certificate=$(certificate_of "$console_host")
printf '%s\n' "$certificate" | openssl x509 -noout -subject -issuer -dates 2>/dev/null | sed 's/^/   /'
case "$CONSOLE_URL" in
    https://*)
        if printf '%s\n' "$certificate" | grep -q "Verify return code: 0"; then
            echo "   certificate trusted for $console_host"
        else
            fail "certificate not trusted for $console_host"
        fi
        ;;
esac

if [ "$EXPECT_HTTP_REDIRECT" = "1" ]; then
    echo "== plain HTTP redirects to HTTPS"
    redirect=$(curl --silent --output /dev/null --write-out '%{http_code} %{redirect_url}' --max-time 20 "http://$console_host/" || true)
    echo "   http://$console_host/ -> $redirect"
    case "$redirect" in
        301\ https://* | 302\ https://* | 307\ https://* | 308\ https://*) ;;
        *) fail "port 80 does not redirect to HTTPS" ;;
    esac
fi

echo "== result"
if [ "$failures" -eq 0 ]; then
    echo "   all entry points answered"
else
    echo "   $failures failed"
    exit 1
fi
