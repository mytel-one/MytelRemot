#!/usr/bin/env bash
# Inspect built MyTel Remote artefacts without running them: size, SHA-256 and which identity
# strings are embedded in their bytes. It never executes or extracts-and-runs anything.
#
# Usage: inspect-artifact.sh [--out FILE] [--label TEXT] [--version X.Y.Z] [--name-optional]
#                            FILE...
#   --out            also write the report to this file
#   --label          name of the artefact group, printed first
#   --version        product version to look for in each file
#   --name-optional  do not fail a file for missing the product name (installers, disk images
#                    and portable executables keep most of their content compressed; inspect
#                    the unpacked program files too)
#
# A file FAILS, and the exit status is 1, when it embeds an identifier of the upstream
# product that a MyTel Remote artefact must not carry, or when it does not embed the product
# name "MyTel Remote". Zip archives (APK, AAB, IPA) are scanned member by member as well. An
# installer, disk image or self-extracting executable is only a container: this script cannot
# see what compression hides in it.
set -euo pipefail

python3 - "$@" <<'PY'
import argparse
import hashlib
import os
import sys
import zipfile

NAME = "MyTel Remote"
# Identifiers of the upstream product that must not be in an artefact.
FORBIDDEN = [
    "com.carriez.flutter_hbb",    # upstream Android application id
    "com.carriez.flutterHbb",     # upstream iOS and macOS bundle identifiers
    "HZF9JMC8YN",                 # upstream Apple developer team
    "admin.rustdesk.com",         # upstream API server
    "OeVuKk5nlHiXp+APNn0Y3pC1Iwpwn44JGqrQCsWqmBw=",  # key of the upstream public server
]
# Identifiers that a MyTel Remote build keeps on purpose (see docs/UPSTREAM_SYNC.md): the
# copyright of the upstream authors, the name of the project it is based on, and identifiers
# that are templates replaced at run time.
KEPT = ["RustDesk", "rustdesk", "carriez", "Purslane"]
ENCODINGS = ["utf-8", "utf-16-le"]


def occurrences(data, needle):
    found = 0
    start = 0
    while True:
        at = data.find(needle, start)
        if at < 0:
            return found
        found += 1
        start = at + 1


def scan(data, needles):
    """[(needle, encoding, count)] for the needles that the data contains."""
    found = []
    for needle in needles:
        for enc in ENCODINGS:
            n = occurrences(data, needle.encode(enc))
            if n:
                found.append((needle, enc, n))
    return found


def summary(entries):
    """'utf-16-le: 3, utf-8: 1 in <first location>' for [(encoding, location, count)]"""
    by_encoding = {}
    for enc, _location, n in entries:
        by_encoding[enc] = by_encoding.get(enc, 0) + n
    return ", ".join("%s: %d" % (enc, n) for enc, n in by_encoding.items()) + " in " + entries[0][1]


def members(path):
    """(label, bytes) of a zip archive, or nothing for other files."""
    if not zipfile.is_zipfile(path):
        return
    with zipfile.ZipFile(path) as archive:
        for info in archive.infolist():
            if not info.is_dir():
                yield "!" + info.filename, archive.read(info)


def main():
    parser = argparse.ArgumentParser(prog="inspect-artifact.sh")
    parser.add_argument("--out")
    parser.add_argument("--label", default="")
    parser.add_argument("--version")
    parser.add_argument("--name-optional", action="store_true")
    parser.add_argument("files", nargs="+")
    args = parser.parse_args()
    wanted = [NAME] + FORBIDDEN + KEPT + ([args.version] if args.version else [])
    lines = ["label: %s" % args.label] if args.label else []
    failures = 0
    for path in args.files:
        with open(path, "rb") as handle:
            data = handle.read()
        digest = hashlib.sha256(data).hexdigest()
        hits = {}  # needle -> [(encoding, location, count)]

        def add(location, chunk):
            for needle, enc, n in scan(chunk, wanted):
                hits.setdefault(needle, []).append((enc, location, n))

        add(os.path.basename(path), data)
        for location, chunk in members(path):
            add(location, chunk)
        name_hits = hits.get(NAME, [])
        version_hits = hits.get(args.version, []) if args.version else []
        bad = [(needle, hits[needle]) for needle in FORBIDDEN if needle in hits]

        lines.append("file: %s  size: %d bytes  sha256: %s" % (os.path.basename(path), len(data), digest))
        lines.append("  product name: " + ("found, " + summary(name_hits) if name_hits else "NOT FOUND"))
        if args.version:
            lines.append("  version %s: " % args.version + ("found, " + summary(version_hits) if version_hits else "not found"))
        lines.append("  forbidden identifiers: " + ("; ".join("%s (%s)" % (needle, summary(entries)) for needle, entries in bad) if bad else "none"))
        lines.append("  upstream identifiers kept on purpose: " + "; ".join(
            "%s (%s)" % (needle, summary(hits[needle])) if needle in hits else "%s (none)" % needle
            for needle in KEPT))
        if bad:
            failures += 1
            lines.append("  result: FAIL (forbidden identifier embedded)")
        elif not name_hits and not args.name_optional:
            failures += 1
            lines.append("  result: FAIL (product name not embedded)")
        else:
            lines.append("  result: pass")
    lines.append("summary: %d file(s), %d failed" % (len(args.files), failures))
    report = "\n".join(lines) + "\n"
    sys.stdout.write(report)
    if args.out:
        with open(args.out, "a", encoding="utf-8") as handle:
            handle.write(report)
    sys.exit(1 if failures else 0)


main()
PY
