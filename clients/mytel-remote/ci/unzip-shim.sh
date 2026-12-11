#!/usr/bin/env bash
# unzip for the Windows jobs, where nothing provides it any more. Git for Windows ships none
# since 2.56.1 (git-for-windows/build-extra, commit c6a0cfacfe of 2026-12-04), and the runner
# image windows-2022 of 2026-12-07 has that Git. subosito/flutter-action extracts the SDK
# archive with it (setup.sh of every version up to v2.23.0 runs "unzip -q -o FILE -d DIR"),
# reports success without it and leaves no SDK behind (run 48603173763, job 149360477063).
#
# The tar of Windows reads a zip archive; this is the part of the interface of unzip that the
# action uses. The GNU tar of Git Bash does not read zip archives, hence the explicit path.
#
# Usage: unzip-shim.sh [-q|-qq] [-o] ARCHIVE [-d DIR]
#   -q, -qq   quiet; nothing is printed either way
#   -o        overwrite files, which tar does anyway
#   -d DIR    directory to extract into (made when missing); default: the working directory
# Anything else is refused, so that a caller needing more of unzip fails loudly.
#
# clients-windows.yml installs it as "unzip" on the PATH of the job. The other uses of unzip in
# the kit are on macOS, which has it, and in the Linux container, which installs it.
set -euo pipefail

# Options may come before or after the archive, as with unzip.
archive= dest=.
while [ $# -gt 0 ]; do
  case $1 in
    -q | -qq | -o) shift ;;
    -d)
      [ $# -ge 2 ] || { echo "unzip: option -d needs a directory" >&2; exit 2; }
      dest=$2; shift 2 ;;
    -*)
      echo "unzip: unsupported option: $1" >&2; exit 2 ;;
    *)
      [ -z "$archive" ] || { echo "unzip: one archive at a time, got '$archive' and '$1'" >&2; exit 2; }
      archive=$1; shift ;;
  esac
done
[ -n "$archive" ] || {
  echo "usage: unzip [-q|-qq] [-o] ARCHIVE [-d DIR]" >&2
  exit 2
}
[ -f "$archive" ] || { echo "unzip: cannot find or open $archive" >&2; exit 9; }
tar_exe="${SYSTEMROOT:-C:/Windows}/System32/tar.exe"
[ -f "$tar_exe" ] || tar_exe=/c/Windows/System32/tar.exe
[ -f "$tar_exe" ] || { echo "unzip: the tar of Windows was not found" >&2; exit 9; }
mkdir -p "$dest"
"$tar_exe" -xf "$archive" -C "$dest"
