#!/usr/bin/env bash
# Runs cargo audit on pairs of a lock file and its list of accepted advisories.
# scripts/ci/advisories_check.sh starts it inside the pinned image, with the repository
# mounted read-only at /mnt. Nothing is installed on the host.
#
#   advisories-run.sh <Cargo.lock> <accepted advisories> [<Cargo.lock> <accepted advisories> ...]
#
# cargo-audit is built once per run from its source on crates.io, --locked, and the advisory
# database of RustSec is fetched at every run: an advisory published since the last run
# fails the run. Per pair:
#   1. cargo audit reads the lock file with one --ignore per line of the accepted list. A
#      vulnerability that is not accepted fails the run, and cargo audit says which.
#   2. The audit runs again without ignores and writes its report as JSON. An accepted
#      advisory that is not among the vulnerabilities of the report is a stale line, and
#      fails the run too: the list then says more than is true.
# Unsound, unmaintained and yanked are warnings of cargo audit, and of this check: they are
# printed and fail nothing.
set -uo pipefail

cargo install cargo-audit --version 0.23.0 --locked --quiet --root /opt/cargo-audit
audit=/opt/cargo-audit/bin/cargo-audit
"$audit" --version

status=0
while [ "$#" -ge 2 ]; do
    echo "== $1, accepted advisories in $2"
    lock=/mnt/$1
    accepted=/mnt/$2
    shift 2
    # Every line is empty, a comment, or of the form RUSTSEC-YYYY-NNNN: reason.
    if grep -nEv '^[[:space:]]*(#.*)?$|^RUSTSEC-[0-9]{4}-[0-9]{4}:[[:space:]]*[^[:space:]]' "$accepted"; then
        echo "error: $accepted: every line must be empty, a comment, or of the form RUSTSEC-YYYY-NNNN: reason" >&2
        status=1
        continue
    fi
    mapfile -t accepted_ids < <(grep -oE '^RUSTSEC-[0-9]{4}-[0-9]{4}' "$accepted")
    ignores=()
    for id in "${accepted_ids[@]+"${accepted_ids[@]}"}"; do
        ignores+=(--ignore "$id")
    done
    "$audit" audit --file "$lock" "${ignores[@]+"${ignores[@]}"}" || status=1
    report=$("$audit" audit --file "$lock" --no-fetch --json 2>/dev/null || true)
    # The ids of the vulnerabilities only. What cargo audit lists as unsound, unmaintained or
    # yanked needs no accepted line, so a line that names one is stale as well.
    open=$(printf '%s\n' "$report" | python3 -c '
import json, sys
for finding in json.load(sys.stdin)["vulnerabilities"]["list"]:
    print(finding["advisory"]["id"])' | sort -u)
    for id in "${accepted_ids[@]+"${accepted_ids[@]}"}"; do
        if ! grep -qxF "$id" <<<"$open"; then
            echo "error: $accepted: $id is accepted there, but the audit of $lock reports no vulnerability of it. The line is stale: remove it" >&2
            status=1
        fi
    done
done
# The advisory database is fetched once per run, by the first audit.
echo "advisory database of RustSec at commit $(git -C "${CARGO_HOME:-$HOME/.cargo}/advisory-db" log -1 --format='%H (%cI)')"
if [ "$status" -eq 0 ]; then
    echo "OK: no vulnerability outside the accepted advisories."
fi
exit "$status"
