#!/usr/bin/env bash
# Attach verifiable evidence to a published release, then verify it.
#
#   scripts/ci/release-attest.sh TAG
#
# 1. Waits until the other workflow runs of the tagged commit are complete,
#    and fails if one of them failed. The runs this workflow made before are
#    not among them: a run by hand replaces them.
# 2. Writes build-info.json (version, source commit, image digest, and the
#    locked PHP and npm dependencies) and a CycloneDX SBOM of the image for
#    each platform.
# 3. Downloads every asset of the release and writes SHA256SUMS.
# 4. Downloads everything again from the public download URLs and checks the
#    checksums, and that every asset is listed.
#
# The script only adds and replaces its own files (build-info.json,
# sbom-image-*.cdx.json, SHA256SUMS). It never removes an asset and never
# deploys anything. Run it again after adding assets: it rewrites the files.
#
# Needs: gh (logged in, contents write), jq, docker with buildx, curl,
# sha256sum, PHP with Composer, and the repository checked out.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=lib/common.sh
. "$here/lib/common.sh"

trivy='ghcr.io/aquasecurity/trivy@sha256:6c905f47039ccead7e05e9c452b9a880e02d5a410d7eb6b70fa71fd9f7f54a36' # 0.77.0
checksums_file="SHA256SUMS"
info_file="build-info.json"

fail() {
    echo "error: $*" >&2
    exit 1
}

release_json() {
    gh api "repos/${GITHUB_REPOSITORY:?}/releases/tags/$tag"
}

# Every workflow run of a commit except the current one, and except the runs
# this workflow made before: a run by hand replaces them, and it does the
# whole work again.
sibling_runs() {
    gh run list --repo "$GITHUB_REPOSITORY" --commit "$1" --limit 100 \
        --json databaseId,status,conclusion,name \
        | jq --arg run "${GITHUB_RUN_ID:-}" --arg workflow "${GITHUB_WORKFLOW:-}" \
            '[.[] | select((.databaseId | tostring) != $run and .name != $workflow)]'
}

wait_for_sibling_runs() {
    local commit="$1"
    local wait_seconds=$(( ${RELEASE_WAIT_MINUTES:-90} * 60 ))
    local grace_seconds=${RELEASE_GRACE_SECONDS:-120}
    local started=$SECONDS pending

    # Runs of the same event appear within seconds; do not conclude too early.
    while :; do
        pending="$(sibling_runs "$commit" | jq '[.[] | select(.status != "completed")] | length')"
        if [ "$pending" -eq 0 ] && [ $((SECONDS - started)) -ge "$grace_seconds" ]; then
            break
        fi
        if [ $((SECONDS - started)) -ge "$wait_seconds" ]; then
            sibling_runs "$commit" | jq -r '.[] | select(.status != "completed") | "  \(.name): \(.status)"' >&2
            fail "other workflow runs of $commit are not complete after $((SECONDS - started)) seconds"
        fi
        sleep 30
    done

    local failed
    failed="$(sibling_runs "$commit" \
        | jq -r '[.[] | select(.conclusion == "failure" or .conclusion == "timed_out") | .name] | unique | join(", ")')"
    [ -z "$failed" ] || fail "other workflow runs of $commit failed: $failed"
}

# asset_names: the plain files of the current directory except SHA256SUMS
# itself, sorted by name. Globs only, so it does not depend on GNU find.
asset_names() {
    local path
    for path in .* *; do
        [ -f "$path" ] || continue
        [ "$path" = "$checksums_file" ] && continue
        printf '%s\n' "${path##*/}"
    done | LC_ALL=C sort
}

# write_checksums DIRECTORY: one line per file except SHA256SUMS itself, in
# the format sha256sum --check reads.
write_checksums() {
    (
        cd "$1" || exit 1
        rm -f "$checksums_file"
        asset_names | while IFS= read -r name; do
            sha256sum -- "$name"
        done > "$checksums_file" || exit 1
    )
}

# verify_checksums DIRECTORY: every line of SHA256SUMS must match, and
# DIRECTORY may not hold a file that SHA256SUMS does not list. The exit status
# does not depend on errexit being enabled by the caller.
verify_checksums() {
    (
        cd "$1" || exit 1
        sha256sum --check --strict "$checksums_file" || exit 1
        unlisted="$(comm -13 \
            <(sed -n "s/^[0-9a-f]\{64\}  //p" "$checksums_file" | LC_ALL=C sort) \
            <(asset_names))" || exit 1
        if [ -n "$unlisted" ]; then
            printf 'not listed in %s: %s\n' "$checksums_file" "$unlisted" >&2
            exit 1
        fi
    )
}

main() {
    local tag="${1:?usage: release-attest.sh TAG}"
    [[ "$tag" =~ ^v[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.-]+)?$ ]] || fail "$tag is not a version tag (v1.2.3 or v1.2.3-rc.1)"
    local version="${tag#v}"

    : "${GH_TOKEN:?GH_TOKEN is required}"
    for tool in gh jq docker curl sha256sum composer php; do
        command -v "$tool" >/dev/null 2>&1 || fail "$tool is required"
    done

    work="$(mktemp -d)"
    trap 'rm -rf "$work"' EXIT

    local source_commit
    source_commit="$(git -C "$CI_ROOT" rev-parse HEAD)"
    local image="ghcr.io/${GITHUB_REPOSITORY,,}"
    local reference="$image:$version"

    echo "== Release $tag, commit $source_commit"
    release_json > "$work/release.json" || fail "there is no published release $tag"
    # The release itself says whether it is a pre-release: one can be marked
    # as such although its version carries no suffix.
    local prerelease
    prerelease="$(jq -r '.prerelease' "$work/release.json")"
    case "$prerelease" in
        true | false) ;;
        *) fail "the release $tag does not say whether it is a pre-release" ;;
    esac

    echo "== Waiting for the other workflow runs of the commit"
    wait_for_sibling_runs "$source_commit"

    echo "== Image $reference"
    local digest
    digest="$(docker buildx imagetools inspect "$reference" --format '{{json .Manifest}}' | jq -r '.digest')"
    [ -n "$digest" ] || fail "no digest for $reference"

    echo "== Dependency inventories"
    (cd "$CI_ROOT/upstream/cortendesk" && composer show --locked --no-interaction --format=json) > "$work/composer-all.json"
    (cd "$CI_ROOT/upstream/cortendesk" && composer show --locked --no-dev --no-interaction --format=json) > "$work/composer-runtime.json"
    # -n: both documents come from --slurpfile, there is no standard input.
    jq -n '
        ([$runtime[0].locked[].name] | map({key: ., value: true}) | from_entries) as $runtime_names
        | $all[0].locked
        | map({
            name,
            version,
            scope: (if $runtime_names[.name] then "runtime" else "development" end)
          })
        | sort_by(.name)
    ' --slurpfile all "$work/composer-all.json" --slurpfile runtime "$work/composer-runtime.json" \
        > "$work/php-dependencies.json"
    [ -s "$work/php-dependencies.json" ] || fail "the PHP dependency inventory is empty"
    jq '
        [.packages | to_entries[] | select(.key != "")
            | {
                name: ((.value.name // null) // (.key | split("node_modules/") | last)),
                version: .value.version,
                scope: (if (.value.dev // false) then "development" else "runtime" end),
                optional: (.value.optional // false)
              }]
        | sort_by(.name)
    ' "$CI_ROOT/upstream/cortendesk/webclient/package-lock.json" > "$work/npm-dependencies.json"
    [ -s "$work/npm-dependencies.json" ] || fail "the npm dependency inventory is empty"

    echo "== SBOM of the image for each platform"
    local credentials=()
    [ -f "$HOME/.docker/config.json" ] && credentials=(-v "$HOME/.docker/config.json:/root/.docker/config.json:ro")
    local platform sbom_files=()
    for platform in linux/amd64 linux/arm64; do
        local file="sbom-image-${platform#linux/}.cdx.json"
        # With the default scanners Trivy writes the component inventory only
        # and needs no vulnerability database.
        docker run --rm "${credentials[@]}" -v "$work:/out" "$trivy" \
            image --quiet --platform "$platform" --format cyclonedx \
            --output "/out/$file" "$reference"
        jq -e '.bomFormat == "CycloneDX" and (.components | length > 0)' "$work/$file" >/dev/null \
            || fail "$file is not a CycloneDX document with components"
        sbom_files+=("$file")
    done

    echo "== $info_file"
    local php_dependencies npm_dependencies
    php_dependencies="$(cat "$work/php-dependencies.json")"
    npm_dependencies="$(cat "$work/npm-dependencies.json")"
    jq -n \
        --arg version "$version" --arg tag "$tag" --argjson prerelease "$prerelease" \
        --arg repository "$GITHUB_REPOSITORY" --arg sourceCommit "$source_commit" \
        --arg generatedAt "$(date -u +%Y-%m-%dT%H:%M:%SZ)" \
        --arg image "$reference" --arg imageDigest "$digest" \
        --arg runUrl "${GITHUB_SERVER_URL:-https://github.com}/${GITHUB_REPOSITORY}/actions/runs/${GITHUB_RUN_ID:-}" \
        --arg php "$(php --version | head -n 1)" --arg composer "$(composer --version 2>/dev/null | head -n 1)" \
        --argjson phpDependencies "$php_dependencies" --argjson npmDependencies "$npm_dependencies" \
        --argjson sbom "$(printf '%s\n' "${sbom_files[@]}" | jq -R . | jq -s .)" \
        '{
            schemaVersion: 1,
            product: "MyTel Remote",
            version: $version,
            tag: $tag,
            prerelease: $prerelease,
            repository: $repository,
            sourceCommit: $sourceCommit,
            generatedAt: $generatedAt,
            workflowRunUrl: $runUrl,
            image: {
                reference: $image,
                digest: $imageDigest,
                platforms: ["linux/amd64", "linux/arm64"],
                attestations: "SBOM and build provenance attached to the image in the registry; not signed"
            },
            dependencies: {
                php: { source: "upstream/cortendesk/composer.lock", count: ($phpDependencies | length), packages: $phpDependencies },
                npm: { source: "upstream/cortendesk/webclient/package-lock.json", count: ($npmDependencies | length), packages: $npmDependencies }
            },
            sbom: $sbom,
            signing: "no installer file and no image is code-signed. After the publication, a workflow attaches this file, SHA256SUMS and the two SBOMs, and the four are signed with the OpenPGP key of the project; SIGNING-KEY.asc is among the assets and docs/RELEASE_SIGNING.md says how to verify"
        }' > "$work/$info_file"
    cat "$work/$info_file" | jq '{version, sourceCommit, image, counts: {php: .dependencies.php.count, npm: .dependencies.npm.count}, sbom}'

    echo "== Uploading $info_file and the SBOMs"
    gh release upload "$tag" "$work/$info_file" "${sbom_files[@]/#/$work/}" --clobber

    echo "== $checksums_file for every asset"
    local download="$work/download"
    mkdir -p "$download"
    gh release download "$tag" --dir "$download" --clobber
    # The downloaded bytes must be what GitHub stores for each asset.
    release_json > "$work/release-at-checksums.json"
    jq -r '.assets[] | select(.digest != null) | "\(.digest | sub("^sha256:"; ""))  \(.name)"' \
        "$work/release-at-checksums.json" > "$work/stored-digests"
    if [ -s "$work/stored-digests" ]; then
        (cd "$download" && sha256sum --check --strict "$work/stored-digests") \
            || fail "a downloaded asset differs from the digest GitHub stores"
    else
        echo "GitHub lists no digest for these assets; that comparison is skipped."
    fi
    write_checksums "$download"
    cat "$download/$checksums_file"
    gh release upload "$tag" "$download/$checksums_file" --clobber

    echo "== Verification: download again from the public URLs and check"
    local verify="$work/verify"
    mkdir -p "$verify"
    release_json > "$work/release-after.json"
    while IFS=$'\t' read -r name url; do
        [ -n "$name" ] || continue
        curl --fail --location --silent --show-error --retry 5 --retry-all-errors \
            --output "$verify/$name" "$url" || fail "could not download $name"
    done < <(jq -r '.assets[] | [.name, .browser_download_url] | @tsv' "$work/release-after.json")
    verify_checksums "$verify" || fail "the files downloaded from the public URLs do not match $checksums_file"
    local listed
    listed="$(sed -n "s/^[0-9a-f]\{64\}  //p" "$verify/$checksums_file")"
    while IFS= read -r name; do
        [ "$name" = "$checksums_file" ] && continue
        grep -Fxq -- "$name" <<< "$listed" || fail "$name is not listed in $checksums_file"
    done < <(jq -r '.assets[].name' "$work/release-after.json")
    echo "Verified $(wc -l < "$verify/$checksums_file") asset(s) of $tag."
}

if [[ "${BASH_SOURCE[0]}" == "$0" ]]; then
    main "$@"
fi
