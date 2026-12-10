#!/usr/bin/env bash
# Validate the build configuration of one MyTel Remote client edition.
#
# Exit status 0 means that the edition may be built. The Official edition is refused while
# any of its servers is missing or its public key is missing or still the placeholder: an
# Official build without them would be a Universal client that claims to be Official. Nothing
# here downloads or builds anything.
#
# Usage: validate-edition.sh --edition universal|official [--conf FILE] [--version X.Y.Z]
#                            [--build-number N] [--print-env]
#   --conf          configuration file (default: editions.conf next to this script)
#   --version       product version, instead of the configured one
#   --build-number  build number, instead of the configured one
#   --print-env     also print the build environment as KEY=VALUE lines on standard output,
#                   the format of GITHUB_ENV. In a shell:
#                   set -a; . <(clients/mytel-remote/validate-edition.sh ... --print-env); set +a
set -euo pipefail

HERE=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
EDITION=; CONF=$HERE/editions.conf; VERSION=; BUILD_NUMBER=; PRINT_ENV=0
while [ $# -gt 0 ]; do
  case $1 in
    --edition) EDITION=$2; shift 2 ;;
    --conf) CONF=$2; shift 2 ;;
    --version) VERSION=$2; shift 2 ;;
    --build-number) BUILD_NUMBER=$2; shift 2 ;;
    --print-env) PRINT_ENV=1; shift ;;
    *) echo "validate-edition.sh: unknown argument: $1" >&2; exit 2 ;;
  esac
done

die() { echo "validate-edition.sh: $*" >&2; exit 1; }

case $EDITION in
  universal | official) ;;
  *) die "--edition must be universal or official (got '${EDITION:-none}')" ;;
esac
[ -f "$CONF" ] || die "configuration file not found: $CONF"

# The file is data, not code: only KEY="VALUE" lines, comments and blank lines are accepted,
# and the value is taken literally. The two arrays are indexed and in step because bash 3.2,
# the shell of macOS, has no associative arrays.
QUOTED='^"([^"\\$`]*)"$'
CONF_KEYS=()
CONF_VALUES=()
while IFS= read -r line || [ -n "$line" ]; do
  line=${line%"${line##*[![:space:]]}"}
  case $line in '' | '#'*) continue ;; esac
  key=${line%%=*}
  value=${line#*=}
  [[ $key =~ ^MYTEL_[A-Z_]+$ ]] || die "not a KEY=VALUE line in $CONF: $line"
  [[ $value =~ $QUOTED ]] || die "value must be in double quotes, without quotes, backslash, dollar or backtick, in $CONF: $line"
  CONF_KEYS+=("$key")
  CONF_VALUES+=("${BASH_REMATCH[1]}")
done <"$CONF"

# A public server address: a lower-case host name with at least one dot, or a public IPv4
# address, with an optional port. Private, loopback, link-local and otherwise reserved
# addresses, and names that only resolve inside a private network, are refused.
public_address() { # <address>; returns 0 when acceptable
  local address=$1 host port
  host=${address%:*}
  if [[ $host != "$address" ]]; then port=${address##*:}; else port=; fi
  if [[ $host =~ ^([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})\.([0-9]{1,3})$ ]]; then
    local a=${BASH_REMATCH[1]} b=${BASH_REMATCH[2]} c=${BASH_REMATCH[3]} d=${BASH_REMATCH[4]}
    ((a <= 255 && b <= 255 && c <= 255 && d <= 255)) || return 1
    ((a != 0 && a != 10 && a != 127 && a < 224)) || return 1
    ((a != 100 || b < 64 || b > 127)) || return 1
    ((a != 169 || b != 254)) || return 1
    ((a != 172 || b < 16 || b > 31)) || return 1
    ((a != 192 || (b != 168 && b != 0))) || return 1
    ((a != 198 || (b != 18 && b != 19))) || return 1
    # Documentation and benchmark ranges: never a real server.
    ((a != 192 || b != 0 || c != 2)) || return 1
    ((a != 198 || b != 51 || c != 100)) || return 1
    ((a != 203 || b != 0 || c != 113)) || return 1
  else
    ((${#host} <= 253)) || return 1
    [[ $host =~ ^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$ ]] || return 1
    [[ $host =~ \.(local|localhost|localdomain|internal|lan|home|home\.arpa|test|invalid|example)$ ]] && return 1
  fi
  [[ -z $port ]] || [[ $port =~ ^[1-9][0-9]{0,4}$ && $port -le 65535 ]]
}

config() { # <KEY>: the configured value, or nothing
  local i
  for i in "${!CONF_KEYS[@]}"; do
    if [ "${CONF_KEYS[$i]}" = "$1" ]; then printf '%s' "${CONF_VALUES[$i]}"; return; fi
  done
}
complaint() { echo "validate-edition.sh: $*" >&2; problem=1; }

PRODUCT_VERSION=${VERSION:-$(config MYTEL_PRODUCT_VERSION)}
BUILD_NUMBER=${BUILD_NUMBER:-$(config MYTEL_BUILD_NUMBER)}
[[ $PRODUCT_VERSION =~ ^[0-9]+(\.[0-9]+){1,3}$ ]] || die "product version must be two to four numbers separated by dots, got '$PRODUCT_VERSION'"
[[ $BUILD_NUMBER =~ ^[1-9][0-9]*$ ]] || die "build number must be a positive integer, got '$BUILD_NUMBER'"

ID_SERVER=$(config MYTEL_OFFICIAL_ID_SERVER)
RELAY_SERVER=$(config MYTEL_OFFICIAL_RELAY_SERVER)
API_SERVER=$(config MYTEL_OFFICIAL_API_SERVER)
PUBLIC_KEY=$(config MYTEL_OFFICIAL_PUBLIC_KEY)

if [ "$EDITION" = universal ]; then
  # The Universal edition never has a built-in server, whatever the file says about the
  # Official one, so it cannot fall back to a server its user did not configure.
  ID_SERVER=; RELAY_SERVER=; API_SERVER=; PUBLIC_KEY=
else
  problem=0
  if [ -z "$ID_SERVER" ]; then
    complaint "MYTEL_OFFICIAL_ID_SERVER is not set"
  elif ! public_address "$ID_SERVER"; then
    complaint "MYTEL_OFFICIAL_ID_SERVER is not a public host name or address with an optional port: '$ID_SERVER'"
  fi
  if [ -n "$RELAY_SERVER" ] && ! public_address "$RELAY_SERVER"; then
    complaint "MYTEL_OFFICIAL_RELAY_SERVER is not a public host name or address with an optional port: '$RELAY_SERVER'"
  fi
  if [[ $API_SERVER =~ ^https://([a-z0-9.-]+(:[0-9]+)?)(/[a-z0-9._~-]+)*$ ]] && public_address "${BASH_REMATCH[1]}"; then
    :
  else
    complaint "MYTEL_OFFICIAL_API_SERVER must be an https URL on a public host, without query, fragment or credentials: '$API_SERVER'"
  fi
  if [[ -z $PUBLIC_KEY || $PUBLIC_KEY == *PLACEHOLDER* ]]; then
    complaint "refusing to build the Official edition: MYTEL_OFFICIAL_PUBLIC_KEY is missing or is still the placeholder, not the public key of the official server"
  elif ! [[ $PUBLIC_KEY =~ ^[A-Za-z0-9+/]{43}=$ ]]; then
    complaint "MYTEL_OFFICIAL_PUBLIC_KEY must be the base64 key that hbbs prints: 44 characters, ending with '='"
  fi
  [ "$problem" = 0 ] || die "the Official edition is not ready to be built; see the lines above"
fi

[ "$PRINT_ENV" = 1 ] || exit 0
cat <<ENV
MYTEL_EDITION=$EDITION
MYTEL_PRODUCT_VERSION=$PRODUCT_VERSION
MYTEL_BUILD_NUMBER=$BUILD_NUMBER
MYTEL_DEFAULT_ID_SERVER=$ID_SERVER
MYTEL_DEFAULT_RELAY_SERVER=$RELAY_SERVER
MYTEL_DEFAULT_API_SERVER=$API_SERVER
MYTEL_DEFAULT_PUBLIC_KEY=$PUBLIC_KEY
ENV
