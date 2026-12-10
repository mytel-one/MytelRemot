#!/usr/bin/env bash
# Checks of the native client build kit, written for bash 3.2 and run by
# scripts/ci/kit-bash32.sh inside a bash 3.2 image: the default shell of
# macOS. They use nothing newer than 3.2 on purpose (no associative arrays,
# no mapfile), so that the file cannot hide the problem it looks for.
#
# The kit is mounted read-only at /kit. Exit status 0 when every check passes.
set -u

fails=0

check() { # <label> <expected status> <command...>
    local label=$1 want=$2
    shift 2
    local out status
    out=$("$@" 2>&1)
    status=$?
    if [ "$status" = "$want" ]; then
        printf 'ok   %s\n' "$label"
    else
        printf 'FAIL %s: status %s, expected %s\n%s\n' "$label" "$status" "$want" "$out"
        fails=$((fails + 1))
    fi
}

echo "shell: $(bash --version | head -1)"
case $(bash -c 'echo $BASH_VERSION') in
    3.2*) ;;
    *) echo "this image has bash $(bash -c 'echo $BASH_VERSION'), not 3.2" >&2; exit 1 ;;
esac

for script in validate-edition.sh apply.sh inspect-artifact.sh; do
    if bash -n "/kit/$script"; then
        echo "syntax ok: $script"
    else
        echo "syntax error: $script"
        fails=$((fails + 1))
    fi
done

check 'the Universal edition is accepted and its environment printed' 0 \
    bash /kit/validate-edition.sh --edition universal --print-env
check 'the Official edition is refused while its servers are missing' 1 \
    bash /kit/validate-edition.sh --edition official
check 'version and build number overrides' 0 \
    bash /kit/validate-edition.sh --edition universal --version 1.2.3 --build-number 7
check 'four numbers are too many for a version' 1 \
    bash /kit/validate-edition.sh --edition universal --version 1.2.3.4.5
check 'a build number must be positive' 1 \
    bash /kit/validate-edition.sh --edition universal --build-number 0
check 'an unknown argument' 2 bash /kit/validate-edition.sh --edition universal --nope

# The configuration file is data, not code: anything but KEY="VALUE" is refused,
# and nothing in it is ever executed.
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
printf 'MYTEL_PRODUCT_VERSION="2.0.0"\nMYTEL_BUILD_NUMBER="3"\n' >"$tmp/plain.conf"
check 'another configuration file is read' 0 \
    bash /kit/validate-edition.sh --edition universal --conf "$tmp/plain.conf" --print-env

printf 'MYTEL_PRODUCT_VERSION="2.0.0"; touch %s/executed\n' "$tmp" >"$tmp/code.conf"
check 'a second command on a line is refused' 1 \
    bash /kit/validate-edition.sh --edition universal --conf "$tmp/code.conf"
# The single quotes are the point of the check: the file must carry a literal $(...) for the
# validator to refuse, so nothing here may expand it.
# shellcheck disable=SC2016
printf 'MYTEL_PRODUCT_VERSION=$(touch %s/executed)\n' "$tmp" >"$tmp/substitution.conf"
check 'a command substitution is refused' 1 \
    bash /kit/validate-edition.sh --edition universal --conf "$tmp/substitution.conf"
if [ -e "$tmp/executed" ]; then
    echo 'FAIL the configuration file was executed'
    fails=$((fails + 1))
fi

# The Official edition needs every value, and its servers must be public.
key=$(head -c 32 /dev/urandom | base64)
printf 'MYTEL_PRODUCT_VERSION="2.0.0"\nMYTEL_BUILD_NUMBER="3"\nMYTEL_OFFICIAL_ID_SERVER="192.0.2.10"\n' >"$tmp/official.conf"
printf 'MYTEL_OFFICIAL_RELAY_SERVER=""\nMYTEL_OFFICIAL_API_SERVER="https://remot.example.com"\nMYTEL_OFFICIAL_PUBLIC_KEY="%s"\n' "$key" >>"$tmp/official.conf"
check 'a documentation address is not a public server' 1 \
    bash /kit/validate-edition.sh --edition official --conf "$tmp/official.conf"
sed -i 's/192.0.2.10/203.0.113.9/' "$tmp/official.conf"
check 'a benchmark address is not a public server either' 1 \
    bash /kit/validate-edition.sh --edition official --conf "$tmp/official.conf"
sed -i 's/203.0.113.9/id.example.com:21116/' "$tmp/official.conf"
check 'the Official edition with every value' 0 \
    bash /kit/validate-edition.sh --edition official --conf "$tmp/official.conf" --print-env
sed -i 's#https://remot.example.com#http://remot.example.com#' "$tmp/official.conf"
check 'the API server must be https' 1 \
    bash /kit/validate-edition.sh --edition official --conf "$tmp/official.conf"

echo "checks failed: $fails"
exit "$fails"
