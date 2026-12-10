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

for script in validate-edition.sh apply.sh inspect-artifact.sh ci/build-info.sh ci/build-macos.sh \
    ci/unzip-shim.sh; do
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

# The build info of an artefact says what it is. It is read line by line: this image has no
# JSON parser. The call without --tool matters: bash 3.2 reports an empty array as an unbound
# variable, which the first local run of the build info on this shell came across.
# shellcheck disable=SC2329  # invoked by name, as the command argument of check
build_info() { # <line that the build info must contain>
    MYTEL_EDITION=universal MYTEL_PRODUCT_VERSION=2.0.0 MYTEL_BUILD_NUMBER=3 \
        bash /kit/ci/build-info.sh --platform android --arch arm64-v8a --arch x86_64 --artefact x \
        | grep -F -- "$1" >/dev/null
}
check 'the build info names the product' 0 build_info '"product": "MyTel Remote",'
check 'the build info names the edition' 0 build_info '"edition": "universal",'
check 'the build info names the version and the build number' 0 build_info '"build_number": "3",'
check 'the build info lists every architecture' 0 build_info '"arch": ["arm64-v8a", "x86_64"],'
check 'the build info of a build without a recorded tool' 0 build_info '"tools": {},'
check 'the build info refuses an unknown platform' 1 \
    env MYTEL_EDITION=universal MYTEL_PRODUCT_VERSION=2.0.0 MYTEL_BUILD_NUMBER=3 \
    bash /kit/ci/build-info.sh --platform phonos --arch x86_64 --artefact x
check 'the build info needs the build environment' 1 \
    env MYTEL_PRODUCT_VERSION=2.0.0 MYTEL_BUILD_NUMBER=3 \
    bash /kit/ci/build-info.sh --platform linux --arch x86_64 --artefact x
check 'the build info records the tools' 0 \
    env MYTEL_EDITION=universal MYTEL_PRODUCT_VERSION=2.0.0 MYTEL_BUILD_NUMBER=3 \
    bash -c 'bash /kit/ci/build-info.sh --platform linux --arch x86_64 --artefact x --tool flutter=3.24.5 --tool rust=1.75 | grep -F "\"tools\": {\"flutter\": \"3.24.5\", \"rust\": \"1.75\"}" >/dev/null'

# ci/unzip-shim.sh hands the archive and the directory to the tar of Windows, which this image
# does not have: a stand-in at its path records what it is given. It only reads the arguments;
# that the real tar opens a zip archive was checked on Windows itself.
rm -rf /tmp/unzip-shim
mkdir -p /tmp/unzip-shim /c/Windows/System32
printf '%s\n' '#!/bin/sh' 'printf "%s\n" "$@" > /tmp/unzip-shim/arguments' > /c/Windows/System32/tar.exe
chmod 755 /c/Windows/System32/tar.exe
printf 'the stand-in does not look at the archive\n' > /tmp/unzip-shim/sdk.zip
check 'the unzip shim passes the archive and the directory to the tar' 0 \
    bash /kit/ci/unzip-shim.sh -q -o /tmp/unzip-shim/sdk.zip -d /tmp/unzip-shim/out
check 'the tar of Windows was asked to extract the archive into that directory' 0 \
    bash -c '[ "$(cat /tmp/unzip-shim/arguments)" = "-xf
/tmp/unzip-shim/sdk.zip
-C
/tmp/unzip-shim/out" ] && [ -d /tmp/unzip-shim/out ]'
check 'the unzip shim refuses an option it does not implement' 2 \
    bash /kit/ci/unzip-shim.sh -l /tmp/unzip-shim/sdk.zip
check 'the unzip shim reports a missing archive' 9 \
    bash /kit/ci/unzip-shim.sh /tmp/unzip-shim/none.zip

echo "checks failed: $fails"
exit "$fails"
