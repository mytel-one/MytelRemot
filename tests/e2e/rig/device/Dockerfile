# Test device: the official RustDesk Linux client on a virtual X display.
# It registers with a MyTel Remote server like a real customer computer and can be
# controlled from the browser client. Used only for end-to-end tests. Never shipped.
FROM ubuntu:24.04

ARG RUSTDESK_VERSION=1.5.5
ARG RUSTDESK_SHA256=351ad84e10042e061170287ef5332c9fd8d2c8a41596441ea1fefbc452f4f26f
ENV DEBIAN_FRONTEND=noninteractive
ENV DISPLAY=:99

# The base image carries no CA certificates; borrow the bundle from an image that has one.
COPY --from=alpine:3.22 /etc/ssl/certs/ca-certificates.crt /etc/ssl/certs/ca-certificates.crt

# Plain-HTTP mirrors are unreachable on some networks; use HTTPS for the Ubuntu archive.
RUN sed -i 's|http://archive.ubuntu.com|https://archive.ubuntu.com|g; s|http://security.ubuntu.com|https://security.ubuntu.com|g' \
        /etc/apt/sources.list.d/ubuntu.sources

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        xvfb x11-utils xdotool x11-xserver-utils fluxbox xterm fonts-dejavu-core \
        ca-certificates curl dbus at-spi2-core libgtk-3-0t64 libxcb-randr0 libxdo3 \
        libxfixes3 libxcb-shape0 libxcb-xfixes0 libasound2t64 libva2 libva-drm2 libva-x11-2 \
        libgstreamer-plugins-base1.0-0 gstreamer1.0-pipewire procps \
    && curl -fsSL -o /tmp/rustdesk.deb \
        "https://github.com/rustdesk/rustdesk/releases/download/${RUSTDESK_VERSION}/rustdesk-${RUSTDESK_VERSION}-x86_64.deb" \
    && echo "${RUSTDESK_SHA256}  /tmp/rustdesk.deb" | sha256sum -c - \
    && apt-get install -y --no-install-recommends /tmp/rustdesk.deb \
    && rm -f /tmp/rustdesk.deb \
    && rm -rf /var/lib/apt/lists/*

# The server process loads the tray library at start even without a tray.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libayatana-appindicator3-1 \
    && rm -rf /var/lib/apt/lists/*

# A plain root colour stops the window manager from showing a wallpaper warning dialog.
RUN mkdir -p /root/.fluxbox \
    && printf 'session.screen0.rootCommand: xsetroot -solid "#10253c"\n' > /root/.fluxbox/init

# The dialog came up after all on 2026-12-11, on a real installation: it took the keyboard
# focus and swallowed the keystrokes of the test. A helper that does nothing cannot ask for
# a setter it does not find.
RUN printf '#!/bin/sh\nexit 0\n' > /usr/local/bin/fbsetbg && chmod 0755 /usr/local/bin/fbsetbg

COPY entrypoint.sh /usr/local/bin/rig-entrypoint.sh
RUN chmod 0755 /usr/local/bin/rig-entrypoint.sh

# up.sh rebuilds the image when this number is behind the one it holds.
LABEL mytel.rig.entrypoint="3"

HEALTHCHECK --interval=20s --timeout=5s --start-period=40s \
    CMD pgrep -f "rustdesk --server" >/dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/rig-entrypoint.sh"]
