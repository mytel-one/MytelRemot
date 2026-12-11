#!/usr/bin/env python3

"""The licence inventory of the native client of MyTel Remote.

The native client is RustDesk 1.5.5 with the patch series of
clients/mytel-remote/patches/ applied (clients/mytel-remote/apply.sh). The
product inventory (license_inventory.py) lists the console, the browser
client, the servers, the images and the assets. This one lists what the client
is built from, and holds it against the same allow-list (ALLOWED in
license_inventory.py): nothing is added here for the client.

  Rust libraries     Cargo.lock of the applied tree
  Flutter and Dart   flutter/pubspec.lock of the applied tree
  packages

The RustDesk tree is not in this repository, only the patch series, so the two
lock files are kept as copies under licenses/native-client/locks/. They are
taken from an applied tree (--tree DIR --write) and are what every other run
reads. The output records the identity of the tree they came from: the two
commits apply.sh pins, the SHA-256 of every patch of the series and of the two
lock files. A changed pin, a changed patch or a changed lock changes the
output, so the check fails until the copies are taken again.

One line of the copy of Cargo.lock is normalised. apply.sh rewrites the
version of its workspace member rustdesk-portable-packer to the product
version (its step 5); the copy keeps the version of the upstream tree there,
so that the identity of the dependency list does not change with every
release. Line ends are LF.

It writes licenses/native-client.json and licenses/NATIVE_CLIENT.md.

For every Rust crate: name, version, source, the licence as stated, and a
verdict by the allow-list of the product inventory.

  crates.io          the licence crates.io states for the version, cached in
                     licenses/cache/native-client/crates-io.json and bound to
                     the checksum in the lock, as the product inventory binds it
  git dependencies   the license field of the Cargo.toml at the commit the lock
                     pins, and the licence files of that repository, cached in
                     git-sources.json and bound to that commit
  the tree's own     no source in the lock: a library of the RustDesk tree
  crates             itself (a workspace member or a path dependency). It is
                     the product's own code under the AGPL, the LICENCE of the
                     tree; what it states in its own manifest is read from the
                     tree at take time and kept in path-crates.json

A licence outside the allow-list is a finding for the owner, with the licence
family named. So are: no licence statement, a string that is not an SPDX
expression, and every copyleft licence, admitted or not.

The Dart packages are listed with the licence pub.dev shows on the page of the
version (the git ones: the license field of their pubspec.yaml at the pinned
commit, and the licence files of the repository). They stay unverified until
read by hand: pub.dev shows what it detected in the licence file of the
archive, which is not a statement of the package's manifest. They are reported
and never fail the run.

The check (the default, or --check) regenerates the two files from the
committed lock copies and the caches, without a network, and exits 1 when a
file is missing or differs. It does not fail on a finding: those are the
owner's decisions (docs/LICENSING.md, section 6). --gate exits 1 on a finding
a release must not ship with: a crate outside the allow-list, or one whose
licence is unverified and not acknowledged by the owner in
licenses/acknowledgements.json. Exit 2 when an input cannot be read, or when
an entry of a lock has no cached answer.

With --tree DIR and without --write, an applied tree is compared with what is
committed: its two lock files with the copies, and what the crates of the tree
state about their licence with path-crates.json. A build whose tree differs
has no inventory.

The run needs no network, except with:

  --fetch-crates    asks crates.io for the locked crates that are not in the
                    cache, and binds each answer to the checksum in the lock
  --fetch-pub       asks pub.dev for the hosted packages that are not in the
                    cache, and binds each answer to the archive checksum in
                    the lock
  --git-requests    prints, as a JSON list, the GitHub API requests still open
                    for the git dependencies. The script holds no token and
                    makes no request to GitHub.
  --git-answers     reads the answers from standard input, one JSON object
                    that maps each request to its response (gh api <request>),
                    and keeps them in the cache

Not covered, and said so in the output: the Flutter engine binaries and the
custom engine of the Windows x64 build; the Flutter SDK and the Dart SDK; the
platform SDKs and the Gradle and CocoaPods dependencies; the C and C++
libraries built from the vcpkg manifest the workflows pin; the prebuilt
libraries some crates link or download; which crate ends up in the package of
which platform (the lock is the union of them all); copyright lines.

Standard library only, and the policy of license_inventory.py next to it.
"""

from __future__ import annotations

import argparse
import base64
import binascii
import datetime
import hashlib
import importlib.util
import json
import os
import re
import sys
import time
import tomllib
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
LICENCES = ROOT / "licenses"
CACHE = LICENCES / "cache" / "native-client"
LOCKS = LICENCES / "native-client" / "locks"
CLIENT = ROOT / "clients" / "mytel-remote"
CARGO_LOCK = "Cargo.lock"
PUBSPEC_LOCK = "pubspec.lock"

PRODUCT = "https://github.com/mytel-one/MytelRemot"
# crates.io and pub.dev want a User-Agent that says who is asking. The
# repository states no e-mail address, so it names the project only, as the
# product inventory does.
USER_AGENT = "mytel-remote-license-inventory (" + PRODUCT + ")"
CRATES_IO = "https://crates.io/api/v1/crates"
PUB_DEV = "https://pub.dev/packages"
GITHUB = "https://github.com"
REGISTRY = "registry+https://github.com/rust-lang/crates.io-index"
RATE = 1.0  # seconds between two requests

# ------------------------------------------------------------------------ shapes

NAME = re.compile(r"[A-Za-z0-9_][A-Za-z0-9_-]*")
VERSION = re.compile(r"[A-Za-z0-9][A-Za-z0-9.+_-]*")
OWNER = re.compile(r"[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?")
REPOSITORY = re.compile(r"[A-Za-z0-9._-]+")
HEX40 = re.compile(r"[0-9a-f]{40}")
HEX64 = re.compile(r"[0-9a-f]{64}")
# git+https://github.com/<owner>/<repository>[.git][?branch=…|rev=…]#<commit>
GIT_SOURCE = re.compile(r"git\+https://github\.com/([A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)/"
                        r"([A-Za-z0-9._-]+?)(?:\.git)?(?:\?[^#]*)?#([0-9a-f]{40})")
# A path inside a repository at a commit, as the GitHub API names it: nothing
# that could change a request is accepted (in_tree).
TREE_REQUEST = re.compile(r"repos/([A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)/([A-Za-z0-9._-]+)/"
                          r"git/trees/([0-9a-f]{40})\?recursive=1")
CONTENTS_REQUEST = re.compile(r"repos/([A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)/([A-Za-z0-9._-]+)/"
                              r"contents/([^?\s]+)\?ref=([0-9a-f]{40})")
ODD_PATH = re.compile(r"[\x00-\x1f\x7f?#%]")
# A licence file, by the start of its name (UNLICENSE and MIT-LICENSE are not one).
LICENSE_NAME = re.compile(r"(?i)^(licen[cs]e|copying|copyright)([._-]|$)")
LINE = re.compile(r"( *)([A-Za-z0-9_.-]+):( *)(.*)")
PUB_LICENSE = re.compile(r'<h3 class="title">License</h3>\s*<p>(.*?)</p>', re.S)
PUB_STRUCTURED = re.compile(r'<script type="application/ld\+json">\s*(\{.*?\})\s*</script>', re.S)

# The two packages of Cargo.lock that apply.sh touches: the root crate, whose
# version the portable packer has in the upstream tree, and the packer.
ROOT_CRATE = "rustdesk"
VERSIONED_MEMBER = "rustdesk-portable-packer"
# Folders of the applied tree that hold no crate of the lock.
SKIP = {".git", "target", "flutter", "node_modules"}

CACHE_FILES = {"crates": "crates-io.json", "pub": "pub-dev.json", "sources": "git-sources.json",
               "trees": "github-trees.json", "path": "path-crates.json"}

NOT_COVERED = [
    "The Flutter engine binaries, and the custom engine of the Windows x64 build (rustdesk/engine, "
    "windows-x64-release.zip): prebuilt binaries whose licence and source were not read (docs/CLIENTS.md, section 5.5).",
    "The Flutter SDK and the Dart SDK the workflows pin: the packages the lock names with the source sdk ship "
    "with them, and their licence is not read here.",
    "The platform SDKs, and the Gradle and CocoaPods dependencies of the Android, iOS and macOS builds: no lock "
    "file of them is in this inventory.",
    "The C and C++ libraries the client links and builds from vcpkg.json at vcpkg commit "
    "9e593bb18ea69cc5095e012465dcd675a822ed0d (VCPKG_COMMIT_ID in .github/workflows/clients-*.yml): FFmpeg, libvpx, "
    "libaom, libopus and the rest. FFmpeg's licence depends on its build flags.",
    "The prebuilt libraries some crates link or download: they carry licences of their own, which the licence "
    "field of the crate does not state.",
    "Which crate ends up in the package of which platform: Cargo.lock is the union of every platform and target.",
    "The copyright line of a crate or a package: neither the lock files nor the registries state one.",
    "The licence files of the Dart packages: what is listed is what pub.dev detected, not what was read by hand.",
]


class Fail(Exception):
    """A fault that stops the run (not a licence finding)."""


def policy_module():
    """The product inventory: the allow-list and the reader of SPDX expressions are its own."""
    location = Path(__file__).resolve().with_name("license_inventory.py")
    spec = importlib.util.spec_from_file_location("license_inventory", location)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


POLICY = policy_module()


def today() -> str:
    return datetime.datetime.now(datetime.timezone.utc).date().isoformat()


def sha256(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest()


def checked(text: str, shape: re.Pattern, what: str) -> str:
    """A name, a version, an owner or a repository from a lock file or an answer.

    Called before the value is used in a URL or in a path: nothing that does
    not have the shape reaches either.
    """
    if not isinstance(text, str) or not shape.fullmatch(text):
        raise Fail(f"{what} is not a value this script can use: {text!r}")
    return text


def in_tree(text: str, what: str, root: bool = False) -> str:
    """A path inside a repository at a commit, checked before it is used.

    Nothing below the space, nor ?, # or %: the path goes into a request, where
    it is percent-encoded all the same. No empty or ".." segment, and no "."
    one, except the root where pubspec.lock names it as ".".
    """
    parts = text.split("/") if isinstance(text, str) else []
    if (not isinstance(text, str) or not text or ODD_PATH.search(text) or text.startswith("/")
            or any(part in ("", "..") or (part == "." and not (root and text == ".")) for part in parts)):
        raise Fail(f"{what} is not a path inside a repository: {text!r}")
    return text


def write_under(folder: Path, name: str, text: str) -> None:
    """Write one file, by its name, into one folder of licenses/ and nowhere else."""
    if not re.fullmatch(r"[A-Za-z0-9._-]+", name):
        raise Fail(f"internal: not a file name: {name!r}")
    folder.mkdir(parents=True, exist_ok=True)
    (folder / name).write_text(text, encoding="utf-8", newline="\n")


def dump(data) -> str:
    return json.dumps(data, indent=1, ensure_ascii=False) + "\n"


# -------------------------------------------------------------------- the inputs

def read_identity() -> dict:
    """The tree the lists are of.

    The commits are the ones clients/mytel-remote/apply.sh pins (it refuses any
    other checkout); the patch series is named by the SHA-256 of each file.
    """
    script = (CLIENT / "apply.sh").read_text(encoding="utf-8")
    identity = {"upstream": GITHUB + "/rustdesk/rustdesk", "patch_series": []}
    for variable, field in (("RUSTDESK_COMMIT", "rustdesk_commit"), ("HBB_COMMON_COMMIT", "hbb_common_commit")):
        found = re.search(rf"^{variable}=([0-9a-f]{{40}})(?:\s+#\s*tag\s+(\S+))?", script, re.M)
        if not found:
            raise Fail(f"clients/mytel-remote/apply.sh does not pin {variable}")
        identity[field] = found.group(1)
        if variable == "RUSTDESK_COMMIT":
            identity["release"] = found.group(2)
    patches = 0
    for folder in ("hbb_common", "rustdesk"):
        for path in sorted((CLIENT / "patches" / folder).glob("*.patch")):
            identity["patch_series"].append(
                {"file": path.relative_to(ROOT).as_posix(), "sha256": sha256(path.read_bytes())})
            patches += 1
    if not patches:
        raise Fail("clients/mytel-remote/patches/ holds no patch")
    return identity


def canonical(data: bytes, what: str) -> bytes:
    """A lock file of the applied tree as the inventory keeps it.

    Line ends are LF. In Cargo.lock, the version of rustdesk-portable-packer is
    the one of the root crate: apply.sh writes the product version there (its
    step 5), which changes with every release while the dependencies do not.
    """
    if b"\r" in data:
        data = data.replace(b"\r\n", b"\n")
    text = data.decode("utf-8")
    if what != CARGO_LOCK:
        return data
    lines = text.split("\n")
    versions = {}
    for name in (ROOT_CRATE, VERSIONED_MEMBER):
        at = [index for index, line in enumerate(lines) if line == f'name = "{name}"']
        if len(at) != 1 or at[0] + 1 >= len(lines) or not lines[at[0] + 1].startswith("version = "):
            raise Fail(f"{CARGO_LOCK}: cannot find the version of {name}")
        versions[name] = lines[at[0] + 1]
    lines[lines.index(f'name = "{VERSIONED_MEMBER}"') + 1] = versions[ROOT_CRATE]
    return "\n".join(lines).encode("utf-8")


def read_cargo_lock(data: bytes) -> list:
    """Every package of Cargo.lock with its name, version, source and, from a registry, its checksum."""
    packages, seen = [], set()
    for package in tomllib.loads(data.decode("utf-8"))["package"]:
        name = checked(package["name"], NAME, "a crate of Cargo.lock")
        version = checked(str(package["version"]), VERSION, f"the version of {name}")
        crate = {"name": name, "version": version, "key": f"{name}@{version}"}
        source = package.get("source")
        if source is None:
            crate["kind"] = "tree"
        elif source == REGISTRY:
            crate.update(kind="crates.io", checksum=checked(package.get("checksum"), HEX64, f"the checksum of {name}"))
        else:
            found = GIT_SOURCE.fullmatch(source) if isinstance(source, str) else None
            if not found:
                raise Fail(f"{CARGO_LOCK}: cannot read the source of {name}: {source}")
            crate.update(kind="git", owner=checked(found.group(1), OWNER, f"the owner of {name}"),
                         repository=checked(found.group(2), REPOSITORY, f"the repository of {name}"),
                         commit=found.group(3))
        if crate["key"] in seen:
            raise Fail(f"{CARGO_LOCK}: {crate['key']} appears twice")
        seen.add(crate["key"])
        packages.append(crate)
    if not packages:
        raise Fail(f"{CARGO_LOCK} holds no package")
    return packages


def scalar(value: str, number: int):
    if value.startswith('"'):
        if len(value) < 2 or not value.endswith('"'):
            raise Fail(f"{PUBSPEC_LOCK} line {number}: cannot read the value")
        try:
            text = json.loads(value)
        except ValueError as exc:
            raise Fail(f"{PUBSPEC_LOCK} line {number}: cannot read the value: {exc}") from exc
        if not isinstance(text, str):
            raise Fail(f"{PUBSPEC_LOCK} line {number}: not text")
        return text
    if value[0] in "[{'":
        raise Fail(f"{PUBSPEC_LOCK} line {number}: a shape this script does not read")
    return value


def read_pubspec_lock(data: bytes) -> tuple:
    """Every package of pubspec.lock.

    Pub writes the lock in one shape: block mappings of up to four levels, and
    values that are plain or in double quotes. Any other line stops the run.
    """
    packages, sdks, package, nested, section = {}, {}, None, None, None
    for number, line in enumerate(data.decode("utf-8").split("\n"), 1):
        if not line.strip() or line.startswith("#"):
            continue
        found = LINE.fullmatch(line)
        if not found:
            raise Fail(f"{PUBSPEC_LOCK} line {number}: not a line this script reads")
        indent, key, value = len(found.group(1)), found.group(2), found.group(4)
        if indent == 0:
            if value:
                raise Fail(f"{PUBSPEC_LOCK} line {number}: not a line this script reads")
            if key not in ("packages", "sdks"):
                raise Fail(f"{PUBSPEC_LOCK} line {number}: unknown section {key}")
            section, package, nested = key, None, None
        elif indent == 2:
            if section == "packages":
                if value or key in packages:
                    raise Fail(f"{PUBSPEC_LOCK} line {number}: not a package")
                package, nested = packages.setdefault(key, {}), None
            else:
                sdks[key] = scalar(value, number) if value else None
        elif indent == 4 and package is not None:
            if value:
                package[key] = scalar(value, number)
                nested = None
            else:
                nested = package[key] = {}
        elif indent == 6 and nested is not None:
            nested[key] = scalar(value, number)
        else:
            raise Fail(f"{PUBSPEC_LOCK} line {number}: not a line this script reads")
    result = []
    for name in sorted(packages):
        fields = packages[name]
        version = checked(fields.get("version"), VERSION, f"the version of {name}")
        package = {"name": checked(name, NAME, "a package of pubspec.lock"), "version": version,
                   "key": f"{name}@{version}", "dependency": fields.get("dependency")}
        if fields.get("source") == "hosted":
            description = fields.get("description")
            if (not isinstance(description, dict) or description.get("name") != name
                    or description.get("url") != "https://pub.dev"):
                raise Fail(f"{PUBSPEC_LOCK}: {name} is not hosted on pub.dev; this script reads pub.dev only")
            package.update(kind="pub.dev", archive=checked(description.get("sha256"), HEX64, f"the archive checksum of {name}"))
        elif fields.get("source") == "git":
            description = fields.get("description")
            found = re.fullmatch(r"https://github\.com/([A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)/"
                                 r"([A-Za-z0-9._-]+?)(?:\.git)?", (description or {}).get("url") or "")
            if not isinstance(description, dict) or not found:
                raise Fail(f"{PUBSPEC_LOCK}: cannot read the git source of {name}")
            package.update(kind="git", owner=found.group(1), repository=found.group(2),
                           commit=checked(description.get("resolved-ref"), HEX40, f"the commit of {name}"),
                           path=in_tree(description.get("path"), f"the path of {name}", root=True))
        elif fields.get("source") == "sdk":
            package["kind"] = "sdk"
        else:
            raise Fail(f"{PUBSPEC_LOCK}: {name} has a source this script does not read: {fields.get('source')}")
        result.append(package)
    if not result:
        raise Fail(f"{PUBSPEC_LOCK} holds no package")
    return result, sdks


def read_tree_crates(tree: Path, crates: list) -> dict:
    """What the crates of the tree state in their own manifests, read from the applied tree.

    A crate with no source in the lock is found by the name of its manifest.
    A crate that is a repository of its own (the submodule libs/hbb_common) is
    marked so: the LICENCE of the tree does not speak for a repository of its own.
    """
    manifests = {}
    for directory, subdirs, files in os.walk(tree):
        subdirs[:] = sorted(name for name in subdirs if name not in SKIP)
        if "Cargo.toml" not in files:
            continue
        path = Path(directory) / "Cargo.toml"
        package = tomllib.loads(path.read_text(encoding="utf-8")).get("package") or {}
        if package.get("name"):
            manifests.setdefault(package["name"], []).append(path)
    root = sorted(path.name for path in tree.iterdir() if path.is_file() and LICENSE_NAME.search(path.name))
    texts = [(tree / name).read_text(encoding="utf-8", errors="replace") for name in root]
    if not any(POLICY.AGPL_TITLE in text and POLICY.AGPL_VERSION in text for text in texts):
        raise Fail(f"{tree}: no licence file at its root is the GNU AGPL v3")
    read = {}
    for crate in crates:
        if crate["kind"] != "tree":
            continue
        found = manifests.get(crate["name"], [])
        if len(found) != 1:
            raise Fail(f"{tree}: {len(found)} manifests name the crate {crate['name']}; expected one")
        path = found[0]
        data = path.read_bytes()
        package = tomllib.loads(data.decode("utf-8"))["package"]
        folder = path.parent
        # A repository of its own inside the tree (the submodule libs/hbb_common). The root
        # crate sits in the tree's own repository, which is not what this says.
        inside = folder.relative_to(tree).as_posix() != "."
        read[crate["key"]] = {
            "manifest": path.relative_to(tree).as_posix(),
            "license": package.get("license") or None,
            "license-file": package.get("license-file") or None,
            "repository": package.get("repository") or None,
            "license_files": sorted(item.name for item in folder.iterdir()
                                    if item.is_file() and LICENSE_NAME.search(item.name)),
            "own_repository": inside and (folder / ".git").exists(),
            "manifest_sha256": sha256(data),
            "read": today(),
        }
    return {"root_license_files": root, "crates": read}


# ----------------------------------------------------------------------- caches

def load(name: str) -> dict:
    path = CACHE / name
    if not path.is_file():
        return {}
    try:
        data = json.loads(path.read_text(encoding="utf-8"))
    except (OSError, ValueError) as exc:
        raise Fail(f"licenses/cache/native-client/{name} cannot be read: {exc}") from exc
    if not isinstance(data, dict):
        raise Fail(f"licenses/cache/native-client/{name} is not an object")
    return data


def save(kind: str, data: dict) -> None:
    """Write one cache file, its sections sorted by key.

    A section is sorted in place: the caller keeps adding to the same object
    after a save (a fetch saves every 25 answers).
    """
    for section in ("crates", "pub", "git", "dart", "trees"):
        if isinstance(data.get(section), dict):
            ordered = sorted(data[section].items())
            data[section].clear()
            data[section].update(ordered)
    write_under(CACHE, CACHE_FILES[kind], dump(data))


def caches() -> dict:
    return {kind: load(name) for kind, name in CACHE_FILES.items()}


def tree_key(item: dict) -> str:
    return f"{item['owner']}/{item['repository']}@{item['commit']}"


def git_pending(crates: list, packages: list, cache: dict) -> tuple:
    """The git dependencies that have no valid entry in git-sources.json."""
    rust = [crate for crate in crates if crate["kind"] == "git" and not (
        cache["sources"].get("git", {}).get(crate["key"], {}).get("commit") == crate["commit"]
        and cache["sources"]["git"][crate["key"]].get("repository") == f"{GITHUB}/{crate['owner']}/{crate['repository']}")]
    dart = [package for package in packages if package["kind"] == "git" and not (
        cache["sources"].get("dart", {}).get(package["key"], {}).get("commit") == package["commit"]
        and cache["sources"]["dart"][package["key"]].get("repository") == f"{GITHUB}/{package['owner']}/{package['repository']}")]
    return rust, dart


def github_requests(crates: list, packages: list, cache: dict) -> list:
    """The GitHub API requests still open, in a fixed order.

    A repository is asked for its tree first. The manifests are asked for
    once the tree names them: every Cargo.toml of a repository that still has
    a crate to find (a crate is not always in a folder of its name), and the
    pubspec.yaml of a Dart package, at the path the lock states.
    """
    trees = cache["trees"].setdefault("trees", {})
    pending_rust, pending_dart = git_pending(crates, packages, cache)
    owners = sorted({(crate["owner"], crate["repository"], crate["commit"]) for crate in pending_rust}
                    | {(item["owner"], item["repository"], item["commit"]) for item in pending_dart})
    requests = []
    for owner, repository, commit in owners:
        base = f"repos/{owner}/{repository}"
        tree = trees.get(f"{owner}/{repository}@{commit}")
        if tree is None:
            requests.append(f"{base}/git/trees/{commit}?recursive=1")
            continue
        wanted = []
        if any(crate["owner"] == owner and crate["repository"] == repository and crate["commit"] == commit
               for crate in pending_rust):
            wanted += [path for path in tree["manifests"] if path.endswith("Cargo.toml")]
        wanted += [f"{item['path']}/pubspec.yaml" if item["path"] != "." else "pubspec.yaml"
                   for item in pending_dart
                   if (item["owner"], item["repository"], item["commit"]) == (owner, repository, commit)]
        requests += [f"{base}/contents/{urllib.parse.quote(path, safe='/')}?ref={commit}"
                     for path in sorted(set(wanted)) if path in tree["manifests"] and path not in tree["read"]]
    return requests


def import_tree(cache: dict, owner: str, repository: str, commit: str, answer) -> None:
    """Keep of a tree answer what the lookup needs: the manifests and the licence files."""
    entries = answer.get("tree") if isinstance(answer, dict) else None
    if not isinstance(entries, list) or not all(isinstance(entry, dict) and isinstance(entry.get("path"), str)
                                                for entry in entries):
        raise Fail(f"repos/{owner}/{repository}/git/trees/{commit}: not a tree answer")
    if answer.get("truncated"):
        raise Fail(f"repos/{owner}/{repository}/git/trees/{commit}: GitHub truncated the tree; read the manifests by hand")
    paths, unread = [], 0
    for item in entries:
        if item.get("type") != "blob":
            continue
        try:
            paths.append(in_tree(item["path"], ""))
        except Fail:
            unread += 1  # a file name this script cannot ask for; counted, not read
    cache["trees"].setdefault("trees", {})[f"{owner}/{repository}@{commit}"] = {
        "manifests": sorted(path for path in paths if path.rpartition("/")[2] in ("Cargo.toml", "pubspec.yaml")),
        "license_files": [path for path in sorted(paths) if LICENSE_NAME.search(path.rpartition("/")[2])],
        "paths_not_read": unread,
        "read": {},
        "read_on": today(),
    }


def file_text(answer) -> str:
    """The text of a file as the contents API returns it."""
    if not isinstance(answer, dict) or answer.get("type") != "file" or answer.get("encoding") != "base64" \
            or not answer.get("content"):
        raise Fail("the contents API did not return the file")
    try:
        return base64.b64decode(re.sub(r"\s+", "", answer["content"])).decode("utf-8")
    except (binascii.Error, ValueError) as exc:
        raise Fail(f"the contents API returned a file that cannot be read: {exc}") from exc


def import_file(cache: dict, owner: str, repository: str, path: str, commit: str, answer) -> None:
    tree = cache["trees"].get("trees", {}).get(f"{owner}/{repository}@{commit}")
    if tree is None or path not in tree["manifests"]:
        return  # asked for before this run, or by an older lock: nothing depends on it now
    text = file_text(answer)
    if path.endswith("Cargo.toml"):
        try:
            package = tomllib.loads(text).get("package") or {}
        except (tomllib.TOMLDecodeError, ValueError) as exc:
            raise Fail(f"repos/{owner}/{repository}/contents/{path}: not a manifest this script reads: {exc}") from exc
        fields = {"name": package.get("name"), "license": package.get("license") or None,
                  "license-file": package.get("license-file") or None, "repository": package.get("repository") or None}
    else:
        name = re.search(r"^name:\s*['\"]?([A-Za-z0-9_]+)['\"]?\s*$", text, re.M)
        license_ = re.search(r"^license:\s*(.+?)\s*$", text, re.M)
        stated = license_.group(1).strip().strip("'\"") if license_ else ""
        fields = {"name": name.group(1) if name else None, "license": stated or None}
    tree["read"][path] = fields


def entry(owner: str, repository: str, commit: str, tree: dict, manifest: str, fields: dict) -> dict:
    """One git dependency in git-sources.json, bound to the commit the lock pins."""
    folder = manifest.rpartition("/")[0]
    return {
        "repository": f"{GITHUB}/{owner}/{repository}",
        "commit": commit,
        "manifest": manifest,
        "license": fields.get("license"),
        "license-file": fields.get("license-file"),
        "upstream": fields.get("repository"),
        "license_files": [path for path in tree["license_files"] if "/" not in path],
        "manifest_license_files": [path for path in tree["license_files"] if path.rpartition("/")[0] == folder],
        "read": today(),
    }


def resolve_git(crates: list, packages: list, cache: dict) -> int:
    """Give every git dependency whose manifest was read its entry in git-sources.json."""
    trees = cache["trees"].get("trees", {})
    sources = cache["sources"].setdefault("git", {})
    dart = cache["sources"].setdefault("dart", {})
    resolved = 0
    for crate in crates:
        if crate["kind"] != "git" or crate["key"] in sources:
            continue
        tree = trees.get(tree_key(crate))
        if tree is None:
            continue
        found = [(path, fields) for path, fields in tree["read"].items()
                 if path.endswith("Cargo.toml") and fields.get("name") == crate["name"]]
        if len(found) > 1:
            raise Fail(f"{crate['key']}: two manifests of {tree_key(crate)} name it: "
                       + ", ".join(path for path, _ in found))
        if found:
            sources[crate["key"]] = entry(crate["owner"], crate["repository"], crate["commit"], tree, *found[0])
            resolved += 1
    for package in packages:
        if package["kind"] != "git" or package["key"] in dart:
            continue
        tree = trees.get(tree_key(package))
        if tree is None:
            continue
        manifest = "pubspec.yaml" if package["path"] == "." else f"{package['path']}/pubspec.yaml"
        fields = tree["read"].get(manifest)
        if not fields:
            continue
        if fields.get("name") != package["name"]:
            raise Fail(f"{package['key']}: {manifest} at {tree_key(package)} names the package {fields.get('name')!r}")
        record = entry(package["owner"], package["repository"], package["commit"], tree, manifest, fields)
        record["path"] = package["path"]
        dart[package["key"]] = record
        resolved += 1
    return resolved


def github_import(crates: list, packages: list, cache: dict) -> None:
    try:
        answers = json.load(sys.stdin)
    except ValueError as exc:
        raise Fail(f"the answers on standard input are not JSON: {exc}") from exc
    if not isinstance(answers, dict):
        raise Fail("the answers on standard input are not an object")
    wanted = set(github_requests(crates, packages, cache))
    trees, files, skipped = 0, 0, 0
    for request in sorted(answers):
        if request not in wanted:
            skipped += 1  # an answer asked for by an older state of the cache
            continue
        found = TREE_REQUEST.fullmatch(request)
        if found:
            import_tree(cache, *found.groups(), answers[request])
            trees += 1
            continue
        found = CONTENTS_REQUEST.fullmatch(request)
        if not found:
            raise Fail(f"not a request this script makes: {request}")
        owner, repository, quoted, commit = found.groups()
        in_tree(urllib.parse.unquote(quoted), f"a path in {owner}/{repository}")
        import_file(cache, owner, repository, urllib.parse.unquote(quoted), commit, answers[request])
        files += 1
    resolved = resolve_git(crates, packages, cache)
    save("trees", cache["trees"])
    save("sources", cache["sources"])
    print(f"Imported {trees} tree answer(s) and {files} manifest answer(s); {skipped} answer(s) were not asked for. "
          f"{resolved} git dependenc{'y' if resolved == 1 else 'ies'} resolved.")


# ---------------------------------------------------------------------- fetching

def http(url: str, accept: str) -> bytes:
    """One GET, retried as the product inventory retries."""
    request = urllib.request.Request(url, headers={"User-Agent": USER_AGENT, "Accept": accept})
    for attempt in range(5):
        try:
            with urllib.request.urlopen(request, timeout=40) as response:
                return response.read()
        except urllib.error.HTTPError as exc:
            if exc.code in (403, 429, 500, 502, 503) and attempt < 4:
                time.sleep(min(int(exc.headers.get("Retry-After") or 5 * (attempt + 1)), 60))
                continue
            raise Fail(f"HTTP {exc.code}") from exc
        except (urllib.error.URLError, OSError) as exc:
            if attempt < 4:
                time.sleep(3 * (attempt + 1))
                continue
            raise Fail(str(exc)) from exc
    raise Fail("no answer")


def crates_page(name: str, version: str) -> str:
    """The crates.io address of one version.

    The name and the version come from the lock file: each is checked against
    its shape and percent-encoded here, so nothing else reaches the address.
    """
    return "/".join((CRATES_IO, urllib.parse.quote(checked(name, NAME, "a crate name"), safe=""),
                     urllib.parse.quote(checked(version, VERSION, "a crate version"), safe="")))


def pub_page(name: str, version: str) -> str:
    """The pub.dev address of the page of one version (checked and encoded as crates_page does)."""
    return "/".join((PUB_DEV, urllib.parse.quote(checked(name, NAME, "a package name"), safe=""), "versions",
                     urllib.parse.quote(checked(version, VERSION, "a package version"), safe="")))


def fetch_crates(needed: dict, cache: dict) -> None:
    """Read crates.io for the locked crates missing from the cache.

    needed maps name@version to the checksum in the lock. Each answer is stored
    with the checksum crates.io states; a state that differs from the lock
    stops the run. The cache is written every 25 answers, so an interrupted run
    keeps what it read.
    """
    data = cache["crates"].setdefault("crates", {})
    failed = []
    for number, key in enumerate(sorted(needed), 1):
        name, version = key.split("@", 1)
        try:
            answer = json.loads(http(crates_page(name, version), "application/json"))["version"]
            if not isinstance(answer, dict) or answer.get("num") != version:
                raise Fail("crates.io did not answer for this version")
            stated = checked(answer.get("checksum"), HEX64, f"the checksum crates.io states for {key}")
            if stated != needed[key]:
                raise Fail(f"crates.io states checksum {stated} and the lock {needed[key]}")
        except (Fail, KeyError, TypeError, ValueError) as exc:
            failed.append(f"{key}: {exc}")
            continue
        data[key] = {
            "license": answer.get("license") or None,
            "checksum": stated,
            "repository": answer.get("repository") or None,
            "homepage": answer.get("homepage") or None,
            "yanked": bool(answer.get("yanked")),
            "read": today(),
        }
        print(f"crates.io {number}/{len(needed)}: {key}: {data[key]['license']}")
        if number % 25 == 0:
            save("crates", cache["crates"])
        time.sleep(RATE)
    save("crates", cache["crates"])
    if failed:
        raise Fail("crates.io did not answer for " + str(len(failed)) + " crate(s); the cache keeps the rest. "
                   "Run again. " + " | ".join(failed[:12]) + (" | …" if len(failed) > 12 else ""))


def pub_page_version(page: str) -> tuple:
    """(name, version) of the package page, from the structured data pub.dev puts in it.

    pub.dev serves the main page, without the version in its title, when the
    version asked for is the latest one; the structured data names it all the
    same.
    """
    found = PUB_STRUCTURED.search(page)
    if found:
        try:
            data = json.loads(found.group(1))
        except ValueError:
            data = None
        if isinstance(data, dict) and data.get("@type") == "SoftwareSourceCode":
            return data.get("name"), data.get("version")
    return None, None


def fetch_pub(needed: dict, cache: dict) -> None:
    """Read pub.dev for the hosted packages missing from the cache.

    needed maps name@version to the checksum of the archive in the lock. The
    licence is what pub.dev shows in the License section of the page of that
    version; a page of another shape stops the run for that package.
    """
    data = cache["pub"].setdefault("pub", {})
    failed = []
    for number, key in enumerate(sorted(needed), 1):
        name, version = key.split("@", 1)
        try:
            page = http(pub_page(name, version), "text/html").decode("utf-8", "replace")
            if pub_page_version(page) != (name, version):
                raise Fail("pub.dev did not show the page of this version")
            section = PUB_LICENSE.search(page)
            if not section:
                raise Fail("the page has no License section this script reads")
            text = re.sub(r"<[^>]+>", "", section.group(1)).strip()
            found = re.fullmatch(r"(.*?)\s*\(\s*license\s*\)", text)
            if not found:
                raise Fail(f"the License section reads {text!r}")
            stated = found.group(1).strip()
        except Fail as exc:
            failed.append(f"{key}: {exc}")
            continue
        data[key] = {
            "license": None if stated.lower() in ("unknown", "custom", "none") else stated,
            "stated": stated,
            "archive_sha256": needed[key],
            "read": today(),
        }
        print(f"pub.dev {number}/{len(needed)}: {key}: {stated}")
        if number % 25 == 0:
            save("pub", cache["pub"])
        time.sleep(RATE)
    save("pub", cache["pub"])
    if failed:
        raise Fail("pub.dev did not answer for " + str(len(failed)) + " package(s); the cache keeps the rest. "
                   "Run again. " + " | ".join(failed[:12]) + (" | …" if len(failed) > 12 else ""))


# ---------------------------------------------------------------------- verdicts

# Licence families, by the start of the identifier. What has none of these is
# "not classified": the script does not guess a family.
FAMILY = (
    ("AGPL-", "strong copyleft"), ("GPL-", "strong copyleft"),
    ("LGPL-", "weak copyleft"), ("MPL-", "weak copyleft"), ("EPL-", "weak copyleft"), ("EUPL-", "weak copyleft"),
    ("CDDL-", "weak copyleft"), ("CDDL", "weak copyleft"), ("CPL-", "weak copyleft"), ("CEPL-", "weak copyleft"),
    ("MIT", "permissive"), ("BSD-", "permissive"), ("Apache-", "permissive"), ("ISC", "permissive"),
    ("Zlib", "permissive"), ("BlueOak-", "permissive"), ("Unicode-", "permissive"), ("CDLA-", "permissive"),
    ("PHP-", "permissive"), ("Python-", "permissive"), ("PostgreSQL", "permissive"), ("Unlicense", "permissive"),
    ("CC0-", "permissive"), ("BSL-", "permissive"), ("0BSD", "permissive"), ("NCSA", "permissive"),
    ("IJG", "permissive"), ("WTFPL", "permissive"),
)
COPYLEFT = ("strong copyleft", "weak copyleft")

TREE_SOURCE = "the LICENCE of the RustDesk tree: a crate of the tree itself, with no source in the lock"
DART_UNVERIFIED = {
    "pub.dev": "not read by hand: pub.dev shows what it detected in the licence file of the archive",
    "git": "not read by hand: the statement of the manifest was not compared with the licence file",
    "sdk": "not read: the licence of the SDK is not in the lock",
}


def identifiers(node) -> list:
    if node is None:
        return []
    if node[0] == "id":
        return [POLICY.LEGACY.get(node[1], node[1])]
    if node[0] == "with":
        return identifiers(node[1])
    return identifiers(node[1]) + identifiers(node[2])


def family_of(names: list) -> str:
    families = []
    for name in names:
        found = next((group for start, group in FAMILY if name.startswith(start)), "not classified")
        if found not in families:
            families.append(found)
    return " / ".join(families)


def finding(kind: str, ecosystem: str, record: dict, text: str, findings: list) -> None:
    findings.append({"kind": kind, "ecosystem": ecosystem, "name": record["name"], "version": record["version"],
                     "license": record["license"], "family": record["family"], "verdict": record["verdict"],
                     "text": text})


def judge(record: dict) -> None:
    """The verdict of a licence by the allow-list of the product inventory, and its family."""
    node = POLICY.parse_expression(record["license"])
    outcome = POLICY.evaluate(node, "package")
    record["normalized"] = POLICY.normalised(node)
    record["relied_on"] = outcome["relied"]
    record["reasons"] = outcome["reasons"]
    record["verdict"] = POLICY.VERDICTS[outcome["status"]]
    # The family of what the product relies on; of every operand when nothing is admitted.
    names = identifiers(node) if outcome["status"] == "fail" else outcome["relied"]
    record["family"] = family_of(names) if node else (
        "none stated" if not record["license"] else "not an SPDX expression")
    if record["license"] == "non-standard":
        # What crates.io states when a crate names a licence file instead of an SPDX identifier.
        record["family"] = "a licence file of its own, not an SPDX identifier"


def rust_records(crates: list, cache: dict, acknowledged: dict, findings: list) -> list:
    records = []
    for crate in sorted(crates, key=lambda item: (item["name"], item["version"])):
        record = {"name": crate["name"], "version": crate["version"], "source": crate["kind"]}
        if crate["kind"] == "tree":
            own = cache["path"].get("crates", {}).get(crate["key"])
            record.update(license="AGPL-3.0-only", license_source=TREE_SOURCE, manifest=own["manifest"],
                          own_license=own["license"], own_license_files=own["license_files"],
                          own_repository=own["own_repository"], tree_license_files=cache["path"].get("root_license_files"))
            if own["own_repository"] and not own["license"] and not own["license_files"]:
                record["note"] = "a repository of its own that states no licence"
            elif own["license"]:
                record["note"] = (f"states {own['license']} in its own manifest"
                                  + (" and carries " + ", ".join(own["license_files"]) if own["license_files"] else "")
                                  + ": that notice travels with the copies")
        elif crate["kind"] == "crates.io":
            answer = cache["crates"]["crates"][crate["key"]]
            record.update(license=answer.get("license"), homepage=answer.get("homepage"), repository=answer.get("repository"),
                          yanked=answer.get("yanked"),
                          license_source="crates.io, cached in licenses/cache/native-client/crates-io.json")
            if answer.get("yanked"):
                record["note"] = "yanked on crates.io"
        else:
            answer = cache["sources"]["git"][crate["key"]]
            record.update(license=answer.get("license"), source_url=answer["repository"], upstream=answer.get("upstream"),
                          commit=answer["commit"], manifest=answer["manifest"], license_files=answer.get("license_files"),
                          manifest_license_files=answer.get("manifest_license_files"),
                          license_source=f"Cargo.toml (license) at commit {answer['commit'][:12]}, "
                                          "cached in licenses/cache/native-client/git-sources.json")
        judge(record)
        if record["verdict"] == "unverified" and crate["kind"] != "tree":
            record["note"] = "no licence statement" if not record["license"] else "not an SPDX expression"
        unlicensed = crate["kind"] == "tree" and own["own_repository"] and not own["license"] and not own["license_files"]
        if unlicensed:
            # The LICENCE of the tree speaks for the tree, not for a repository of its own.
            decision = POLICY.acknowledged_for(record, acknowledged)
            if decision:
                record["acknowledged"] = decision
                finding("acknowledged", "rust", record, f"unverified, acknowledged by {decision['approved_by']} "
                       f"until {decision['expires']}", findings)
            else:
                finding("no-licence-statement", "rust", record, "a repository of its own with no license field and no "
                       "licence file; distributed as part of the AGPL work and treated as AGPL v3 "
                       "(docs/CLIENTS.md, section 5.7)", findings)
        if record["verdict"] == "not-allowed":
            finding("outside-allow-list", "rust", record, f"`{record['license']}`: {record['family']}. "
                   + "; ".join(record["reasons"]), findings)
        elif record["verdict"] == "unverified":
            decision = POLICY.acknowledged_for(record, acknowledged)
            if decision:
                record["verdict"] = "acknowledged-unverified"
                record["acknowledged"] = decision
                finding("acknowledged", "rust", record, f"unverified, acknowledged by {decision['approved_by']} "
                       f"until {decision['expires']}", findings)
            elif not record["license"]:
                finding("no-licence-statement", "rust", record, "no licence statement: " + record["license_source"], findings)
            else:
                finding("not-spdx", "rust", record, f"`{record['license']}` is not an SPDX expression", findings)
        elif record["verdict"] == "allowed-with-note" and crate["kind"] != "tree" \
                and record["family"] in COPYLEFT:
            finding("copyleft-admitted", "rust", record, "; ".join(record["reasons"]), findings)
        records.append(record)
    return records


def dart_records(packages: list, cache: dict, findings: list) -> list:
    records = []
    for package in sorted(packages, key=lambda item: (item["name"], item["version"])):
        record = {"name": package["name"], "version": package["version"], "source": package["kind"],
                  "dependency": package["dependency"]}
        if package["kind"] == "pub.dev":
            answer = cache["pub"]["pub"][package["key"]]
            record.update(license=answer.get("license"), stated=answer.get("stated"), archive_sha256=package["archive"],
                          license_source="pub.dev, the License section of the page of the version, cached in "
                                         "licenses/cache/native-client/pub-dev.json")
        elif package["kind"] == "git":
            answer = cache["sources"]["dart"][package["key"]]
            record.update(license=answer.get("license"), commit=answer["commit"], manifest=answer["manifest"],
                          source_url=answer["repository"], license_files=answer.get("license_files"),
                          manifest_license_files=answer.get("manifest_license_files"),
                          license_source=f"pubspec.yaml at commit {answer['commit'][:12]}, cached in "
                                          "licenses/cache/native-client/git-sources.json")
        else:
            record.update(license=None, license_source="ships with the Flutter SDK: not read here")
        judge(record)
        # What pub.dev and the manifests state is reported, not verified: none of it was read by hand.
        stated = list(record["reasons"])
        record.update(would_be=record["verdict"], would_be_reasons=stated, verdict="unverified",
                      reasons=[DART_UNVERIFIED[package["kind"]]])
        if record["would_be"] == "not-allowed":
            finding("dart-outside-allow-list", "dart", record, f"`{record['license']}`: {record['family']}. "
                   + "; ".join(stated), findings)
        elif not record["license"]:
            stated = (f"pub.dev shows \"{record['stated']}\" for this version" if package["kind"] == "pub.dev"
                      else "no license field in the pubspec.yaml at the pinned commit" if package["kind"] == "git"
                      else "the licence of the SDK is not in the lock")
            finding("dart-no-licence-statement", "dart", record, "no licence stated: " + stated, findings)
        elif record["would_be"] == "unverified":
            finding("dart-not-spdx", "dart", record, f"`{record['license']}` is not an SPDX expression", findings)
        elif record["family"] in COPYLEFT:
            finding("dart-copyleft", "dart", record, f"`{record['license']}`: {record['family']}", findings)
        records.append(record)
    return records


def counted(values: list) -> dict:
    """How often each value occurs, the most frequent first and by name among equals."""
    counts = {}
    for value in values:
        counts[value] = counts.get(value, 0) + 1
    return dict(sorted(counts.items(), key=lambda item: (-item[1], item[0])))


def summary(rust: list, dart: list, findings: list) -> dict:
    return {
        "rust": {
            "packages": len(rust),
            "by_source": counted([record["source"] for record in rust]),
            "by_verdict": dict(sorted(counted([record["verdict"] for record in rust]).items())),
            # The crates of the tree itself are the product's own code under the AGPL: counted apart.
            "by_family": counted([record["family"] for record in rust if record["source"] != "tree"]),
            "licences": counted([record["license"] or "(none)" for record in rust]),
            # What the product relies on: the licence of an admitted crate only.
            "relied_on": counted([name for record in rust if record["verdict"] in ("allowed", "allowed-with-note")
                                 for name in record["relied_on"]]),
            "distinct_licences": len({record["license"] for record in rust if record["license"]}),
            "distinct_relied_on": len({name for record in rust for name in record["relied_on"]}),
        },
        "dart": {
            "packages": len(dart),
            "by_source": counted([record["source"] for record in dart]),
            "by_dependency": counted([record["dependency"] for record in dart]),
            "would_be": dict(sorted(counted([record["would_be"] for record in dart]).items())),
            "stated": sum(1 for record in dart if record["license"]),
            "not_stated": sum(1 for record in dart if not record["license"]),
            "licences": counted([record["license"] for record in dart if record["license"]]),
        },
        "findings": dict(sorted(counted([item["kind"] for item in findings]).items())),
    }


def build_inventory(identity: dict, crates: list, packages: list, sdks: dict, cache: dict, acknowledged: dict) -> dict:
    findings = []
    rust = rust_records(crates, cache, acknowledged, findings)
    dart = dart_records(packages, cache, findings)
    order = {"outside-allow-list": 0, "dart-outside-allow-list": 1, "no-licence-statement": 2,
             "dart-no-licence-statement": 3, "not-spdx": 4, "dart-not-spdx": 5, "copyleft-admitted": 6,
             "dart-copyleft": 7, "acknowledged": 8}
    findings.sort(key=lambda item: (order[item["kind"]], item["name"], item["version"]))
    return {
        "schema": 1,
        "generator": "scripts/ci/client_licence_inventory.py (run by scripts/ci/client-licence-inventory.sh)",
        "product": {"name": "MyTel Remote", "license": "AGPL-3.0-only", "source": PRODUCT},
        "source": identity,
        "sdks": sdks,
        "policy": {
            "allowed": POLICY.ALLOWED,
            "admitted_with_scope": POLICY.SCOPED,
            "admitted_exceptions": {name: sorted(licences) for name, licences in POLICY.ALLOWED_EXCEPTIONS.items()},
            "deprecated_identifiers": POLICY.LEGACY,
            "rule": "The allow-list of the product inventory (scripts/ci/license_inventory.py), and nothing added. "
                    "A crate outside it is a finding for the owner. The check fails on a stale or missing output, "
                    "not on a finding; --gate fails on a finding a release must not ship with.",
        },
        "summary": summary(rust, dart, findings),
        "findings": findings,
        "not_covered": NOT_COVERED,
        "rust": [{key: value for key, value in record.items() if value is not None} for record in rust],
        "dart": [{key: value for key, value in record.items() if value is not None} for record in dart],
    }


# ------------------------------------------------------------------------ output

TITLES = {
    "outside-allow-list": "Rust crates whose licence is outside the allow-list",
    "dart-outside-allow-list": "Dart packages whose licence, as pub.dev or the manifest states it, is outside the allow-list",
    "no-licence-statement": "Rust crates that state no licence",
    "dart-no-licence-statement": "Dart packages for which no licence is stated",
    "not-spdx": "Rust crates whose licence statement is not an SPDX expression",
    "dart-not-spdx": "Dart packages whose stated licence is not an SPDX expression",
    "copyleft-admitted": "Rust crates under a copyleft licence the list admits with a note",
    "dart-copyleft": "Dart packages under a copyleft licence, as stated",
    "acknowledged": "Rust crates whose unverified licence the owner acknowledged",
}


def source_cell(record: dict) -> str:
    """The Source column: where the licence statement was read."""
    if record["source"] == "git":
        where = record.get("manifest") or ""
        return f"git: {record['source_url'].removeprefix(GITHUB + '/')}@{record['commit'][:12]}" + (
            f" (`{where}`)" if where not in ("", "Cargo.toml", "pubspec.yaml") else "")
    if record["source"] == "tree":
        return "tree: `" + (record["manifest"].rpartition("/")[0] or "the root crate") + "`"
    return record["source"]


def counts_line(what: str, counted_values: dict) -> str:
    return what + ": " + ", ".join(f"`{name}` {count}" for name, count in counted_values.items()) + "."


def render_markdown(inventory: dict) -> str:
    rust, dart, counted_findings = inventory["rust"], inventory["dart"], inventory["summary"]["findings"]
    source = inventory["source"]
    out = [
        "# Licence inventory of the native client",
        "",
        "Generated by `scripts/ci/client-licence-inventory.sh --write` from the lock files of the applied RustDesk tree",
        "(the copies under `licenses/native-client/locks/`) and the caches under `licenses/cache/native-client/`; do not",
        "edit. `scripts/ci/client-licence-inventory.sh --check` fails when this file or `native-client.json` differs from",
        "what the tree produces. Policy and obligations: `docs/LICENSING.md`. An engineering reading of the licences, not",
        "legal advice.",
        "",
        "## Source",
        "",
        "The lists are of the tree `clients/mytel-remote/apply.sh` makes from RustDesk "
        f"`{source['release']}` (`{source['upstream']}`, commit `{source['rustdesk_commit']}`) with `libs/hbb_common` at "
        f"`{source['hbb_common_commit']}` and the patch series applied.",
        "",
        "| Lock file of the applied tree | Packages | SHA-256 | Kept as |",
        "| --- | --- | --- | --- |",
    ]
    for name, field in (("Cargo.lock", "cargo_lock"), ("flutter/pubspec.lock", "pubspec_lock")):
        out.append(f"| {name} | {source[field]['packages']} | `{source[field]['sha256']}` | `{source[field]['path']}` |")
    out += [
        "",
        "The copy of `Cargo.lock` is the file as the patch series leaves it, with LF line ends. `apply.sh` then rewrites one",
        "line of it, the version of its workspace member `rustdesk-portable-packer`, to the product version; the copy keeps",
        "the version of the upstream tree there, so that the identity of the list does not change with a release.",
        "",
        "Patch series, by the SHA-256 of each file:",
        "",
        "| File | SHA-256 |",
        "| --- | --- |",
    ]
    out += [f"| `{item['file']}` | `{item['sha256']}` |" for item in source["patch_series"]]
    out += [
        "",
        "## Result",
        "",
        f"**{len(rust)} Rust crates**: " + ", ".join(f"{count} {name}" for name, count in inventory["summary"]["rust"]["by_verdict"].items())
        + f" ({inventory['summary']['rust']['by_source'].get('crates.io', 0)} from crates.io, "
        f"{inventory['summary']['rust']['by_source'].get('git', 0)} git dependencies, "
        f"{inventory['summary']['rust']['by_source'].get('tree', 0)} crates of the tree itself).",
        "",
        f"**{len(dart)} Flutter and Dart packages**: all unverified until read by hand. pub.dev or the manifest states "
        f"a licence for {inventory['summary']['dart']['stated']} of them and none for {inventory['summary']['dart']['not_stated']}.",
        "",
        "The check of the `ci` workflow fails only when this file or `native-client.json` is missing or stale. A finding",
        "below does not fail it: each is a decision of the owner (`docs/LICENSING.md`, section 8). A client release needs",
        "them settled; `--gate` exits 1 while one is open.",
        "",
        "Findings by kind, each named in its section below: "
        + (", ".join(f"`{name}` {count}" for name, count in counted_findings.items()) if counted_findings else "none") + ".",
        "",
        "### Licences by family",
        "",
        f"Of the {len(rust) - inventory['summary']['rust']['by_source'].get('tree', 0)} third-party Rust crates, by the "
        "licence the product relies on: "
        + ", ".join(f"{name} {count}" for name, count in inventory["summary"]["rust"]["by_family"].items()) + ". The "
        f"{inventory['summary']['rust']['by_source'].get('tree', 0)} crates of the tree itself are the product's own code "
        "under the AGPL.",
        "",
    ]
    for kind, title in TITLES.items():
        group = [item for item in inventory["findings"] if item["kind"] == kind]
        if not group:
            continue
        out += [f"### {title} ({len(group)})", ""]
        out += [f"- `{item['name']}` {item['version']}: {item['text']}" for item in group]
        out.append("")
    out += [
        "## Policy",
        "",
        "The allow-list is the one of the product inventory (`ALLOWED` in `scripts/ci/license_inventory.py`); nothing is",
        "added for the client. Deprecated SPDX spellings read as their replacement. A choice (`MIT OR Apache-2.0`) passes",
        "on the first admitted operand, which is the licence the product relies on.",
        "",
        "| Licence | On the list | Note |",
        "| --- | --- | --- |",
    ]
    out += [f"| `{identifier}` | {rule['listed']} | {POLICY.cell(rule.get('note'))} |"
            for identifier, rule in inventory["policy"]["allowed"].items()]
    out += [f"| `{identifier}` | only for {', '.join(rule['scope'])} components | {POLICY.cell(rule.get('note'))} |"
            for identifier, rule in inventory["policy"]["admitted_with_scope"].items()]
    out += ["", "## Not covered", ""]
    out += [f"- {item}" for item in inventory["not_covered"]]
    out += [
        "",
        f"## Rust libraries (Cargo: {source['cargo_lock']['packages']} packages)",
        "",
        "Every crate of the lock file is listed: Cargo.lock does not mark development-only crates. The lock is the union",
        "of every platform the client is built for. The copyright line is not stated by any of these sources.",
        "",
    ]
    rows = []
    for record in rust:
        files = record.get("license_files") or record.get("own_license_files") or []
        rows.append([record["name"], record["version"], source_cell(record),
                     f"`{record['license']}`" if record.get("license") else "none stated",
                     " | ".join(record.get("relied_on") or []) or "—", record["family"], record["verdict"],
                     POLICY.cell(files) if record["source"] != "crates.io" else "—",
                     POLICY.cell(record.get("note"))])
    out.append(POLICY.table(["Name", "Version", "Source", "Licence as stated", "Relied on", "Family", "Verdict",
                             "Licence files", "Note"], rows))
    out += ["", counts_line("Licences as stated", inventory["summary"]["rust"]["licences"]),
            counts_line("Relied on", inventory["summary"]["rust"]["relied_on"]), "",
            f"## Flutter and Dart packages (pub: {source['pubspec_lock']['packages']} packages)", "",
            "`pub.dev` states what it detected in the licence file of the archive; the SDK packages ship with the Flutter",
            "SDK. Nothing here was read by hand: every package is unverified.", ""]
    rows = []
    for record in dart:
        rows.append([record["name"], record["version"], source_cell(record) if record["source"] == "git" else record["source"],
                     record["dependency"], f"`{record['license']}`" if record.get("license") else (
                         "none stated" + (f" (pub.dev: {record['stated']})" if record.get("stated") else "")),
                     record["family"], record["would_be"], POLICY.cell(record.get("license_files"))])
    out.append(POLICY.table(["Name", "Version", "Source", "Dependency", "Licence as stated", "Family", "Would be",
                             "Licence files"], rows))
    out += ["", counts_line("Licences pub.dev and the manifests state", inventory["summary"]["dart"]["licences"]), ""]
    return "\n".join(out)


# ------------------------------------------------------------------------- main

def compare_tree(committed: bytes, tree: bytes, what: str, tree_at: Path) -> list:
    """What differs between the lock files of an applied tree and the committed copies."""
    if committed == tree:
        return []
    theirs, mine = tree.decode("utf-8").split("\n"), committed.decode("utf-8").split("\n")
    lines = [str(index + 1) for index, (line, other) in enumerate(zip(theirs, mine)) if line != other][:5]
    return [f"{what} of {tree_at} differs from the committed copy at line {', '.join(lines)}"
            + (f" and {len(theirs) - len(mine)} line(s) in length" if len(theirs) != len(mine) else "")
            + ": take the copies again (--tree DIR --write) after checking what moved"]


def statements(reading: dict) -> dict:
    """What each crate of a tree states about its licence.

    The reading without the day it was taken and without the hash of the
    manifest: apply.sh writes the product version into one manifest, and a
    version is no licence statement.
    """
    return {key: {field: value for field, value in item.items() if field not in ("read", "manifest_sha256")}
            for key, item in reading.get("crates", {}).items()}


def compare_crates(read: dict, kept: dict) -> list:
    """What differs between what the crates of an applied tree state and path-crates.json."""
    mine, theirs = statements(read), statements(kept)
    roots = read.get("root_license_files") == kept.get("root_license_files")
    if mine == theirs and roots:
        return []
    moved = sorted(key for key in mine.keys() | theirs.keys() if mine.get(key) != theirs.get(key))
    return [f"the crates of the tree do not state what path-crates.json keeps for {', '.join(moved[:8])}"
            + ("" if roots else ", or the licence files at its root moved")
            + ": read what moved, then take the copies again (--tree DIR --write)"]


def main() -> int:
    parser = argparse.ArgumentParser(
        description="the licence inventory of the native client of MyTel Remote",
        epilog="The run needs no network, except with --fetch-crates or --fetch-pub.")
    action = parser.add_mutually_exclusive_group()
    action.add_argument("--check", action="store_true", help="the committed files must equal what the tree produces (default)")
    action.add_argument("--write", action="store_true", help="rewrite licenses/native-client.json and licenses/NATIVE_CLIENT.md")
    parser.add_argument("--tree", metavar="DIR", help="an applied client tree: take its lock files (--write) or compare them")
    parser.add_argument("--gate", action="store_true", help="exit 1 on a finding a release must not ship with")
    parser.add_argument("--fetch-crates", action="store_true", help="read crates.io for the locked crates missing from the cache")
    parser.add_argument("--fetch-pub", action="store_true", help="read pub.dev for the hosted packages missing from the cache")
    parser.add_argument("--git-requests", action="store_true", help="print the GitHub API requests still open, as JSON")
    parser.add_argument("--git-answers", action="store_true", help="read the answers from standard input and keep them")
    args = parser.parse_args()

    problems = []
    try:
        cache = caches()
        identity = read_identity()
        taken = {}
        if args.tree:
            tree = Path(args.tree)
            taken = {name: canonical((tree / where / name).read_bytes(), name)
                     for name, where in ((CARGO_LOCK, Path(".")), (PUBSPEC_LOCK, Path("flutter")))}
        committed = {name: ((LOCKS / name).read_bytes() if (LOCKS / name).is_file() else None)
                     for name in (CARGO_LOCK, PUBSPEC_LOCK)}
        if args.tree and args.write:
            for name, data in taken.items():
                write_under(LOCKS, name, data.decode("utf-8"))
            save("path", read_tree_crates(Path(args.tree), read_cargo_lock(taken[CARGO_LOCK])))
            cache["path"] = load(CACHE_FILES["path"])
            print(f"Taken from {args.tree}: {CARGO_LOCK} and flutter/{PUBSPEC_LOCK}, and the manifests of the crates of the tree.")
        locks = taken if args.tree and committed[CARGO_LOCK] is None else committed
        if None in locks.values():
            missing = ", ".join(name for name, data in locks.items() if data is None)
            raise Fail(f"licenses/native-client/locks/ lacks {missing}: take the lock files of an applied tree "
                       "with --tree DIR --write first")
        crates = read_cargo_lock(locks[CARGO_LOCK])
        packages, sdks = read_pubspec_lock(locks[PUBSPEC_LOCK])
        if args.tree and not args.write:
            problems += compare_tree(committed[CARGO_LOCK], taken[CARGO_LOCK], CARGO_LOCK, tree)
            problems += compare_tree(committed[PUBSPEC_LOCK], taken[PUBSPEC_LOCK], PUBSPEC_LOCK, tree)
            problems += compare_crates(read_tree_crates(tree, crates), cache["path"])
        if args.git_requests:
            print(json.dumps(github_requests(crates, packages, cache), indent=1))
            return 0
        if args.git_answers:
            github_import(crates, packages, cache)
            return 0
        missing_crates = {crate["key"]: crate["checksum"] for crate in crates if crate["kind"] == "crates.io" and (
            cache["crates"].get("crates", {}).get(crate["key"], {}).get("checksum") != crate["checksum"])}
        missing_pub = {package["key"]: package["archive"] for package in packages if package["kind"] == "pub.dev" and (
            cache["pub"].get("pub", {}).get(package["key"], {}).get("archive_sha256") != package["archive"])}
        pending_rust, pending_dart = git_pending(crates, packages, cache)
        if args.fetch_crates:
            fetch_crates(missing_crates, cache)
        if args.fetch_pub:
            fetch_pub(missing_pub, cache)
        if args.fetch_crates or args.fetch_pub:
            print("The cache was written. Run again without the fetch options." if missing_crates or missing_pub
                  else "Nothing to read: the cache already holds every answer this lock needs.")
            return 0
        open_items = []
        if missing_crates:
            open_items.append(f"{len(missing_crates)} crate(s) are not in licenses/cache/native-client/crates-io.json for the "
                              "checksum the lock states: run with --fetch-crates")
        if missing_pub:
            open_items.append(f"{len(missing_pub)} package(s) are not in licenses/cache/native-client/pub-dev.json: run with --fetch-pub")
        if pending_rust or pending_dart:
            where = ", ".join(sorted(item["key"] for item in pending_rust + pending_dart)[:8])
            if github_requests(crates, packages, cache):
                open_items.append(f"{len(pending_rust) + len(pending_dart)} git dependenc"
                                  f"{'y' if len(pending_rust) + len(pending_dart) == 1 else 'ies'} have no entry in "
                                  "licenses/cache/native-client/git-sources.json: run with --git-requests, answer them "
                                  "with gh api, run with --git-answers")
            else:  # every manifest of their repositories was read, and none names them
                open_items.append(f"{len(pending_rust) + len(pending_dart)} git dependenc"
                                  f"{'y' if len(pending_rust) + len(pending_dart) == 1 else 'ies'} have no entry in "
                                  "licenses/cache/native-client/git-sources.json and no request is left to make: no "
                                  f"manifest of their repositories at the pinned commits names them ({where}); "
                                  "read them by hand")
        tree_keys = {crate["key"] for crate in crates if crate["kind"] == "tree"}
        if not tree_keys <= set(cache["path"].get("crates", {})):
            open_items.append("the manifests of the crates of the tree were not read: run with --tree DIR --write")
        if open_items:
            raise Fail("; ".join(open_items))
        identity["cargo_lock"] = {"path": "licenses/native-client/locks/" + CARGO_LOCK, "sha256": sha256(locks[CARGO_LOCK]),
                                  "packages": len(crates)}
        identity["pubspec_lock"] = {"path": "licenses/native-client/locks/" + PUBSPEC_LOCK, "sha256": sha256(locks[PUBSPEC_LOCK]),
                                    "packages": len(packages)}
        acknowledged = {}
        if (LICENCES / "acknowledgements.json").is_file():
            acknowledged = json.loads((LICENCES / "acknowledgements.json").read_text(encoding="utf-8"))
        inventory = build_inventory(identity, crates, packages, sdks, cache, acknowledged)
        outputs = {"native-client.json": dump(inventory), "NATIVE_CLIENT.md": render_markdown(inventory)}

        if args.write:
            for name, text in outputs.items():
                write_under(LICENCES, name, text)
            print(f"Written: licenses/native-client.json ({len(inventory['rust'])} Rust crates, {len(inventory['dart'])} "
                  "Dart packages) and licenses/NATIVE_CLIENT.md.")
        else:
            for name, text in outputs.items():
                path = LICENCES / name
                if not path.is_file():
                    problems.append(f"licenses/{name} is missing: run with --write and commit it")
                elif path.read_bytes() != text.encode("utf-8"):
                    problems.append(f"licenses/{name} is stale: it differs from what this tree produces. "
                                    "Run with --write, review the difference and commit it")
    except Fail as exc:
        print(f"client-licence-inventory: {exc}", file=sys.stderr)
        return 2
    except (OSError, KeyError, TypeError, ValueError) as exc:  # a file that does not have the expected shape
        print(f"client-licence-inventory: cannot read the inputs: {type(exc).__name__}: {exc}", file=sys.stderr)
        return 2

    counted_findings = inventory["summary"]["findings"]
    print(f"Native client licence inventory: {len(inventory['rust'])} Rust crates, {len(inventory['dart'])} Dart packages.")
    for ecosystem in ("rust", "dart"):
        counted_sources = inventory["summary"][ecosystem]["by_source"]
        print(f"  {ecosystem}: " + ", ".join(f"{name} {count}" for name, count in counted_sources.items()))
    print("  Rust verdicts: " + ", ".join(f"{name} {count}" for name, count in inventory["summary"]["rust"]["by_verdict"].items())
          + f". Dart: unverified {len(inventory['dart'])}, a licence stated for {inventory['summary']['dart']['stated']}.")
    print("  findings: " + (", ".join(f"{name} {count}" for name, count in counted_findings.items()) or "none"))
    if args.gate:
        blocking = [item for item in inventory["findings"]
                    if item["kind"] not in ("copyleft-admitted", "dart-copyleft", "acknowledged")]
        if blocking:
            print(f"GATE: {len(blocking)} finding(s) a client release must not ship with.", file=sys.stderr)
            for item in blocking:
                print(f"  - {item['name']} {item['version']}: {item['text']}", file=sys.stderr)
            return 1
    if problems:
        print(f"FAILED: {len(problems)} finding(s).", file=sys.stderr)
        for problem in problems:
            print(f"  - {problem}", file=sys.stderr)
        return 1
    if args.write:
        return 0
    print("OK: the committed files equal what the tree produces.")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except (OSError, KeyError, ValueError, TypeError) as exc:
        print(f"client-licence-inventory: cannot read the inputs: {type(exc).__name__}: {exc}", file=sys.stderr)
        sys.exit(2)
