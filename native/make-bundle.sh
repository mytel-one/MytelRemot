#!/bin/sh
# Builds the bundle of an installation without a container: one archive that
# holds everything such an installation takes from the product image, so that
# a server without Docker runs the same console, the same servers and the same
# PHP as a container does.
#
# Runs inside a container made from that image, with patchelf installed:
#
#   docker build -f native/Dockerfile.bundle \
#     --build-arg IMAGE=<the product image> --build-arg VERSION=1.0.2 \
#     --output type=local,dest=dist/native-amd64 .
#
# What leaves, under /out:
#   mytel-remote-native-<version>-<amd64|arm64>.tar.gz   the release directory
#   the same name with .sha256                           its checksum
#
# The release directory (the installer puts it below
# /opt/mytel-remote-native/releases/ and links "current" to it):
#   app/        the console (/app of the image)
#   bin/        the ID and relay servers and their tools, the entry point,
#               service-run (keeps the output of one service in one file)
#   lib/        the helper of the command line tool (app-tool.php)
#   cli/        the command line tool (native/cli/)
#   runtime/    PHP, php-fpm, nginx and envsubst as Alpine built them, with
#               every library they load (runtime/lib/), the certificates,
#               BusyBox and Caddy
#   templates/  nginx.conf.template and run-nginx.sh (docker/)
#   caddy/      the Caddyfile of the installation without a container
#   systemd/    the units; logrotate/ the rotation of the log files
#
# The programs of runtime/ were built for Alpine, so by themselves they look
# for their loader and their libraries where Alpine keeps them, which a Debian
# or Ubuntu server does not have. Each is therefore told, in the file itself,
# where this installation keeps them: they run on any Linux of the same
# processor architecture, and nothing is installed into the system's own
# directories.
set -eu

PREFIX=/opt/mytel-remote-native
VERSION="${VERSION:-unknown}"
REVISION="${REVISION:-unknown}"
BUILT="${BUILT:-unknown}"
CONSOLE_VERSION="${CONSOLE_VERSION:-unknown}"
# The version of the servers is in the environment of the image when the
# caller does not name it.
SERVER_VERSION="${SERVER_VERSION:-${CORTENDESK_SERVER_VERSION:-unknown}}"

case "$(uname -m)" in
    x86_64) ARCH=amd64 ;;
    aarch64 | arm64) ARCH=arm64 ;;
    *) echo "make-bundle: there is no bundle for $(uname -m)." >&2; exit 1 ;;
esac

OUT=/out
NAME="mytel-remote-native-$VERSION-$ARCH"
TREE="$OUT/tree"
LIB="$TREE/runtime/lib"
# Where the programs will look once installed (through the "current" link).
LIBDIR="$PREFIX/current/runtime/lib"

say() { echo "make-bundle: $*"; }
die() { echo "make-bundle: ERROR: $*" >&2; exit 1; }
put() { mkdir -p "$(dirname "$2")"; cp -a "$1" "$2"; }
# An ELF file begins with these four bytes (no newline among them).
is_elf() { [ "$(head -c 4 "$1" 2>/dev/null | tr -d '\0')" = "$(printf '\177ELF')" ]; }

[ -f /entrypoint.sh ] && [ -f /app/artisan ] || die "this is not a container of the product image."
command -v patchelf >/dev/null 2>&1 || die "patchelf is not installed (apk add patchelf)."

rm -rf "$TREE" "$OUT/$NAME.tar.gz" "$OUT/$NAME.tar.gz.sha256"
mkdir -p "$TREE/bin" "$TREE/lib" "$TREE/templates" "$TREE/runtime"

# --- the console, the servers, the entry point and the templates -------------
cp -a /app "$TREE/app"
for f in hbbs hbbr cortendesk-utils; do put "/usr/local/bin/$f" "$TREE/bin/$f"; done
put /entrypoint.sh "$TREE/bin/entrypoint.sh"
put /opt/mytel-remote/cli/lib/app-tool.php "$TREE/lib/app-tool.php"
put /etc/mytel-remote/nginx.conf.template "$TREE/templates/nginx.conf.template"
put /etc/mytel-remote/run-nginx.sh "$TREE/templates/run-nginx.sh"

# --- PHP, php-fpm, nginx, envsubst, BusyBox: with what they are configured by
put /usr/local/bin/php "$TREE/runtime/usr/local/bin/php"
put /usr/local/sbin/php-fpm "$TREE/runtime/usr/local/sbin/php-fpm"
put /usr/local/lib/php "$TREE/runtime/usr/local/lib/php"
put /usr/local/etc/php "$TREE/runtime/usr/local/etc/php"
put /usr/local/etc/php-fpm.conf "$TREE/runtime/usr/local/etc/php-fpm.conf"
put /usr/local/etc/php-fpm.d "$TREE/runtime/usr/local/etc/php-fpm.d"
put /usr/sbin/nginx "$TREE/runtime/usr/sbin/nginx"
put /etc/nginx "$TREE/runtime/etc/nginx"
put /usr/bin/envsubst "$TREE/runtime/usr/bin/envsubst"
# BusyBox brings the shell the entry point and the units are written for (a
# Debian or Ubuntu server answers /bin/sh with dash).
put /bin/busybox "$TREE/runtime/bin/busybox"
if [ -f /caddy-bin/caddy ]; then put /caddy-bin/caddy "$TREE/runtime/bin/caddy"; fi
put /etc/ssl/certs/ca-certificates.crt "$TREE/runtime/etc/ssl/certs/ca-certificates.crt"

# --- every library at the top of the two library folders of the image ---------
# Taken flat into this one folder, where the programs are told below to look.
# The links of the image stay links: a library is asked for under the name of
# its link (libxml2.so.2) and lies there under the name of its file
# (libxml2.so.2.13.5). (The extensions of PHP and the libraries load each
# other through this folder too.)
mkdir -p "$LIB"
find /lib /usr/lib -maxdepth 1 -type f \( -name '*.so*' -o -name 'ld-musl-*' \) -exec cp -p {} "$LIB/" \;
find /lib /usr/lib -maxdepth 1 -type l \( -name '*.so*' -o -name 'ld-musl-*' \) | while IFS= read -r _link; do
    _real="$(readlink -f "$_link")"
    case "$_real" in
        /lib/* | /usr/lib/*) ln -sfn "$(basename "$_real")" "$LIB/$(basename "$_link")" ;;
        *) if [ -e "$_real" ]; then cp -pL "$_link" "$LIB/"; fi ;;
    esac
done
# The loader, by the name it has in the image (ld-musl-<architecture>.so.1).
LOADER=''
for _f in "$LIB"/ld-musl-*.so.1; do
    LOADER="${_f##*/}"
    break
done
[ -n "$LOADER" ] || die "the loader of this image was not found."

# --- tell each program of runtime/ where its loader and libraries are ---------
# The interpreter is written only where there was one (the executables); the
# search folder goes into every file, the libraries included, since each file
# resolves its own dependencies. A file linked statically (Caddy) has no
# dynamic section and is left as it is. The loader and the C library must be
# left as they are: patchelf breaks them (every program started through a
# changed loader stops with a segmentation fault).
find "$TREE/runtime" -type f ! -name 'ld-musl-*' ! -name 'libc.musl-*' -exec sh -c '
    set -eu
    for f do
        is_elf() { [ "$(head -c 4 "$1" 2>/dev/null | tr -d "\0")" = "$(printf "\177ELF")" ]; }
        is_elf "$f" || continue
        # Linked statically: it has no dynamic section, so there is nothing
        # to tell it.
        patchelf --print-rpath "$f" >/dev/null 2>&1 || continue
        if [ -n "$(patchelf --print-interpreter "$f" 2>/dev/null)" ]; then
            patchelf --set-interpreter "$0" "$f"
        fi
        patchelf --set-rpath "$1" "$f"
    done' "$LIBDIR/$LOADER" "$LIBDIR" {} +

# --- the PHP settings of a tree that is not at /usr/local ---------------------
EXT_DIR=''
for _f in /usr/local/lib/php/extensions/no-debug-non-zts-*; do
    EXT_DIR="${_f##*/}"
    break
done
[ -n "$EXT_DIR" ] || die "the folder of the PHP extensions was not found."
printf '; An installation without a container: the tree is not at /usr/local, so\n; the folder of the extensions is named here. Written by native/make-bundle.sh.\nextension_dir = "%s"\n' \
    "$PREFIX/current/runtime/usr/local/lib/php/extensions/$EXT_DIR" \
    > "$TREE/runtime/usr/local/etc/php/conf.d/zz-mytel-remote-native.ini"

# --- the environment the image gives a container ------------------------------
# What the services of an installation without a container must start with,
# as a container of this image does: the environment, the debug switch, the
# log channel, the cache and queue drivers, the version of the servers. The
# setup unit reads this file before the settings of the customer, so what the
# customer sets wins. Left out: what says where this build ran or how it was
# reached, and CORTENDESK_DOCKER, which is not true without a container.
: > "$TREE/image.env"
env | LC_ALL=C sort | while IFS='=' read -r _name _value; do
    case "$_name" in
        '' | *[!A-Za-z0-9_]*) continue ;;
        PATH | HOME | HOSTNAME | PWD | OLDPWD | SHLVL | TERM) continue ;;
        *_proxy | *_PROXY) continue ;;
        VERSION | REVISION | BUILT | CONSOLE_VERSION | CORTENDESK_DOCKER) continue ;;
    esac
    # Quoted as the unit manager reads a value: a backslash or a quote in it
    # is escaped.
    printf '%s=%s\n' "$_name" "\"$(printf '%s' "$_value" | sed -e 's/\\/\\\\/g' -e 's/"/\\"/g')\"" >> "$TREE/image.env"
done
[ -s "$TREE/image.env" ] || die "the environment of the image could not be read."
chmod 644 "$TREE/image.env"

# --- the tool, the units and the files that come from the repository ----------
put /bundle/cli/mytel-remote "$TREE/cli/mytel-remote"
put /bundle/systemd "$TREE/systemd"
put /bundle/logrotate "$TREE/logrotate"
put /bundle/caddy "$TREE/caddy"
put /bundle/bin/service-run "$TREE/bin/service-run"

# --- ownership and modes: root everywhere; the console keeps its own ----------
# The installer hands the two writable trees of the console to its service
# user; nothing here has to be writable.
chown -R 0:0 "$TREE/bin" "$TREE/lib" "$TREE/cli" "$TREE/runtime" "$TREE/templates" "$TREE/caddy" "$TREE/systemd" "$TREE/logrotate"
find "$TREE/bin" "$TREE/lib" "$TREE/cli" "$TREE/runtime" "$TREE/templates" "$TREE/caddy" "$TREE/systemd" "$TREE/logrotate" -type d -exec chmod 755 {} +
find "$TREE/bin" "$TREE/lib" "$TREE/cli" "$TREE/runtime" "$TREE/templates" "$TREE/caddy" "$TREE/systemd" "$TREE/logrotate" -type f -exec chmod 644 {} +
for f in "$TREE"/bin/* "$TREE/cli/mytel-remote" "$TREE/runtime/usr/local/bin/php" "$TREE/runtime/usr/local/sbin/php-fpm" \
         "$TREE/runtime/usr/sbin/nginx" "$TREE/runtime/usr/bin/envsubst" "$TREE/runtime/bin/busybox" "$TREE/runtime/bin/caddy" \
         "$LIB"/ld-musl-*.so.1; do
    # The loader must stay executable: the kernel starts it for every program
    # of the bundle, and refuses with "Permission denied" when it is not.
    [ ! -e "$f" ] || chmod 755 "$f"
done

# --- proof that the bundle needs nothing from the system it was built on --------
# The programs are started in an empty root: the tree is moved below a
# directory that holds nothing else (two devices, and the link the installer
# makes), and they run under chroot from there. The system's own /lib and
# /usr/lib do not exist in it, so a library the bundle lacks shows here
# instead of on the server of a customer.
PROOF="$OUT/proof"
rm -rf "$PROOF"
mkdir -p "$PROOF/opt/mytel-remote-native" "$PROOF/dev" "$PROOF/out"
mv "$TREE" "$PROOF/out/tree"
TREE="$PROOF/out/tree"
ln -s ../../../out/tree "$PROOF/opt/mytel-remote-native/current"
# What a program may need of a system: the two devices, nothing else.
mknod -m 666 "$PROOF/dev/null" c 1 3
mknod -m 444 "$PROOF/dev/urandom" c 1 9
failed=0
# Inside the empty root everything is reached through the link, as it will be
# on the server: P is what "/opt/mytel-remote-native/current" is there.
P=/opt/mytel-remote-native/current
PROOF_PATH="$P/runtime/bin:$P/runtime/usr/local/bin:$P/runtime/usr/local/sbin:$P/runtime/usr/sbin:$P/runtime/usr/bin"
proof() {   # proof LABEL COMMAND...: run in the empty root, with the path of the bundle
    _label="$1"
    shift
    if _out="$(chroot "$PROOF" "$P/runtime/bin/busybox" env "PATH=$PROOF_PATH" "$@" 2>&1)"; then
        say "$_label: $(printf '%s\n' "$_out" | head -n 1)"
    else
        say "FAILED: $_label (exit $?): $(printf '%s\n' "$_out" | tail -n 3)"
        failed=1
    fi
}
proof php "$P/runtime/usr/local/bin/php" -r 'echo PHP_VERSION;'
proof php-fpm "$P/runtime/usr/local/sbin/php-fpm" -v
proof nginx "$P/runtime/usr/sbin/nginx" -v
proof envsubst "$P/runtime/usr/bin/envsubst" --version
proof busybox "$P/runtime/bin/busybox" echo busybox
[ ! -e "$TREE/runtime/bin/caddy" ] || proof caddy "$P/runtime/bin/caddy" version
PROOF_INI="PHP_INI_SCAN_DIR=$P/runtime/usr/local/etc/php/conf.d"
# The console itself on the PHP of the bundle: artisan answers its version
# only when the console and every extension it needs have loaded.
proof console "$PROOF_INI" "$P/runtime/usr/local/bin/php" "$P/app/artisan" --version --no-interaction
# The same extensions as in the image, loaded from the bundle's own folder.
php -m 2>/dev/null | sort > "$OUT/modules-of-the-image"
chroot "$PROOF" "$P/runtime/bin/busybox" env "$PROOF_INI" "$P/runtime/usr/local/bin/php" -m 2>/dev/null | sort > "$OUT/modules-of-the-bundle"
if ! diff "$OUT/modules-of-the-image" "$OUT/modules-of-the-bundle" >/dev/null; then
    say "FAILED: the PHP of the bundle does not load the same extensions as the PHP of the image (< only in the image, > only in the bundle):"
    diff "$OUT/modules-of-the-image" "$OUT/modules-of-the-bundle" >&2 || true
    chroot "$PROOF" "$P/runtime/bin/busybox" env "$PROOF_INI" "$P/runtime/usr/local/bin/php" -m 2>&1 | grep -i -E 'warning|unable|error' >&2 || true
    failed=1
else
    say "php loads the same $(grep -c . "$OUT/modules-of-the-bundle") extensions as in the image"
fi
rm -f "$OUT/modules-of-the-image" "$OUT/modules-of-the-bundle"
[ "$failed" -eq 0 ] || die "the bundle was not written."

# --- the version, the archive and its checksum --------------------------------
cat > "$TREE/VERSION" <<EOF
# MyTel Remote, installation without a container. Read by the installer and by the tool.
MYTEL_REMOTE_VERSION=$VERSION
MYTEL_REMOTE_REVISION=$REVISION
MYTEL_REMOTE_BUILT=$BUILT
MYTEL_REMOTE_ARCH=$ARCH
MYTEL_REMOTE_CONSOLE_VERSION=$CONSOLE_VERSION
MYTEL_REMOTE_SERVER_VERSION=$SERVER_VERSION
EOF
chmod 644 "$TREE/VERSION"
tar -C "$TREE" -czf "$OUT/$NAME.tar.gz" .
(cd "$OUT" && sha256sum "$NAME.tar.gz" > "$NAME.tar.gz.sha256")
rm -rf "$PROOF"
say "wrote /$NAME.tar.gz ($(du -h "$OUT/$NAME.tar.gz" | cut -f1))"
