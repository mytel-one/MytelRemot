#!/usr/bin/env bash
# Copy an already published multi-arch image to a second registry, by digest.
# This is how the image reaches the commercial registry (see image.yml).
#
#   TAGS=<list> scripts/ci/image-promote.sh SOURCE DESTINATION
#
# TAGS is the tag list that docker/metadata-action produced for the source
# image, one "image:tag" per line. SOURCE is the source image name without a
# tag; DESTINATION is the image name on the second registry.
#
# Nothing is built. The manifest list that is already in the source registry
# is pushed as it is, so every tag on the destination has the digest of the
# source, attestations included. The script fails when a destination tag does
# not resolve to that digest or has no SBOM or provenance attestation.
# Needs docker with buildx, and jq.
set -euo pipefail

source_name="${1:?usage: TAGS=<list> image-promote.sh SOURCE DESTINATION}"
destination="${2:?usage: TAGS=<list> image-promote.sh SOURCE DESTINATION}"
: "${TAGS:?TAGS is required}"

for tool in docker jq; do
    command -v "$tool" >/dev/null 2>&1 || {
        echo "error: $tool is required" >&2
        exit 2
    }
done

manifest_digest() {
    docker buildx imagetools inspect "$1" --format '{{json .Manifest}}' | jq -r .digest
}

tags=()
while IFS= read -r line; do
    [ -n "$line" ] || continue
    [ "${line%:*}" = "$source_name" ] || {
        echo "error: $line does not belong to $source_name" >&2
        exit 1
    }
    tags+=("${line##*:}")
done <<< "$TAGS"
if [ "${#tags[@]}" -eq 0 ]; then
    echo "error: TAGS names no tag" >&2
    exit 1
fi

# The digest is resolved once, so every destination tag gets the same image
# even if the source tag is moved in between.
if ! digest="$(manifest_digest "$source_name:${tags[0]}")"; then
    echo "error: no image for $source_name:${tags[0]}" >&2
    exit 1
fi
if [[ ! "$digest" =~ ^sha256:[0-9a-f]{64}$ ]]; then
    echo "error: no digest for $source_name:${tags[0]}" >&2
    exit 1
fi

arguments=()
targets=()
for tag in "${tags[@]}"; do
    arguments+=(--tag "$destination:$tag")
    targets+=("$destination:$tag")
done
docker buildx imagetools create "${arguments[@]}" "$source_name@$digest"

failed=0
for tag in "${tags[@]}"; do
    reference="$destination:$tag"
    published="$(manifest_digest "$reference")"
    if [ "$published" != "$digest" ]; then
        echo "error: $reference has digest $published, expected $digest" >&2
        failed=1
    fi
    for attestation in SBOM Provenance; do
        if ! docker buildx imagetools inspect "$reference" --format "{{json .$attestation}}" \
            | jq -e 'type == "object" and length > 0' >/dev/null; then
            echo "error: $reference has no $attestation attestation" >&2
            failed=1
        fi
    done
done
if [ "$failed" -ne 0 ]; then
    exit 1
fi

echo "Copied $source_name@$digest to:"
printf '  %s\n' "${targets[@]}"
if [ -n "${GITHUB_STEP_SUMMARY:-}" ]; then
    {
        echo "### Commercial registry"
        echo
        echo '```'
        echo "$destination@$digest"
        echo '```'
    } >> "$GITHUB_STEP_SUMMARY"
fi
