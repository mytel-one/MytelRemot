@php
    $rdVer = @filemtime(public_path('rdclient/app.js')) ?: time();
    // The name as the lock-up of the browser client splits it: the first word, then the rest.
    $shareName = \App\Support\ProductName::for();
    $shareFirst = strtok($shareName, ' ') ?: $shareName;
    $shareRest = trim(substr($shareName, strlen($shareFirst)));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\Locale::direction(app()->getLocale()) }}" data-bs-theme="dark" data-rd-theme-pref="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('shares.page_title') }} | {{ \App\Support\ProductName::for() }}</title>
    <link rel="shortcut icon" href="{{ \App\Support\Asset::url('favicon.ico') }}">
    {{-- The mark of the tab in every form a browser or a home screen asks for, as on
         every other page: with the one file of the shortcut alone, a tab or a home
         screen that wants a PNG showed no mark of the product. --}}
    <link rel="icon" type="image/png" sizes="192x192" href="{{ \App\Support\Asset::url('assets/images/brand/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ \App\Support\Asset::url('assets/images/brand/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/vendor/remixicon/remixicon.css') }}">
    {{-- The faces of the console, for the rule below (see the browser client page). --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/mytel-fonts.css') }}">
    <link rel="stylesheet" href="/rdclient/app.css?v={{ $rdVer }}">
    <style>
        html, body { height: 100%; margin: 0; overflow: hidden; background: #000; }
        #rd-root { height: 100vh; height: 100dvh; }
        #cd-share-error { display: none; position: fixed; inset: 0; align-items: center; justify-content: center;
            color: #e8e8e8; font: 16px/1.5 system-ui, sans-serif; text-align: center; padding: 24px; }
        #cd-share-error.on { display: flex; }
        html[lang="fa"] #rd-root,
        html[lang="fa"] #cd-share-error { font-family: "Vazirmatn", "Roboto", Tahoma, "Segoe UI", sans-serif; }
        #cd-share-error img { display: block; margin: 0 auto 16px; }
        /* The wordmark in the face of the console's lock-up, not the system's. */
        #cd-share-error .rd-wordmark { margin: 0 0 12px; font-family: "Estedad", system-ui, sans-serif; font-size: 22px; font-weight: 700; letter-spacing: 0; }
        #cd-share-error .rd-share-links { margin: 20px 0 0; font-size: 14px; }
        #cd-share-error .rd-share-links a { margin: 0 10px; color: #7fb8ff; text-decoration: none; }
        #cd-share-error .rd-share-links a:hover, #cd-share-error .rd-share-links a:focus-visible { text-decoration: underline; }
    </style>
</head>
<body>
    {{-- The mark never stands alone (DEF-020): the box of a link that fails names the
         product too, the first word in the ink and the rest in the accent. --}}
    <div id="cd-share-error" role="alert">
        <div>
            <img src="/rdclient/logo.png" alt="" width="48" height="48">
            <p class="rd-wordmark" dir="auto">{{ $shareFirst }}@if ($shareRest) <span>{{ $shareRest }}</span>@endif</p>
            <p id="cd-share-error-text">{{ __('shares.link_invalid') }}</p>
            {{-- A way on: the stage is black and has nothing else to click. The site of the
                 vendor is the third way, where the brand configuration names one. --}}
            <p class="rd-share-links">
                <a href="{{ route('login') }}">{{ __('common.sign_in') }}</a>
                <a href="{{ route('downloads.index') }}">{{ __('common.client_downloads') }}</a>
                @include('layouts.partials.site-link')
            </p>
        </div>
    </div>
    <div id="rd-root">
        <div id="rd-toolbar"></div>
        <div id="rd-viewport">
            <canvas id="rd-canvas"></canvas>
            <div id="rd-stats"></div>
            <div id="rd-overlay"></div>
        </div>
    </div>

    <script>
        (function () {
            var token = (location.hash || '').replace(/^#/, '');
            var csrf = document.querySelector('meta[name="csrf-token"]').content;
            var fail = function (message) {
                if (message) document.getElementById('cd-share-error-text').textContent = message;
                document.getElementById('rd-root').style.display = 'none';
                document.getElementById('cd-share-error').classList.add('on');
            };
            if (!/^[a-f0-9]{64}$/.test(token)) { fail(); return; }
            fetch(@json(route('share.start', [], false)), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ token: token })
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (body) {
                    return r.ok ? body : Promise.reject(body.error || '');
                });
            }).then(function (info) {
                var c = info.client;
                window.__RD__ = {
                    peerId: c.peerId,
                    serverKeyB64: c.serverKeyB64,
                    wsIdUrl: c.wsIdUrl,
                    wsRelayUrl: c.wsRelayUrl,
                    myId: c.myId,
                    myName: c.myName,
                    signalToken: c.signalToken || '',
                    webrtc: c.webrtc || null,
                    version: @json(\App\Support\ProductVersion::current()),
                    productName: @json($shareName),
                    // The site of the vendor, under the mark of the connect card; empty hides the link.
                    website: @json((string) config('brand.website')),
                    messages: @json($messages),
                    workerUrl: '/rdclient/session.worker.js?v={{ $rdVer }}',
                    share: {
                        token: token,
                        session: info.session,
                        label: info.label,
                        deviceName: info.device_name,
                        expiresAt: info.expires_at,
                        pingSeconds: info.ping_seconds,
                        pingUrl: @json(route('share.ping', [], false)),
                        endUrl: @json(route('share.end', [], false)),
                        csrfToken: csrf
                    }
                };
                document.title = (info.device_name || info.label) + ' — ' + window.__RD__.productName;
                return import('/rdclient/app.js?v={{ $rdVer }}');
            }).catch(function (message) { fail(typeof message === 'string' ? message : ''); });
        })();
    </script>
</body>
</html>
