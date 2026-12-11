#!/usr/bin/env python3

"""The licence inventory of MyTel Remote.

Reads what the product is built from and under what licence, and holds it
against the allow-list further down (ALLOWED):

  console            upstream/cortendesk/composer.lock
  browser client     upstream/cortendesk/webclient/package-lock.json
  ID and relay       upstream/cortendesk-server/Cargo.lock; the crates.io
  servers            answers are cached under licenses/cache/ so the run is offline
  container images   the FROM lines of the Dockerfiles under docker/ and
                     installer/ and the image: lines of the Compose files,
                     with the licences stated in licenses/images.json
  assets             fonts, icon sets, vendored libraries and graphics of the
                     tree (licenses/assets.json)
  brand marks        branding/ and the copies the console serves

It writes licenses/inventory.json and licenses/INVENTORY.md, and fails when

  - a runtime or build-time component carries no licence statement, or one
    that is not an SPDX expression (unverified);
  - a licence is outside ALLOWED, or is admitted only for a kind of component
    this is not;
  - a curated entry no longer matches the tree: a file, a checksum, a
    copyright line, a lock entry or an image reference moved;
  - a licence text that a runtime component needs is missing under
    licenses/texts/;
  - the committed inventory differs from the regenerated one, unless started
    with --write.

Only what is distributed is gated: the runtime components. Build-time and
development-only components are listed with the verdict they would have, and
do not fail the run: they are not distributed. An unverified runtime component
fails the run unless the owner has acknowledged it in
licenses/acknowledgements.json (empty until then).

The native client has an inventory of its own, scripts/ci/client_licence_inventory.py
(see NATIVE_CLIENT).

Standard library only. The run needs no network, except with:

  --fetch-crates  asks crates.io for the locked crates that are not in the
                  cache, and binds each answer to the checksum in the lock
  --fetch-git     asks the GitHub API for the git dependencies that are not
                  in the cache (the license field of their Cargo.toml at the
                  commit the lock pins, and whether a licence file is there)
"""

from __future__ import annotations

import argparse
import base64
import datetime
import hashlib
import json
import re
import sys
import time
import tomllib
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
LICENCES = ROOT / "licenses"
CONSOLE = ROOT / "upstream" / "cortendesk"
SERVER = ROOT / "upstream" / "cortendesk-server"

PRODUCT = "https://github.com/mytel-one/MytelRemot"
USER_AGENT = "mytel-remote-license-inventory (" + PRODUCT + ")"
CRATES_IO = "https://crates.io/api/v1/crates"
GITHUB_API = "https://api.github.com"

COMPONENTS = ["product", "console", "browser-client", "id-relay-servers", "container-images", "assets", "brand-marks"]
TITLES = {
    "product": "The product",
    "console": "Console (Composer: upstream/cortendesk/composer.lock)",
    "browser-client": "Browser client (npm: upstream/cortendesk/webclient/package-lock.json)",
    "id-relay-servers": "ID and relay servers (Cargo: upstream/cortendesk-server/Cargo.lock)",
    "container-images": "Container images (Dockerfiles and Compose files; licenses/images.json)",
    "assets": "Fonts, icon sets, libraries and graphics in the tree (licenses/assets.json)",
    "brand-marks": "Brand marks (branding/ and the copies the console serves)",
}
# What is distributed is gated. Build-time, development-only and documentation
# components are listed with the verdict they would have, and do not fail the
# run: they are not distributed.
GATED = ("runtime",)
# Said once per section instead of once per row.
SECTION_NOTES = {
    "id-relay-servers": "Every crate of the lock file is a runtime entry: Cargo.lock (format 4) does not mark "
                        "development-only crates, so none is left out of the check. The copyright column is "
                        "\"not stated\" for every crate: neither the lock file nor crates.io states one.",
    "console": "Development-only packages come from the `packages-dev` section of the lock file.",
    "browser-client": "Development-only packages are the ones the lock file marks `dev`.",
    "container-images": "An image is an aggregate: its row states the licence of its principal software, not that "
                        "of every package inside it (docs/LICENSING.md). The product image itself is not listed: "
                        "it carries the licence of this repository. Rows marked \"not on this revision\" are "
                        "declared by a file of another branch; the check compares them with the file once merged.",
}

VERDICTS = {
    "ok": "allowed",
    "note": "allowed-with-note",
    "fail": "not-allowed",
    "unknown": "unverified",
}

# -------------------------------------------------------------------------- policy

# Licences that permit commercial redistribution. A note is printed with every
# component under that licence. A scope limits a licence to kinds of
# component (the "kind" field of the inventory entries).
#
# "Specified" is the list the release gate was specified with. "Added" holds
# permissive licences that the lock files and the images actually contain and
# that the list did not name; each line says what the licence is.
ALLOWED = {
    "MIT": {"listed": "specified"},
    "BSD-2-Clause": {"listed": "specified"},
    "BSD-3-Clause": {"listed": "specified"},
    "BSD-1-Clause": {"listed": "specified"},
    "ISC": {"listed": "specified"},
    "Apache-2.0": {"listed": "specified"},
    "MPL-2.0": {
        "listed": "specified",
        "note": "Weak copyleft. Changes to the covered files must stay under the MPL; "
                "the sources are published, so they are.",
    },
    "LGPL-2.1-or-later": {
        "listed": "specified",
        "note": "Weak copyleft. Used as an unmodified library; relinking with another "
                "version stays possible because the sources are published.",
    },
    "LGPL-3.0": {
        "listed": "specified",
        "note": "Weak copyleft. Used as an unmodified library; relinking with another "
                "version stays possible because the sources are published.",
    },
    "OFL-1.1": {
        "listed": "specified",
        "note": "Fonts. Free to bundle and embed, also commercially. A modified font must "
                "not keep a Reserved Font Name.",
    },
    "CC-BY-4.0": {"listed": "specified", "scope": ("asset",), "note": "Documentation and reference material: attribution required."},
    "CC0-1.0": {"listed": "specified"},
    "Unlicense": {"listed": "specified"},
    "Zlib": {"listed": "specified"},
    "BlueOak-1.0.0": {"listed": "specified"},
    "PHP-3.01": {
        "listed": "specified",
        "note": "PHP. Permissive; the \"PHP\" name must not be used to promote derived products.",
    },
    "Python-2.0": {"listed": "specified"},
    "PostgreSQL": {"listed": "specified"},
    "AGPL-3.0-only": {
        "listed": "specified",
        "note": "The licence of the product and of the upstream trees it is built from.",
    },
    # Added on 2026-12-10: permissive licences the lock files contain that the
    # specified list did not name. Each is a notice licence: commercial
    # redistribution is permitted when the copyright and permission notice
    # travels with the copies.
    "Unicode-3.0": {
        "listed": "added: the Unicode License v3 (ICU4X, unicode-ident, idna)",
        "note": "Permissive. The copyright and permission notice must be with the copies; "
                "the name of a copyright holder must not be used to promote a product.",
    },
    "CDLA-Permissive-2.0": {
        "listed": "added: the Community Data License Agreement, Permissive 2.0 (the certificate data of webpki-roots)",
        "note": "Permissive, for data. Shared with the text of the agreement; it places no "
                "condition on software built with the data.",
    },
}

# Exceptions admitted with a licence (WITH in an SPDX expression).
ALLOWED_EXCEPTIONS = {"LLVM-exception": {"Apache-2.0"}}

# Strong copyleft, admitted for one kind of component only.
#
# An unmodified third-party image that runs as its own service is not linked
# into the product, and MyTel Remote does not redistribute it: the customer's
# engine pulls it from its publisher, who publishes its source. It is not
# admitted for anything inside the product image or a package.
#
# The brand marks are the property of the product's owner, who permits their
# redistribution as part of MyTel Remote and under no other terms
# (branding/LICENSES.md). That is a licence of the owner's own, not a
# third-party risk; anyone else redistributing a modified build must replace
# them.
SCOPED = {
    "GPL-2.0-only": {
        "scope": ("image",),
        "note": "Admitted only as the licence of an unmodified third-party service image "
                "that a Compose file pulls from its publisher. Not admitted for anything "
                "distributed inside the product or linked into it.",
    },
    "LicenseRef-MyTel-Brand": {
        "scope": ("brand-mark",),
        "note": "Brand marks of MyTel.one. Not under the AGPL. Redistributable only as "
                "part of MyTel Remote; anyone redistributing a modified build under another "
                "name must replace them (branding/LICENSES.md).",
    },
}

# Identifiers SPDX has deprecated, with the identifier that replaced them. SPDX
# 2 defined each of these as the "only" variant; the "+" forms are the "or
# later" variants. The inventory shows the spelling the lock file has next to
# the identifier it stands for. "MIT/X11" is an old spelling of MIT; it reads
# as a choice of MIT or X11 here, and the product relies on the MIT licence.
LEGACY = {
    "AGPL-3.0": "AGPL-3.0-only",
    "GPL-1.0": "GPL-1.0-only",
    "GPL-2.0": "GPL-2.0-only",
    "GPL-3.0": "GPL-3.0-only",
    "LGPL-2.0": "LGPL-2.0-only",
    "LGPL-2.1": "LGPL-2.1-only",
    "LGPL-3.0": "LGPL-3.0-only",
    "AGPL-3.0+": "AGPL-3.0-or-later",
    "GPL-2.0+": "GPL-2.0-or-later",
    "GPL-3.0+": "GPL-3.0-or-later",
    "LGPL-2.1+": "LGPL-2.1-or-later",
    "LGPL-3.0+": "LGPL-3.0-or-later",
}

# The licence text at the root of the repository must be the GNU AGPL v3.
AGPL_TITLE = "GNU AFFERO GENERAL PUBLIC LICENSE"
AGPL_VERSION = "Version 3, 19 November 2007"

NATIVE_CLIENT = {
    "name": "Native client (MyTel Remote on RustDesk 1.5.5)",
    "in_this_inventory": False,
    "made_by": "scripts/ci/client_licence_inventory.py",
    "checked_by": "the `Licence inventory of the native clients` job of the `ci` workflow checks",
    "files": ["licenses/native-client.json", "licenses/NATIVE_CLIENT.md"],
    "sources": [
        "Cargo.lock of the applied RustDesk tree (the Rust libraries), kept as a copy under "
        "licenses/native-client/locks/",
        "flutter/pubspec.lock (the Flutter and Dart packages), kept beside it",
        "clients/mytel-remote/patches/ (what MyTel Remote changed, with its dates)",
    ],
    "state": "The findings of that inventory are in docs/LICENSING.md, section 8. The notices to ship are "
             "drafted in THIRD_PARTY_NOTICES.md and docs/CLIENTS.md, section 5.9; they have to be completed "
             "from that inventory, and its findings settled, before any client package is distributed.",
}


class Fail(Exception):
    """A fault that stops the run (not a licence finding)."""


def sha256_file(path: Path) -> str:
    return hashlib.sha256(path.read_bytes()).hexdigest()


def relative(path: Path) -> str:
    return path.relative_to(ROOT).as_posix()


def read_json(path: Path, what: str):
    try:
        return json.loads(path.read_text(encoding="utf-8"))
    except FileNotFoundError:
        raise Fail(f"{relative(path)} is missing ({what})") from None
    except (OSError, ValueError) as exc:
        raise Fail(f"{relative(path)} cannot be read: {exc}") from exc


# ------------------------------------------------------------------- expressions

TOKEN = re.compile(r"\s*(\(|\)|AND\b|OR\b|WITH\b|LicenseRef-[A-Za-z0-9.-]+|[A-Za-z0-9][A-Za-z0-9.+-]*)")
IDENTIFIER = re.compile(r"^(LicenseRef-[A-Za-z0-9.-]+|[A-Za-z0-9][A-Za-z0-9.+-]*)$")


def tokenize(text: str):
    """The tokens of an SPDX expression, or None when the text is not one."""
    tokens, pos = [], 0
    while pos < len(text):
        if not text[pos:].strip():
            break
        found = TOKEN.match(text, pos)
        if not found or found.group(1) is None:
            return None
        tokens.append(found.group(1))
        pos = found.end()
    return tokens


def parse_expression(text):
    """('id', name) | ('with', id, exception) | ('and', a, b) | ('or', a, b), or None.

    AND and OR chain from left to right, as in SPDX; WITH binds to the
    identifier before it. Two licences joined by a slash are a choice.
    """
    if not isinstance(text, str) or not text.strip():
        return None
    text = text.strip()
    # Some manifests quote the whole field: 'Apache-2.0 / MIT'.
    if len(text) > 1 and text[0] == text[-1] and text[0] in "'\"":
        text = text[1:-1].strip()
    # Two licences joined by a slash mean a choice: "MIT/Apache-2.0".
    text = re.sub(r"(?<=[A-Za-z0-9)\]])\s*/\s*(?=[A-Za-z(])", " OR ", text)
    tokens = tokenize(text)
    if tokens is None:
        return None

    def primary(index):
        token = tokens[index]
        if token == "(":
            node, index = chain(index + 1)
            if node is None or index >= len(tokens) or tokens[index] != ")":
                return None, index
            return node, index + 1
        if IDENTIFIER.match(token):
            return ("id", token), index + 1
        return None, index

    def term(index):
        node, index = primary(index)
        if node is None:
            return None, index
        if index < len(tokens) and tokens[index] == "WITH":
            if index + 1 >= len(tokens) or not IDENTIFIER.match(tokens[index + 1]):
                return None, index
            return ("with", node, tokens[index + 1]), index + 2
        return node, index

    def chain(index):
        node, index = term(index)
        if node is None:
            return None, index
        while index < len(tokens) and tokens[index] in ("AND", "OR"):
            operator = tokens[index]
            right, index = term(index + 1)
            if right is None:
                return None, index
            node = (operator.lower(), node, right)
        return node, index

    node, index = chain(0)
    if node is None or index != len(tokens):
        return None
    return node


def result(status: str, relied=None, reasons=None):
    return {"status": status, "relied": relied or [], "reasons": [r for r in (reasons or []) if r]}


def evaluate(node, kind: str):
    """Hold one expression against the policy.

    "relied" names the licences the product relies on: every operand of an
    AND, and the first admitted operand of an OR.
    """
    if node is None:
        return result("unknown", reasons=["no licence statement, or not an SPDX expression"])
    operator = node[0]
    if operator == "id":
        name = node[1]
        identifier = LEGACY.get(name, name)
        rule = ALLOWED.get(identifier) or SCOPED.get(identifier)
        if rule is None:
            return result("fail", reasons=[f"{name} is not on the allow-list"])
        if rule.get("scope") and kind not in rule["scope"]:
            return result("fail", reasons=[
                f"{name} is admitted only for {', '.join(rule['scope'])} components, not for a {kind}"])
        return result("note" if rule.get("note") else "ok", [identifier], [rule.get("note")])

    if operator == "with":
        base, exception = node[1], node[2]
        outcome = evaluate(base, kind)
        if outcome["status"] in ("fail", "unknown"):
            return outcome
        if exception not in ALLOWED_EXCEPTIONS or outcome["relied"][0] not in ALLOWED_EXCEPTIONS[exception]:
            return result("fail", reasons=[f"the exception {exception} is not admitted"])
        outcome["relied"] = [f"{outcome['relied'][0]} WITH {exception}"]
        return outcome

    left, right = evaluate(node[1], kind), evaluate(node[2], kind)
    statuses = {left["status"], right["status"]}
    if operator == "and":
        if "fail" in statuses:
            status = "fail"
        elif "unknown" in statuses:
            status = "unknown"
        else:
            status = "note" if "note" in statuses else "ok"
        return result(status, sorted(set(left["relied"] + right["relied"])), left["reasons"] + right["reasons"])

    # OR is a choice. The product relies on the first admitted operand. An
    # operand that cannot be read makes the whole choice unreadable.
    if "unknown" in statuses:
        return result("unknown", reasons=["an operand of the choice cannot be read: "
                                          + " | ".join(left["reasons"] + right["reasons"])])
    admitted = [part for part in (left, right) if part["status"] in ("ok", "note")]
    if not admitted:
        return result("fail", reasons=left["reasons"] + right["reasons"])
    chosen = next((part for part in admitted if part["status"] == "ok"), admitted[0])
    return result(chosen["status"], chosen["relied"], chosen["reasons"])


def normalised(node):
    """The expression with deprecated identifiers replaced, for display."""
    if node is None:
        return None
    operator = node[0]
    if operator == "id":
        return LEGACY.get(node[1], node[1])
    if operator == "with":
        return f"{normalised(node[1])} WITH {node[2]}"
    return f"({normalised(node[1])} {operator.upper()} {normalised(node[2])})"


# ----------------------------------------------------------------------- fetching

def http_json(url: str):
    request = urllib.request.Request(url, headers={"User-Agent": USER_AGENT, "Accept": "application/json"})
    for attempt in range(5):
        try:
            with urllib.request.urlopen(request, timeout=40) as response:
                return json.loads(response.read().decode("utf-8"))
        except urllib.error.HTTPError as exc:
            if exc.code in (403, 429, 500, 502, 503) and attempt < 4:
                time.sleep(min(int(exc.headers.get("Retry-After") or 5 * (attempt + 1)), 60))
                continue
            raise Fail(f"{url}: HTTP {exc.code}") from exc
        except (urllib.error.URLError, OSError, ValueError) as exc:
            if attempt < 4:
                time.sleep(3 * (attempt + 1))
                continue
            raise Fail(f"{url}: {exc}") from exc


def today() -> str:
    return datetime.datetime.now(datetime.timezone.utc).date().isoformat()


def fetch_crates(needed: dict, cache: dict) -> None:
    """Read crates.io for the locked crates missing from the cache.

    needed maps name@version to the checksum in the lock. Each answer is stored
    with the checksum crates.io states; the check compares it with the lock.
    """
    for key in sorted(needed):
        name, version = key.split("@", 1)
        try:
            answer = http_json(f"{CRATES_IO}/{name}/{version}")["version"]
        except Fail as exc:
            raise Fail(f"crates.io did not answer for {key} ({exc}). The cache keeps what was read; run again.") from exc
        cache["crates"][key] = {
            "license": answer.get("license") or None,
            "checksum": answer.get("checksum"),
            "repository": answer.get("repository") or None,
            "homepage": answer.get("homepage") or None,
            "yanked": bool(answer.get("yanked")),
            "read": today(),
        }
        print(f"crates.io: {key}: {cache['crates'][key]['license']}")
        time.sleep(0.2)  # crates.io asks for a gentle rate


def fetch_git(needed: dict, cache: dict) -> None:
    """Read the GitHub API for the git dependencies missing from the cache.

    needed maps name@version to (owner/repository, commit). The licence is the
    license field of the Cargo.toml at that commit; the licence files at the
    root of that commit are listed beside it.
    """
    for key in sorted(needed):
        repository, commit = needed[key]
        root = f"{GITHUB_API}/repos/{repository}"
        try:
            manifest = http_json(f"{root}/contents/Cargo.toml?ref={commit}")
            entries = http_json(f"{root}/contents/?ref={commit}")
        except Fail as exc:
            raise Fail(f"the GitHub API did not answer for {key} ({exc}). The cache keeps what was read; run again.") from exc
        package = tomllib.loads(base64.b64decode(manifest["content"]).decode("utf-8"))["package"]
        cache["git"][key] = {
            "repository": f"https://github.com/{repository}",
            "commit": commit,
            "license": package.get("license") or None,
            "license-file": package.get("license-file") or None,
            "upstream": package.get("repository") or None,
            "license_files": sorted(
                entry["name"] for entry in entries
                if entry.get("type") == "file" and re.search(r"(?i)licen[cs]e|copying", entry["name"])),
            "read": today(),
        }
        print(f"github: {key}: {cache['git'][key]['license']}")
        time.sleep(0.5)


def write_cache(path: Path, data: dict) -> None:
    for section in ("crates", "git"):
        if section in data:
            data[section] = {key: data[section][key] for key in sorted(data[section])}
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(data, indent=1, ensure_ascii=False) + "\n", encoding="utf-8", newline="\n")


# ------------------------------------------------------------ inventory readers

FIELDS = (
    "component", "kind", "name", "version", "role", "license", "license_source", "relied_on",
    "normalized", "verdict", "would_be", "reasons", "homepage", "source", "copyright",
    "copyright_source", "note",
)


def component(**fields):
    unknown = set(fields) - set(FIELDS) - {"files", "image", "declaration", "evidence", "read", "group", "yanked", "license_files"}
    if unknown:
        raise Fail(f"internal: unknown component fields {sorted(unknown)}")
    record = {field: None for field in FIELDS}
    record["reasons"] = []
    record["role"] = "runtime"
    record.update(fields)
    return record


def read_trees() -> list:
    """The product and the three upstream trees it is built from."""
    records = []

    # The licence at the root is the GNU AGPL v3. It is compared with the text
    # published under licenses/texts/ (the SPDX text): they may differ in
    # whitespace and in the scheme of their addresses, in nothing else.
    license_text = (ROOT / "LICENSE").read_text(encoding="utf-8")
    if AGPL_TITLE not in license_text or AGPL_VERSION not in license_text:
        raise Fail("LICENSE at the root of the repository is not the GNU AGPL v3 text")
    folded = lambda text: re.sub(r"\s+", " ", text.replace("http://", "https://")).strip()  # noqa: E731
    published = LICENCES / "texts" / "AGPL-3.0-only.txt"
    if published.is_file() and folded(license_text) != folded(published.read_text(encoding="utf-8")):
        raise Fail("LICENSE at the root of the repository differs from the AGPL v3 text in licenses/texts/AGPL-3.0-only.txt")
    records.append(component(
        component="product", kind="product", name="MyTel Remote", version="unreleased",
        license="AGPL-3.0-only", license_source="LICENSE at the root of the repository (the GNU AGPL v3 text)",
        homepage=PRODUCT, source=PRODUCT, copyright_source="not stated in the tree",
        note="The brand marks are not covered by it; see the section Brand marks."))

    console = read_json(CONSOLE / "composer.json", "the console's manifest")
    version = (CONSOLE / "VERSION").read_text(encoding="utf-8").strip() if (CONSOLE / "VERSION").is_file() else "not stated"
    records.append(component(
        component="console", kind="tree", name="CortenDesk, the console, as modified by MyTel Remote", version=f"v{version}",
        license=console.get("license"), license_source="upstream/cortendesk/composer.json (license)",
        homepage="https://github.com/marcpope/cortendesk", source="https://github.com/marcpope/cortendesk",
        copyright_source="not stated in the tree (LICENSE and NOTICE carry no copyright line)"))

    package = read_json(CONSOLE / "webclient" / "package.json", "the browser client's manifest")
    records.append(component(
        component="browser-client", kind="tree", name="cortendesk-webclient, the browser client, as modified by MyTel Remote",
        version=package.get("version"), license=package.get("license"),
        license_source="upstream/cortendesk/webclient/package.json (license)",
        homepage="https://github.com/marcpope/cortendesk", source="https://github.com/marcpope/cortendesk",
        copyright_source="not stated in the tree",
        note="The committed build output in public/rdclient is replaced by a build of webclient/ in the image."))

    manifest = tomllib.loads((SERVER / "Cargo.toml").read_text(encoding="utf-8"))["package"]
    records.append(component(
        component="id-relay-servers", kind="tree",
        name="CortenDesk Server (hbbs, hbbr, cortendesk-utils), as modified by MyTel Remote",
        version=manifest["version"], license=manifest.get("license"),
        license_source="upstream/cortendesk-server/Cargo.toml (license)",
        homepage=manifest.get("repository"), source=manifest.get("repository"),
        copyright_source="not stated in the tree. NOTICE and CHANGES.md credit the authors of rustdesk-server",
        note="A fork of rustdesk-server; NOTICE and CHANGES.md state the modifications."))
    return records


def read_composer() -> list:
    lock = read_json(CONSOLE / "composer.lock", "the console's lock file")
    records = []
    for section, role in (("packages", "runtime"), ("packages-dev", "development")):
        for package in lock.get(section, []):
            stated = package.get("license")
            if isinstance(stated, list):  # Composer: a list is a choice
                stated = " OR ".join(stated)
            records.append(component(
                component="console", kind="package", name=package["name"], version=package["version"], role=role,
                license=stated, license_source="composer.lock (license)",
                homepage=package.get("homepage"), source=(package.get("source") or {}).get("url"),
                copyright_source="not stated in the lock file nor by Packagist"))
    return records


def apply_evidence(record: dict, evidence: list, ecosystem: str, identity: str | None, problems: list) -> bool:
    """Use the curated evidence of a package.

    Evidence is bound to the exact package: name, version and, where the lock
    has one, the integrity hash. It gives the licence when the registry states
    none, and the copyright lines where they were read from the package's own
    licence file. A licence it states must be the one the registry states.
    """
    for entry in evidence:
        match = entry["package"]
        if (match["ecosystem"] == ecosystem and match["name"] == record["name"]
                and match["version"] == record["version"] and match.get("identity") == identity):
            if record["license"] is not None and entry.get("license") != record["license"]:
                problems.append(f"{record['name']} {record['version']}: the lock file states {record['license']} and the "
                                f"evidence in licenses/packages.json {entry.get('license')}; read it again")
            if record["license"] is None:
                record["license"] = entry.get("license")
                record["license_source"] = f"{entry['basis']} (licenses/packages.json, read {entry['read']})"
                record["unverified_evidence"] = bool(entry.get("unverified"))
                record["note"] = ("unverified: " if entry.get("unverified") else "licence not stated by the registry: ") + entry["finding"]
            lines = entry.get("copyright") or []
            record["copyright"] = "; ".join(lines) or None
            record["copyright_source"] = entry.get("copyright_source")
            record["evidence"] = entry["evidence"]
            return True
    for entry in evidence:  # evidence read for another version of the same package
        match = entry["package"]
        if match["ecosystem"] == ecosystem and match["name"] == record["name"]:
            problems.append(f"{record['name']} {record['version']}: licenses/packages.json holds evidence read for "
                            f"version {match['version']}, not for this one; read the package again and add an entry")
    return False


def read_npm(evidence: list, problems: list) -> list:
    lock = read_json(CONSOLE / "webclient" / "package-lock.json", "the browser client's lock file")
    records = []
    for key, package in lock.get("packages", {}).items():
        if key == "":  # the browser client itself: read_trees() lists it
            continue
        name = key[key.rfind("node_modules/") + len("node_modules/"):]
        record = component(
            component="browser-client", kind="package", name=name, version=package.get("version"),
            role="development" if package.get("dev") else "runtime",
            license=package.get("license"), license_source="package-lock.json (license)",
            source=package.get("resolved"), copyright_source="not stated in the lock file nor by the npm registry")
        found = apply_evidence(record, evidence, "npm", package.get("integrity"), problems)
        if not record["license"] and not found:
            record["note"] = "no licence statement and no evidence in licenses/packages.json"
        if found and record["copyright"] is None:
            record["copyright_source"] = None
        records.append(record)
    return records


def read_cargo(crates: dict, git: dict, evidence: list, problems: list) -> tuple:
    lock = tomllib.loads((SERVER / "Cargo.lock").read_text(encoding="utf-8"))
    root_name = tomllib.loads((SERVER / "Cargo.toml").read_text(encoding="utf-8"))["package"]["name"]
    records, missing_crates, missing_git = [], {}, {}
    for package in lock["package"]:
        name, version, checksum = package["name"], package["version"], package.get("checksum")
        source = package.get("source") or ""
        if not source and name == root_name:
            continue  # the tree itself: read_trees() lists it
        record = component(
            component="id-relay-servers", kind="package", name=name, version=version, role="runtime",
            copyright_source="not stated in the lock file nor by crates.io")
        key = f"{name}@{version}"
        if source.startswith("registry+"):
            entry = crates.get(key)
            if entry is None or entry.get("checksum") != checksum:
                missing_crates[key] = checksum
                record.update(verdict="unverified", license_source="not read", fault=True,
                              note=f"{key} is not in licenses/cache/crates-io.json for the checksum the lock states",
                              reasons=["not read from crates.io: run with --fetch-crates"])
            else:
                record.update(license=entry.get("license"), homepage=entry.get("homepage"), source=entry.get("repository"),
                              license_source="crates.io, cached in licenses/cache/crates-io.json", yanked=entry.get("yanked"))
                if entry.get("yanked"):
                    record["note"] = "yanked on crates.io"
        elif source.startswith("git+"):
            found = re.fullmatch(r"git\+(https?://github\.com/([^/]+)/([^/?#]+?))(?:\.git)?(?:\?[^#]*)?#([0-9a-f]{40})", source)
            if not found:
                raise Fail(f"Cargo.lock: cannot read the git source of {name}: {source}")
            repository, commit = f"{found.group(2)}/{found.group(3)}", found.group(4)
            entry = git.get(key)
            if entry is None or entry.get("commit") != commit:
                missing_git[key] = (repository, commit)
                record.update(verdict="unverified", license_source="not read", fault=True, source=f"https://github.com/{repository}",
                              note=f"{key} at commit {commit} is not in licenses/cache/git-sources.json",
                              reasons=["not read from the GitHub API: run with --fetch-git"])
            else:
                record.update(license=entry.get("license"), source=f"https://github.com/{repository}", homepage=entry.get("upstream"),
                              license_source=f"Cargo.toml (license) at commit {commit[:12]}, cached in licenses/cache/git-sources.json",
                              license_files=entry.get("license_files"))
                if entry.get("license") is None:
                    record["note"] = "no license field in the Cargo.toml at the pinned commit"
        else:  # a path dependency: the submodule libs/hbb_common
            apply_evidence(record, evidence, "cargo-path", None, problems)
            check_pin(record, evidence, problems)
        records.append(record)
    return records, missing_crates, missing_git


def check_pin(record: dict, evidence: list, problems: list) -> None:
    """The evidence of a path crate is read at a commit. When a Dockerfile on
    this revision fetches that crate at a commit, both must be the same."""
    for entry in evidence:
        pin = entry.get("pinned_in")
        if not pin or entry["package"]["name"] != record["name"]:
            continue
        path = ROOT / pin["file"]
        if not path.is_file():
            continue
        found = re.search(re.escape(pin["pattern"]) + r"([0-9a-f]{7,40})", path.read_text(encoding="utf-8"))
        if not found or not pin["value"].startswith(found.group(1)):
            problems.append(f"{record['name']}: {pin['file']} fetches it at a commit other than the one its evidence "
                            f"in licenses/packages.json was read at ({pin['value'][:12]}); read it again")


# ----------------------------------------------------------------------- images

IMAGE_IN_COMPOSE = re.compile(r"^\s*(?:-\s*)?image:\s*(.+?)\s*$")


def docker_references(path: Path):
    """[(image, line)] of a Dockerfile: every FROM and every COPY --from=<image>."""
    joined, buffer = [], ""
    for number, line in enumerate(path.read_text(encoding="utf-8").split("\n"), 1):
        buffer += line
        if buffer.rstrip().endswith("\\"):
            buffer = buffer.rstrip()[:-1] + " "
            continue
        joined.append((number, buffer))
        buffer = ""
    defaults, stages, found = {}, set(), []
    for number, line in joined:
        statement = re.sub(r"\s+", " ", line.split("#", 1)[0]).strip()
        words = statement.split(" ")
        if not statement:
            continue
        if words[0].upper() == "ARG" and len(words) > 1 and "=" in words[1]:
            name, _, value = words[1].partition("=")
            defaults[name] = value.strip('"')
        elif words[0].upper() == "FROM":
            if len(words) > 3 and words[-2].upper() == "AS":
                stages.add(words[-1])
            reference = " ".join(words[1:-2] if len(words) > 3 and words[-2].upper() == "AS" else words[1:])
            reference = re.sub(r"^--platform=\S+\s+", "", reference, flags=re.I)
            # A later stage can be built FROM an earlier one by name.
            found.extend(item for item in resolve(reference, defaults, number) if item[0] not in stages)
        elif words[0].upper() == "COPY":
            for word in words[1:]:
                if word.startswith("--from=") and word[7:] not in stages and not word[7:].isdigit():
                    found.extend(resolve(word[7:], defaults, number))
    return found


def resolve(reference: str, defaults: dict, number: int):
    reference = reference.strip().strip("'\"")
    found = re.fullmatch(r"\$\{?(\w+)\}?", reference)
    if found:  # FROM $NAME or FROM ${NAME}: the ARG before it names the image
        reference = defaults.get(found.group(1))
        if reference is None:
            return []  # an ARG without a default: the build supplies it
    return [(reference, number)]


def compose_references(path: Path):
    """[(image, line)] of the image: lines of a Compose file. Read line by line:
    the files use YAML tags (for example !override) that no plain reader takes,
    and an image reference never spans lines."""
    found = []
    for number, line in enumerate(path.read_text(encoding="utf-8").split("\n"), 1):
        match = IMAGE_IN_COMPOSE.match(line)
        if not match:
            continue
        reference = match.group(1).strip().strip("'\"")
        if reference.startswith("${"):
            # ${NAME:-default}: the default is what runs without a .env
            reference = re.sub(r"^\$\{\w+:-?([^}]*)\}$", r"\1", reference)
        if "/" in reference or ":" in reference:
            found.append((reference, number))
    return found


def read_images(curated: dict, problems: list, notices: list) -> list:
    """Images referenced by the tree, and the curated entries behind them."""
    referenced = {}  # image -> {file: [lines]}
    for folder in ("docker", "installer"):
        base = ROOT / folder
        if not base.is_dir():
            continue
        for path in sorted(base.rglob("*")):
            if not path.is_file():
                continue
            if path.name.startswith("Dockerfile") and not path.name.endswith(".dockerignore"):
                found = docker_references(path)
            elif re.fullmatch(r"compose[\w.-]*\.ya?ml", path.name):
                found = compose_references(path)
            else:
                continue
            for image, number in found:
                referenced.setdefault(image, {}).setdefault(relative(path), []).append(number)

    entries = {entry["image"]: entry for entry in curated["images"]}
    pending = curated.get("pending_from", "another branch")
    records = []
    for image, files in sorted(referenced.items()):
        entry = entries.get(image)
        if entry is None and re.search(r"(^|/)mytel-remote(:|@)", image):
            entry = {  # the product image: the licence of this repository
                "software": "MyTel Remote image", "license": "AGPL-3.0-only",
                "license_source": "LICENSE at the root of the repository; the image declares org.opencontainers.image.licenses",
                "source": PRODUCT, "copyright_source": "not stated in the tree", "kind": "image-product",
                "declarations": [{"file": file, "role": "runtime"} for file in files]}
        for file in files:
            if entry is None:
                records.append(component(
                    component="container-images", kind="image", name=image, version=image, role="unknown",
                    note=f"referenced in {file} and has no entry in licenses/images.json", image=image))
                continue
            declaration = next((item for item in entry["declarations"] if item["file"] == file), None)
            if declaration is None:
                records.append(component(
                    component="container-images", kind="image", name=image, version=image, role="unknown",
                    note=f"referenced in {file}, which is not among its declarations in licenses/images.json", image=image))
                continue
            records.append(image_record(image, entry, declaration, True, problems, pending))
    for entry in curated["images"]:  # an entry whose file is not on this revision
        for declaration in entry["declarations"]:
            file = declaration["file"]
            if (ROOT / file).is_file():
                continue
            records.append(image_record(entry["image"], entry, declaration, False, notices, pending))
    return records


def image_record(image: str, entry: dict, declaration: dict, on_this_revision: bool, messages: list, pending_from: str) -> dict:
    file = declaration["file"]
    record = component(
        component="container-images", kind=entry.get("kind", "image"), name=entry["software"],
        version=entry.get("version") or image, role=declaration["role"], license=entry["license"],
        license_source=entry["license_source"], homepage=entry.get("homepage"), source=entry.get("source"),
        copyright=entry.get("copyright"), copyright_source=entry.get("copyright_source"), note=entry.get("note"))
    record.update(image=image, declaration={"file": file, "on_this_revision": on_this_revision},
                  evidence=entry.get("evidence", []), read=entry.get("read"))
    if not on_this_revision:
        record["note"] = " ".join(part for part in (record["note"], (
            f"Declared in {file} on another branch ({pending_from}); that file is not on this revision. "
            "The check compares the entry with the file as soon as it is merged.")) if part)
        messages.append(f"{image}: declared in {file}, which is not on this revision")
    return record


# ----------------------------------------------------------------------- assets

def read_assets(curated: list, problems: list) -> list:
    records = []
    for entry in curated:
        copyright_lines = entry.get("copyright") or []
        record = component(
            component=entry["component"],
            kind="brand-mark" if entry["component"] == "brand-marks" else entry.get("kind", "asset"),
            name=entry["name"], version=entry.get("version"),
            role=entry["role"], license=entry["license"], license_source=entry["license_source"],
            homepage=entry.get("homepage"), source=entry.get("source"),
            copyright="; ".join(line["text"] for line in copyright_lines) or None,
            copyright_source="; ".join(line["source"] for line in copyright_lines) or "not stated in the tree",
            note=entry.get("note"))
        record["group"] = entry["group"]
        files = {}
        # Brand marks are the owner's own files: listed, not bound to a hash.
        for pattern in entry.get("files_glob", []):
            for path in sorted(ROOT.glob(pattern)):
                if path.is_file():
                    files[relative(path)] = None
        # Third-party files are bound to the hash of the file that was verified.
        for path, digest in sorted(entry.get("files", {}).items()):
            full = ROOT / path
            if not full.is_file():
                problems.append(f"{entry['name']}: {path} is missing from the tree; re-verify and update licenses/assets.json")
                continue
            observed = sha256_file(full)
            if observed != digest:
                problems.append(f"{entry['name']}: {path} changed (sha256 {observed} in the tree, {digest} in "
                                "licenses/assets.json); verify the new file and update the entry")
            files[path] = digest
        record["files"] = files
        if not files:
            problems.append(f"{entry['name']}: no file of the tree matches its entry in licenses/assets.json")
        # The copyright line is read from the tree, never written by hand.
        for line in copyright_lines:
            source = ROOT / line["source"]
            if not source.is_file():
                problems.append(f"{entry['name']}: {line['source']} is not a file of the tree")
            elif line["text"] not in source.read_text(encoding="utf-8", errors="replace"):
                problems.append(f"{entry['name']}: \"{line['text']}\" is not in {line['source']}")
        records.append(record)
    return records


# ------------------------------------------------------------------------ verdicts

def judge(records: list, acknowledged: dict, problems: list, notices: list) -> None:
    """Give every component its verdict, and collect what fails the run."""
    for record in records:
        if record["role"] == "unknown":
            record["verdict"] = "unverified"
            problems.append(f"container image {record.get('image')}: {record['note']}. "
                            "Verify its licence and add it to licenses/images.json.")
            record["reasons"] = [record["note"]]
            continue
        outcome = evaluate(parse_expression(record["license"]), record["kind"])
        record["normalized"] = normalised(parse_expression(record["license"]))
        record["relied_on"] = outcome["relied"]
        record["reasons"] = outcome["reasons"]
        record["verdict"] = VERDICTS[outcome["status"]]
        if record["role"] not in GATED:
            record["would_be"] = record["verdict"]
            record["verdict"] = "not-distributed"
            if record["would_be"] in ("not-allowed", "unverified"):
                notices.append(f"{record['name']} {record['version']}: {record['role']}, not distributed; "
                               f"its verdict would be {record['would_be']}: {record['reasons'][0]}")
            continue
        if record["verdict"] == "unverified":
            if record.get("fault"):
                continue  # main() already named the lock entry that could not be read
            decision = acknowledged_for(record, acknowledged)
            if decision:
                record["verdict"] = "acknowledged-unverified"
                record["acknowledged"] = decision
                notices.append(f"{record['name']} {record['version']}: unverified, acknowledged by {decision['approved_by']} "
                               f"until {decision['expires']}")
            else:
                problems.append(f"{record['component']}: {record['name']} {record['version']} is unverified: "
                                f"{record['reasons'][0]}. {record.get('note') or ''}")
        elif record["verdict"] == "not-allowed":
            problems.append(f"{record['component']}: {record['name']} {record['version']}: "
                            f"{record['license']}: {record['reasons'][0]}")


def acknowledged_for(record: dict, acknowledged: dict):
    """The owner's acknowledgement of an unverified component, if one is in force.

    It is bound to the name and the version, names who approved it and why,
    and ends on its expiry date.
    """
    day = today()
    for entry in acknowledged.get("unverified", []):
        if (entry["name"] == record["name"] and entry["version"] == record["version"]
                and entry.get("approved_by") and entry.get("reason") and entry["date"] <= day <= entry["expires"]):
            return entry
    return None


# ------------------------------------------------------------------------ texts

def needed_texts(records: list) -> set:
    """The licences a runtime component relies on: the ones a release must bundle.
    "X WITH exception" needs the text of X and that of the exception."""
    needed = set()
    for record in records:
        if record["role"] in GATED and record["verdict"] in ("allowed", "allowed-with-note"):
            for licence in record["relied_on"]:
                needed.update(licence.split(" WITH "))
    return needed


def check_texts(records: list, problems: list, notices: list) -> list:
    """Every licence a runtime component relies on has its text under licenses/texts/."""
    needed = needed_texts(records)
    folder = LICENCES / "texts"
    present = sorted(path.name[:-4] for path in folder.glob("*.txt")) if folder.is_dir() else []
    for identifier in sorted(needed):
        path = folder / f"{identifier}.txt"
        if not path.is_file() or not path.stat().st_size:
            problems.append(f"licence text missing: licenses/texts/{identifier}.txt (relied on by a runtime component)")
    for identifier in present:
        if identifier not in needed:
            notices.append(f"licenses/texts/{identifier}.txt: no runtime component relies on it in this revision")
    return sorted(needed)


# ------------------------------------------------------------------------ output

def summary(records: list) -> dict:
    per_component, verdicts = {}, {}
    for record in records:
        counted = per_component.setdefault(record["component"], {"by_role": {}, "by_verdict": {}, "licences": {}, "relied_on": {}})
        counted["by_role"][record["role"]] = counted["by_role"].get(record["role"], 0) + 1
        counted["by_verdict"][record["verdict"]] = counted["by_verdict"].get(record["verdict"], 0) + 1
        if record["role"] in GATED:
            stated = record["license"] or "(none)"
            counted["licences"][stated] = counted["licences"].get(stated, 0) + 1
            for identifier in record["relied_on"]:
                counted["relied_on"][identifier] = counted["relied_on"].get(identifier, 0) + 1
        verdicts[record["verdict"]] = verdicts.get(record["verdict"], 0) + 1
    return {
        "components": {name: per_component[name] for name in COMPONENTS if name in per_component},
        "verdicts": dict(sorted(verdicts.items())),
    }


def build_inventory(records: list, problems: list, notices: list, texts: list) -> dict:
    keys = FIELDS + ("yanked", "license_files", "files", "image", "declaration", "evidence", "read", "group",
                     "acknowledged", "unverified_evidence", "fault")
    return {
        "schema": 1,
        "generator": "scripts/ci/license_inventory.py (run by scripts/ci/license-inventory.sh)",
        "product": {"name": "MyTel Remote", "license": "AGPL-3.0-only", "source": PRODUCT},
        "policy": {
            "allowed": ALLOWED,
            "admitted_with_scope": SCOPED,
            "admitted_exceptions": {name: sorted(licences) for name, licences in ALLOWED_EXCEPTIONS.items()},
            "deprecated_identifiers": LEGACY,
            "gated_roles": list(GATED),
            "rule": "A runtime component fails the run when its licence is unverified or not admitted. "
                    "Build-time, development-only and documentation components are listed with the verdict "
                    "they would have and are not gated: they are not distributed.",
        },
        "summary": summary(records),
        "problems": problems,
        "notices": notices,
        "native_client": NATIVE_CLIENT,
        "licence_texts": texts,
        "components": [{key: record[key] for key in keys if record.get(key) is not None} for record in records],
    }


def cell(value) -> str:
    if value is None or value == []:
        return "—"
    if isinstance(value, list):
        value = "; ".join(str(item) for item in value)
    return str(value).replace("|", "\\|").replace("\n", " ")


def shorten(url) -> str:
    return url if not url or url.startswith(("http://", "https://")) else url


def table(header: list, rows: list) -> str:
    lines = ["| " + " | ".join(header) + " |", "| " + " | ".join("---" for _ in header) + " |"]
    lines.extend("| " + " | ".join(cell(column) for column in row) + " |" for row in rows)
    return "\n".join(lines)


def render_markdown(inventory: dict) -> str:
    records = inventory["components"]
    out = [
        "# Licence inventory",
        "",
        "Generated by `scripts/ci/license-inventory.sh` from the lock files, the Dockerfiles and Compose files",
        "and the asset folders; do not edit. Regenerate with `--write` and commit the result. The check fails when",
        "this file or `inventory.json` differs from what the tree produces. Policy and obligations: `docs/LICENSING.md`.",
        "",
        "## Result",
        "",
    ]
    if problems_ok(inventory):
        out.append("Every runtime component on this revision carries a licence that is verified and admitted.")
    else:
        out.extend([
            f"The check **fails** on this revision with {len(inventory['problems'])} finding(s):",
            "",
        ])
        out.extend(f"- {problem}" for problem in inventory["problems"])
        out.append("")
    if inventory["notices"]:
        out.extend(["Notes (none of these fails the run):", ""])
        out.extend(f"- {notice}" for notice in inventory["notices"])
        out.append("")
    out.extend([
        "Verdicts: " + ", ".join(f"{count} {name}" for name, count in inventory["summary"]["verdicts"].items()) + ".",
        "",
        "## Policy",
        "",
        "| Licence | On the list | Note |",
        "| --- | --- | --- |",
    ])
    for identifier, rule in inventory["policy"]["allowed"].items():
        out.append(f"| `{identifier}` | {rule['listed']} | {cell(rule.get('note'))} |")
    for identifier, rule in inventory["policy"]["admitted_with_scope"].items():
        out.append(f"| `{identifier}` | only for {', '.join(rule['scope'])} components | {cell(rule.get('note'))} |")
    out.extend([
        f"| `{name}` | exception of {', '.join(licences)} | |" for name, licences in inventory["policy"]["admitted_exceptions"].items()
    ])
    out.extend([
        "",
        "Anything else fails the check: an identifier outside this table, a licence the registry does not state,",
        "a string that is not an SPDX expression, \"proprietary\" or \"UNLICENSED\". Only runtime components are",
        "gated. Build-time and development-only components are listed with the verdict they would have",
        "(`would be`): they are not distributed and do not fail the run. An unverified runtime component fails the",
        "run until the owner acknowledges it in `licenses/acknowledgements.json` (name, version, reason, approver,",
        "date of expiry) or it is replaced.",
        "",
        "Deprecated SPDX spellings read as their replacement: "
        + ", ".join(f"`{old}` is `{new}`" for old, new in inventory["policy"]["deprecated_identifiers"].items()) + ".",
        "",
        "Copyright: a lock file and a registry state no copyright line; \"not stated\" means exactly that and is",
        "not a guess. A line is written only where a file of the tree or a named source carries it.",
        "",
    ])

    for name in COMPONENTS:
        group = [record for record in records if record["component"] == name]
        if not group:
            continue
        out.extend([f"## {TITLES[name]}", ""])
        if name in SECTION_NOTES:
            out.extend([SECTION_NOTES[name], ""])
        rows = []
        for record in group:
            verdict = record["verdict"]
            if verdict == "not-distributed":
                verdict += f" (would be {record['would_be']})"
            title = record.get("name")
            if record.get("declaration") and not record["declaration"]["on_this_revision"]:
                title += f" (declared in {record['declaration']['file']}, not on this revision)"
            rows.append([
                title, record.get("version"),
                f"`{record['license']}`" if record.get("license") else "none stated",
                " | ".join(record.get("relied_on") or []) or "—",
                record.get("role"), verdict,
                cell(record["copyright"]) if record.get("copyright") else (
                    "not stated in the tree" if record.get("component") in ("assets", "brand-marks", "container-images", "product")
                    or record.get("kind") == "tree" else "not stated"),
                cell(shorten(record.get("source") or record.get("homepage"))),
            ])
        out.append(table(["Name", "Version", "Licence as stated", "Relied on", "Role", "Verdict", "Copyright", "Source"], rows))
        counted = inventory["summary"]["components"].get(name, {})
        if counted.get("licences"):
            out.extend(["", "Licences of the runtime entries, as stated: "
                        + ", ".join(f"`{licence}` {count}" for licence, count in sorted(counted["licences"].items(), key=lambda item: (-item[1], item[0]))) + "."])
        if counted.get("relied_on"):
            out.extend(["", "Relied on: "
                        + ", ".join(f"`{licence}` {count}" for licence, count in sorted(counted["relied_on"].items(), key=lambda item: (-item[1], item[0]))) + "."])
        out.append("")

    native = inventory["native_client"]
    out.extend([
        f"## {native['name']}",
        "",
        f"**Not in this inventory.** Its lists are made by `{native['made_by']}` into `{native['files'][0]}` and "
        f"`{native['files'][1]}`, which {native['checked_by']}. That inventory holds the client against the "
        "allow-list above, and reads:",
    ])
    out.extend(f"- {source}" for source in native["sources"])
    out.extend(["", native["state"], "", "## Licence texts", "",
                "Every licence a runtime component relies on has its full text under `licenses/texts/`,",
                "so that a release can bundle them:", ""])
    out.extend(f"- `licenses/texts/{identifier}.txt`" for identifier in inventory["licence_texts"])
    out.extend([
        "",
        "The SPDX texts were taken from the `text/` folder of `spdx/license-list-data` on 2026-12-10; the text of "
        "the brand terms is `branding/LICENSES.md`.",
        "",
    ])
    return "\n".join(out)


def problems_ok(inventory: dict) -> bool:
    return not inventory["problems"]


def dump_json(data: dict) -> str:
    return json.dumps(data, indent=1, ensure_ascii=False) + "\n"


# ------------------------------------------------------------------------- main

def main() -> int:
    parser = argparse.ArgumentParser(description="the licence inventory of MyTel Remote")
    parser.add_argument("--write", action="store_true", help="write licenses/inventory.json and licenses/INVENTORY.md")
    parser.add_argument("--fetch-crates", action="store_true", help="read crates.io for the crates missing from the cache")
    parser.add_argument("--fetch-git", action="store_true", help="read the GitHub API for the git dependencies missing from the cache")
    args = parser.parse_args()

    problems, notices = [], []
    try:
        crates_file = LICENCES / "cache" / "crates-io.json"
        git_file = LICENCES / "cache" / "git-sources.json"
        crates = read_json(crates_file, "crates.io cache; start with --fetch-crates") if crates_file.is_file() else {"crates": {}}
        git = read_json(git_file, "git sources cache; start with --fetch-git") if git_file.is_file() else {"git": {}}
        curated_images = read_json(LICENCES / "images.json", "image licences")
        curated_assets = read_json(LICENCES / "assets.json", "asset licences")["assets"]
        evidence = read_json(LICENCES / "packages.json", "evidence for packages whose registry states no licence")["packages"]
        acknowledged = read_json(LICENCES / "acknowledgements.json", "the acknowledgements of unverified licences")

        records, missing_crates, missing_git = read_cargo(crates.get("crates", {}), git.get("git", {}), evidence, problems)
        fetched = False
        if args.fetch_crates and missing_crates:
            fetch_crates(missing_crates, crates)
            fetched = True
        if args.fetch_git and missing_git:
            fetch_git(missing_git, git)
            fetched = True
        if fetched:
            write_cache(crates_file, crates)
            write_cache(git_file, git)
            print("The cache was written. Run without the fetch options to check.")
            return 0

        records = (read_trees() + read_composer() + read_npm(evidence, problems) + records
                   + read_images(curated_images, problems, notices) + read_assets(curated_assets, problems))
        for key in sorted(missing_crates):
            problems.append(f"crates.io: {key} is not in licenses/cache/crates-io.json for the checksum the lock states; run with --fetch-crates")
        for key in sorted(missing_git):
            problems.append(f"git dependency: {key} is not in licenses/cache/git-sources.json; run with --fetch-git")

        judge(records, acknowledged, problems, notices)
        texts = check_texts(records, problems, notices)
        inventory = build_inventory(records, problems, notices, texts)
        outputs = {"inventory.json": dump_json(inventory), "INVENTORY.md": render_markdown(inventory)}

        if args.write:
            for name, text in outputs.items():
                (LICENCES / name).write_text(text, encoding="utf-8", newline="\n")
            print(f"Written: licenses/inventory.json ({len(records)} components) and licenses/INVENTORY.md.")
        else:
            for name, text in outputs.items():
                path = LICENCES / name
                if not path.is_file():
                    problems.append(f"licenses/{name} is missing: run with --write and commit it")
                elif path.read_text(encoding="utf-8") != text:
                    problems.append(f"licenses/{name} is stale: it differs from what this tree produces. "
                                    "Run with --write, review the difference and commit it")
    except Fail as exc:
        print(f"license-inventory: {exc}", file=sys.stderr)
        return 2

    print(f"Licence inventory: {len(inventory['components'])} components.")
    for name, counted in inventory["summary"]["components"].items():
        print(f"  {name}: " + ", ".join(f"{role} {count}" for role, count in sorted(counted["by_role"].items()))
              + "; " + ", ".join(f"{verdict} {count}" for verdict, count in sorted(counted["by_verdict"].items())))
    for notice in notices:
        print(f"note: {notice}")
    if problems:
        print(f"FAILED: {len(problems)} finding(s).", file=sys.stderr)
        for problem in problems:
            print(f"  - {problem}", file=sys.stderr)
        return 1
    print("OK: every runtime component carries a licence that is verified and admitted.")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (OSError, KeyError, ValueError, TypeError) as exc:  # a file that does not have the expected shape
        print(f"license-inventory: cannot read the inputs: {type(exc).__name__}: {exc}", file=sys.stderr)
        sys.exit(2)
