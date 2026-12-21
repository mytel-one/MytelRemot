# MyTel Remote — self-hosted remote desktop and remote support platform (AGPL-3.0).
#
# One all-in-one image: the web console (nginx, php-fpm and the Laravel
# scheduler), the ID/rendezvous server (hbbs) and the relay (hbbr) under one
# process supervisor. Everything runs as the unprivileged `www-data` user
# (uid 82) after a minimal root bootstrap in the entry point.
#
# Build from the repository root — the build context is the whole repository:
#
#   docker build -f docker/Dockerfile \
#     --build-arg VERSION=1.0.5 \
#     --build-arg VCS_REF="$(git rev-parse HEAD)" \
#     -t mytel-remote:1.0.5 .
#
# No secret enters an image layer: every per-installation secret (application
# key, server-link secret, Ed25519 key pair) is generated at first start into
# the /data volume by docker/entrypoint.sh.
#
# Derived from the CortenDesk Dockerfile and docker/ folder
# (https://github.com/marcpope/cortendesk, AGPL-3.0, Marc Pope and contributors).

# Build images. Override with digests to pin a build exactly.
ARG RUST_IMAGE=rust:1.100-alpine
ARG COMPOSER_IMAGE=composer:2
ARG NODE_IMAGE=node:24-alpine
ARG PHP_IMAGE=php:8.5-fpm-alpine
# Parallelism of the compile steps. The image must build on a small machine
# (peak memory below about 1.5 GiB); raise these only where more memory is
# certain to be available.
ARG JOBS=1

# ---- stage 1: the ID and relay servers ---------------------------------------
# Built from the vendored source of upstream/cortendesk-server (AGPL-3.0, a
# fork of rustdesk-server) as static musl binaries, so nothing is copied out of
# a third-party image. Upstream cross-compiles them; here the stage runs
# natively on the build platform, so an arm64 image is built on (or emulated
# as) arm64.
FROM ${RUST_IMAGE} AS server
ARG JOBS=1

# libs/hbb_common is a git submodule of that tree and the git subtree import in
# this repository does not carry it, so it is fetched at the commit the tree
# pins. Override only together with a matching Cargo.lock.
ARG HBB_COMMON_REPOSITORY=https://github.com/rustdesk/hbb_common
ARG HBB_COMMON_COMMIT=229b904508364c8997aad0fb5af57effac859f60

# git fetches the submodule. gcc, musl-dev and make compile the C libraries the
# crate links (vendored OpenSSL, libsodium, zstd, SQLite); perl runs OpenSSL's
# Configure. Neither protoc nor cmake is needed: the protobuf code generator is
# pure Rust (protobuf-codegen) and no dependency uses cmake.
RUN apk add --no-cache git gcc musl-dev make perl

# MyTel Remote's own changes to that library, each a patch of the pinned commit,
# applied in file name order. The first drops `default_net`, whose repository
# states no licence. Override the commit only together with these patches and
# a matching Cargo.lock.
COPY docker/patches/hbb_common/ /build/patches/hbb_common/

WORKDIR /build/cortendesk-server
COPY upstream/cortendesk-server/ ./

RUN rm -rf libs/hbb_common \
    && git init -q libs/hbb_common \
    && git -C libs/hbb_common remote add origin "$HBB_COMMON_REPOSITORY" \
    && git -C libs/hbb_common fetch -q --depth 1 origin "$HBB_COMMON_COMMIT" \
    && git -C libs/hbb_common checkout -q --detach FETCH_HEAD \
    && [ "$(git -C libs/hbb_common rev-parse HEAD)" = "$HBB_COMMON_COMMIT" ] \
    && git -C libs/hbb_common apply --ignore-whitespace --whitespace=nowarn /build/patches/hbb_common/*.patch \
    && rm -rf libs/hbb_common/.git

# The sqlx macros check their SQL against a database at compile time; the
# working database shipped in the tree has that schema. It is build input only
# and never reaches an image: just the three binaries leave this stage.
ENV DATABASE_URL=sqlite:///build/cortendesk-server/db_v2.sqlite3

RUN --mount=type=cache,target=/usr/local/cargo/registry \
    --mount=type=cache,target=/build/target \
    cargo build --release --locked --bins -j "$JOBS" \
    && mkdir -p /build/out \
    && cp target/release/hbbs target/release/hbbr target/release/cortendesk-utils /build/out/

# ---- stage 2: Composer production dependencies -------------------------------
FROM ${COMPOSER_IMAGE} AS deps

WORKDIR /app
COPY upstream/cortendesk/composer.json upstream/cortendesk/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY upstream/cortendesk/ ./
# The storage/cache skeleton must exist for artisan package:discover (git
# doesn't track empty directories, so don't trust the checkout).
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/testing \
        storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache \
    && composer dump-autoload --optimize --no-dev

# ---- stage 3: the native browser client --------------------------------------
# The committed public/rdclient is replaced by a fresh build of webclient/
# (esbuild; the build has no network step beyond npm ci).
FROM ${NODE_IMAGE} AS webclient

WORKDIR /build/webclient
COPY upstream/cortendesk/webclient/package.json upstream/cortendesk/webclient/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY upstream/cortendesk/webclient/ ./
# esbuild.mjs writes to ../public/rdclient relative to this directory.
RUN npm run build

# ---- stage 4: core runtime (php-fpm + nginx under supervisord) ---------------
# Everything the application needs; `runtime` below adds the deployment files
# and the management CLI. Building with --target core gives an image that can
# be tested before installer/ exists.
FROM ${PHP_IMAGE} AS core
ARG JOBS=1

ARG SERVER_VERSION=1.5.1

# Refuse a base image older than the last PHP security fix, so a stale cached
# base fails the build instead of shipping. 8.5.13 is the 2026-11-19 security
# release; raise this with each PHP advisory.
RUN php -r 'exit(version_compare(PHP_VERSION, "8.5.13", ">=") ? 0 : 1);' \
    || { echo "PHP $(php -r 'echo PHP_VERSION;') is older than 8.5.13; pull a newer base" >&2; exit 1; }

# ftp is the off-site backup copy in Settings -> Backups; the base image does
# not ship it. Built standalone it has no TLS unless --with-ftp-ssl is given,
# hence the configure step and openssl-dev at build time.
# OPcache is built into PHP 8.5, so it is not in this list.
# su-exec is the tiny static helper the entry point uses to drop to www-data
# (BusyBox setpriv in this image cannot change the uid).
# apk upgrade takes Alpine's security fixes: the base image keeps the package
# versions it was built with (musl, curl, expat and so on).
RUN apk upgrade --no-cache \
    && apk add --no-cache nginx supervisor icu-libs gettext curl su-exec \
    && apk add --no-cache --virtual .build-deps icu-dev openssl-dev \
    && docker-php-ext-configure ftp --with-ftp-ssl \
    && docker-php-ext-install -j "$JOBS" pdo_mysql bcmath intl ftp \
    && apk del .build-deps

# Same guard for nginx, which comes from the Alpine repos. 1.30.7 fixes
# CVE-2026-113425 and the advisories of its release; raise this with each
# nginx advisory.
RUN v="$(nginx -v 2>&1 | sed 's|.*nginx/||')" \
    && [ "$(apk version -t "$v" 1.30.7)" != "<" ] \
    || { echo "nginx $v is older than 1.30.7; pull a newer base" >&2; exit 1; }

WORKDIR /app
COPY --from=deps /app /app
# Replace the committed browser client with the build from stage 3. The build
# writes code only: the mark beside the product name, which the top bar of a
# session, the connect card and the share page load, is a file of the tree
# (written there by the brand build) and goes in beside the code.
RUN rm -rf /app/public/rdclient
COPY --from=webclient /build/public/rdclient /app/public/rdclient
COPY upstream/cortendesk/public/rdclient/logo.png /app/public/rdclient/logo.png
COPY --from=server /build/out/hbbs /build/out/hbbr /build/out/cortendesk-utils /usr/local/bin/

# The notices of everything this image is built from, beside the licence text
# of the console (/app/LICENSE): AGPL-3.0, section 4. The statement of
# modifications of the console goes beside them: section 5(a). The cache of
# registry answers and the dependency lists and lock evidence of the native
# clients stay out of the build context (Dockerfile.dockerignore): no native
# client is in this image.
COPY THIRD_PARTY_NOTICES.md /app/THIRD_PARTY_NOTICES.md
COPY upstream/cortendesk/CHANGES.md /app/CONSOLE-CHANGES.md
COPY licenses/ /app/licenses/

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-mytel-remote.ini
COPY docker/nginx.conf.template /etc/mytel-remote/nginx.conf.template
COPY docker/run-nginx.sh /etc/mytel-remote/run-nginx.sh
COPY docker/supervisord.conf.template /etc/mytel-remote/supervisord.conf.template
COPY docker/rustdesk-server.conf /etc/mytel-remote/rustdesk-server.conf
COPY docker/entrypoint.sh /entrypoint.sh

# File modes of a checkout depend on the build host (a Windows mount reports
# every file as 777), so they are normalised here instead of being trusted.
# /data and the writable framework directories belong to the runtime user.
RUN find /app -type d -exec chmod 755 {} + \
    && find /app -type f -exec chmod 644 {} + \
    && chmod 755 /app/artisan \
    && chmod 755 /usr/local/bin/hbbs /usr/local/bin/hbbr /usr/local/bin/cortendesk-utils /entrypoint.sh \
    && mkdir -p /data /run/mytel-remote \
    && chown -R www-data:www-data /data /app/storage /app/bootstrap/cache /run/mytel-remote

# Container defaults only — no secret. The entry point derives APP_URL and the
# database connection from the customer's MYTEL_REMOTE_* settings at start, so
# neither has a default here (a default could not be told from an override).
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/data/console.sqlite \
    SESSION_DRIVER=database \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    CORTENDESK_NATIVE_WEBCLIENT=true \
    CORTENDESK_EMBEDDED_SERVER=true \
    CORTENDESK_DOCKER=1 \
    CORTENDESK_SERVER_VERSION=${SERVER_VERSION} \
    PHP_INI_SCAN_DIR=/usr/local/etc/php/conf.d:/run/mytel-remote/php-conf.d

# 8080 console/API; 21115 NAT test, 21116 tcp+udp signalling, 21117 relay.
# 21118/21119 are the WebSocket pair: nginx bridges /ws/id and /ws/relay to
# them over loopback, so they need not be published.
EXPOSE 8080 21115 21116 21116/udp 21117 21118 21119
VOLUME /data

# Readiness, not only liveness: /health/ready also checks the database and the
# ID server and relay. An unhealthy container is reported, never restarted
# (the restart policy ignores the health status).
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 \
    CMD curl -fsS --noproxy '*' -o /dev/null http://127.0.0.1:8080/health/ready || exit 1

STOPSIGNAL SIGTERM
ENTRYPOINT ["/entrypoint.sh"]

# ---- stage 5: runtime ---------------------------------------------------------
# The deployment files and the management CLI travel inside the image, so the
# installer and `mytel-remote update` always get the files that match the
# image they belong to.
FROM core AS runtime

ARG VERSION=1.0.5
ARG VCS_REF=unknown
ARG BUILD_DATE=unknown
ARG SERVER_VERSION=1.5.1
ARG CONSOLE_VERSION=1.24.2

COPY docker/compose.yml docker/compose.mariadb.yml docker/compose.tls.yml \
     docker/compose.external-server.yml docker/Caddyfile docker/.env.example \
     /opt/mytel-remote/deploy/
COPY installer/mytel-remote /opt/mytel-remote/cli/mytel-remote
COPY installer/lib/ /opt/mytel-remote/cli/lib/

RUN find /opt/mytel-remote -type d -exec chmod 755 {} + \
    && find /opt/mytel-remote -type f -exec chmod 644 {} + \
    && chmod 755 /opt/mytel-remote/cli/mytel-remote

LABEL org.opencontainers.image.title="MyTel Remote" \
      org.opencontainers.image.description="Self-hosted remote desktop and remote support platform: web console, ID server and relay in one image. A product of MyTel.one." \
      org.opencontainers.image.vendor="MyTel.one" \
      org.opencontainers.image.authors="MyTel.one" \
      org.opencontainers.image.url="https://mytel.one" \
      org.opencontainers.image.version="${VERSION}" \
      org.opencontainers.image.revision="${VCS_REF}" \
      org.opencontainers.image.created="${BUILD_DATE}" \
      org.opencontainers.image.source="https://github.com/mytel-one/MytelRemot" \
      org.opencontainers.image.licenses="AGPL-3.0-only" \
      com.mytel.remote.server.version="${SERVER_VERSION}" \
      com.mytel.remote.console.version="${CONSOLE_VERSION}"
