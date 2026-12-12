@extends('layouts.app')

@section('title', __('common.overview'))

@section('content')
    @if (\App\Livewire\SetupWizard::shouldPrompt(auth()->user()))
        <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
            <i class="ri-guide-line fs-20"></i>
            <div class="flex-grow-1"><strong>{{ __('overview.connect_your_first_device') }}</strong> {{ __('overview.setup_guide_provides_exact_rustdesk') }}</div>
            <a href="{{ route('setup') }}" class="btn btn-sm btn-primary">{{ __('overview.open_setup_guide') }}</a>
        </div>
    @endif
    {{-- Only shown to someone who can actually fix it. Everything listed here
         is a feature that exists and silently cannot run without a relay. --}}
    @if (auth()->user()?->consoleAllows('setting', 'rw') && ! app(\App\Services\MailSettings::class)->isEnabled())
        <div class="alert alert-warning d-flex align-items-start gap-2">
            <i class="ri-mail-close-line fs-20"></i>
            <div class="flex-grow-1">
                <strong>{{ __('overview.email_is_not_configured') }}</strong>
                {{ __('overview.user_invitations_cannot_be_sent') }}
                <a href="{{ route('settings', ['tab' => 'email']) }}" class="alert-link">{{ __('overview.set_up_smtp') }}</a>.
            </div>
        </div>
    @endif

    @livewire(App\Livewire\LiveStats::class)

    @php
        // With a path mix the bar chart gives up two columns and the path mix
        // gets its own card beside the platforms one, so the row is no taller
        // than the bar chart and the cards below move up.
        $pathTotal = $pathMix ? array_sum($pathMix) : 0;
        $pathTones = ['relay' => 'rd-tone-amber', 'direct' => 'rd-tone-green', 'lan' => 'rd-tone-blue', 'unknown' => 'rd-tone-muted'];
        $pathIcons = ['relay' => 'ri-server-line', 'direct' => 'ri-arrow-left-right-line', 'lan' => 'ri-router-line', 'unknown' => 'ri-question-line'];
        $pathHints = [
            'relay' => __('overview.path_relay_short'),
            'direct' => __('overview.path_direct_short'),
            'lan' => __('overview.path_lan_short'),
            'unknown' => __('overview.path_unknown_short'),
        ];
        $hasPaths = $connectionSeries !== null && $pathTotal > 0;
    @endphp
    <div class="row rd-row-equal">
        @if ($connectionSeries !== null)
        <div class="{{ $hasPaths ? 'col-xl-6' : 'col-xl-8' }}">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center gap-2">
                    <div class="min-width-0">
                        <h2 class="card-title">{{ __('common.connections') }}</h2>
                        <div class="rd-card-sub">{{ __('overview.sessions_per_day_by_type', ['days' => $range]) }}</div>
                    </div>
                    <div class="rd-card-actions">
                        <div class="rd-seg" role="group" aria-label="{{ __('overview.chart_range') }}">
                            @foreach ($ranges as $r)
                                <a href="{{ route('overview', ['range' => $r]) }}"
                                   class="rd-seg-item {{ $r === $range ? 'active' : '' }}"
                                   @if ($r === $range) aria-current="true" @endif>{{ \App\Support\Locale::isPersian() ? __('overview.range_days', ['count' => $r]) : $r.'D' }}</a>
                            @endforeach
                        </div>
                        <a href="{{ route('logs.connections') }}" class="fs-13">{{ __('overview.view_log') }}</a>
                    </div>
                </div>
                <div class="card-body">
                    <div id="chart-connections" style="min-height: 300px;"></div>
                </div>
            </div>
        </div>
        @endif

        <div class="{{ $hasPaths ? 'col-md-6 col-xl-3' : ($connectionSeries !== null ? 'col-xl-4' : 'col-12') }}">
            @php
                $platformTotal = array_sum($platformMix['values']);
                // Same order as the chart series palette in the script below.
                $platformTones = ['rd-tone-blue', 'rd-tone-accent', 'rd-tone-teal', 'rd-tone-purple', 'rd-tone-amber'];
            @endphp
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">{{ __('overview.device_platforms') }}</h2>
                    <div class="rd-card-sub">{{ trans_choice('overview.share_of_count_device', $platformTotal) }}</div>
                </div>
                <div class="card-body">
                    @if ($platformTotal > 0)
                        <div class="rd-donut">
                            <div id="chart-platforms" class="rd-donut-chart"></div>
                            <ul class="rd-legend rd-donut-legend">
                                @foreach ($platformMix['labels'] as $i => $label)
                                    <li class="rd-legend-item {{ $platformTones[$i % count($platformTones)] }}">
                                        <span class="rd-legend-swatch"></span>
                                        <span class="rd-legend-label">{{ $label }}</span>
                                        <span class="rd-legend-count">{{ \App\Support\Locale::number($platformMix['values'][$i]) }}</span>
                                        <span class="rd-legend-pct">{{ \App\Support\Locale::percent(round($platformMix['values'][$i] / $platformTotal * 100)) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        {{-- The chart container still ships so the script has a stable
                             hook; it is simply not rendered into while empty. --}}
                        <div id="chart-platforms" class="d-none"></div>
                        <div class="rd-empty">
                            <div class="rd-empty-icon"><i class="ri-computer-line"></i></div>
                            <p class="rd-empty-title">{{ __('overview.no_devices_yet') }}</p>
                            <p class="rd-empty-text">{{ __('overview.platform_mix_appears_once_rustdesk') }}</p>
                            <a href="{{ route('devices') }}" class="btn btn-sm btn-outline-light">{{ __('overview.go_to_devices') }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($hasPaths)
            {{-- How those sessions got through (issue #130). --}}
            <div class="col-md-6 col-xl-3">
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center gap-2">
                        <div class="min-width-0">
                            <h2 class="card-title">{{ __('overview.how_sessions_connected') }}</h2>
                            <div class="rd-card-sub">{{ __('overview.sessions_last_days', ['days' => $range]) }}</div>
                        </div>
                    </div>
                    <div class="card-body d-flex flex-column">
                        {{-- One row per path, bar = share of all sessions; each row
                             opens the connection log filtered to that path. --}}
                        <ul class="rd-pathlist">
                            @foreach ($pathMix as $key => $count)
                                <li class="{{ $pathTones[$key] }}">
                                    <a href="{{ route('logs.connections', ['path' => $key, 'dateFrom' => $pathFrom]) }}" class="rd-pathlist-row">
                                        <span class="rd-avatar rd-avatar-lg"><i class="{{ $pathIcons[$key] }}"></i></span>
                                        <span class="rd-pathlist-body">
                                            <span class="rd-barlist-head">
                                                <span class="rd-barlist-label">{{ __('logs.path_'.$key) }}</span>
                                                <span class="rd-barlist-count">{{ \App\Support\Locale::number($count) }}</span>
                                                <span class="rd-barlist-pct">{{ \App\Support\Locale::percent(round($count / $pathTotal * 100)) }}</span>
                                            </span>
                                            <span class="rd-pathlist-hint">{{ $pathHints[$key] }}</span>
                                            {{-- No fill at all for a path nobody used: the track has a
                                                 minimum width of its own and would draw a stray tick. --}}
                                            <span class="rd-barlist-track">
                                                @if ($count > 0)<span class="rd-barlist-fill" style="width: {{ round($count / $pathTotal * 100, 1) }}%"></span>@endif
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        {{-- The card is as tall as the chart beside it; this sits under
                             the rows, at its foot. --}}
                        <div class="mt-auto pt-3">
                            <a href="{{ route('logs.connections', ['dateFrom' => $pathFrom]) }}" class="btn btn-sm btn-outline-light">{{ __('overview.view_connection_log_2') }}</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @php
        // Every audit-derived panel is permission-gated. The remaining fleet
        // card widens when Logs access is absent.
        $hasAudit = $connectionSeries !== null;
        $hasAlerts = $recentAlarms !== null;
    @endphp
    <div class="row rd-row-equal">
        @if ($hasAudit)
        <div class="{{ $hasAlerts ? 'col-xl-6' : 'col-xl-7' }}">
            @livewire(App\Livewire\ActiveSessions::class)
        </div>
        @endif

        <div class="{{ ! $hasAudit ? 'col-12' : ($hasAlerts ? 'col-xl-3' : 'col-xl-5') }}">
            @php
                $versionTotal = array_sum($versionCounts['values']);
                $versionMax = $versionCounts['values'] ? max($versionCounts['values']) : 0;
            @endphp
            <div class="card">
                {{-- Title and subtitle only. The card is one column of three, and a
                     third item in this header pushed the Persian link onto a
                     third line. --}}
                <div class="card-header">
                    <h2 class="card-title">{{ __('overview.client_versions') }}</h2>
                    <div class="rd-card-sub">{{ $versionTotal > 0 ? __('overview.top_versions_in_use', ['count' => count($versionCounts['labels'])]) : __('overview.reported_on_each_heartbeat') }}</div>
                </div>
                {{-- The row stretches this card to the height of its tallest
                     sibling (active sessions), so the list is top-aligned and
                     the one action of the card sits at its foot. --}}
                <div class="card-body d-flex flex-column">
                    <div id="chart-versions">
                        @if ($versionTotal > 0)
                            <ul class="rd-barlist">
                                @foreach ($versionCounts['labels'] as $i => $label)
                                    @php $count = $versionCounts['values'][$i]; @endphp
                                    <li class="rd-barlist-item rd-tone-blue">
                                        <div class="rd-barlist-head">
                                            <span class="rd-barlist-label">{{ $label }}</span>
                                            <span class="rd-barlist-count">{{ \App\Support\Locale::number($count) }}</span>
                                            <span class="rd-barlist-pct">{{ \App\Support\Locale::percent(round($count / $versionTotal * 100)) }}</span>
                                        </div>
                                        <div class="rd-barlist-track">
                                            <div class="rd-barlist-fill" style="width: {{ $versionMax > 0 ? round($count / $versionMax * 100, 1) : 0 }}%"></div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="rd-empty">
                                <div class="rd-empty-icon"><i class="ri-download-2-line"></i></div>
                                <p class="rd-empty-title">{{ __('overview.no_client_versions_reported') }}</p>
                                <p class="rd-empty-text">{{ __('overview.clients_report_their_version_on') }}</p>
                            </div>
                        @endif
                    </div>
                    <div class="mt-auto pt-3">
                        <a href="{{ route('devices') }}" class="btn btn-sm btn-outline-light">{{ __('overview.all_devices') }}</a>
                    </div>
                </div>
            </div>

        </div>

        @if ($hasAlerts)
            <div class="col-xl-3">
                <div class="card">
                    {{-- Same header as Client Versions, and for the same reason. --}}
                    <div class="card-header">
                        <h2 class="card-title">{{ __('overview.alerts') }}</h2>
                        <div class="rd-card-sub">{{ __('overview.last_24_hours') }}</div>
                    </div>
                    <div class="card-body d-flex flex-column">
                        @if (count($recentAlarms) > 0)
                            {{-- The name of an alarm is a short sentence and is longer
                                 than this column on many screens: it wraps here, it is
                                 never cut. --}}
                            <ul class="rd-feed">
                                @foreach ($recentAlarms as $alarm)
                                    @php
                                        $tone = match ($alarm->typeSeverity()) {
                                            'danger' => 'rd-tone-red',
                                            'warning' => 'rd-tone-amber',
                                            default => 'rd-tone-muted',
                                        };
                                    @endphp
                                    <li class="rd-feed-item">
                                        <span class="rd-avatar {{ $tone }}"><i class="ri-alarm-warning-line"></i></span>
                                        <div class="min-width-0">
                                            <span class="rd-cell-title">{{ $alarm->typeLabel() }}</span>
                                            <span class="rd-cell-sub">
                                                @if ($alarm->rustdesk_id === \App\Models\AlarmLog::CONSOLE_SOURCE)
                                                {{ __('common.console') }}
                                            @else
                                                {{ \App\Support\Locale::identifier($alarm->rustdesk_id) }}
                                            @endif
                                                · <span title="{{ \App\Support\Locale::title($alarm->created_at) }}">{{ $alarm->created_at?->diffForHumans(short: true) }}</span>
                                            </span>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="mt-auto pt-3">
                                <a href="{{ route('logs.alarms') }}" class="btn btn-sm btn-outline-light">{{ __('overview.alarm_log') }}</a>
                            </div>
                        @else
                            <div class="rd-empty">
                                <div class="rd-empty-icon"><i class="ri-shield-check-line"></i></div>
                                <p class="rd-empty-title">{{ __('overview.nothing_to_report') }}</p>
                                <p class="rd-empty-text">{{ __('overview.no_alarms_have_been_raised') }}</p>
                                <a href="{{ route('logs.alarms') }}" class="btn btn-sm btn-outline-light">{{ __('overview.open_alarm_log') }}</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="{{ \App\Support\Asset::url('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
<script>
(function () {
    "use strict";

    var connectionData = @json($connectionSeries);
    var platformData = @json($platformMix);
    var hasPlatformData = platformData.values.length > 0;
    var totalLabels = @json(['devices' => __('common.devices')]);

    // Persian writes its numbers in its own digits. Locale::numberFormat()
    // hands that format over; null means the language has none, and every
    // number is written as it is.
    var numberFormat = @json(\App\Support\Locale::numberFormat());

    // Persian reads the chart from the right, the way it reads the card: the
    // oldest day stands at the right edge and the value axis beside it.
    var chartRtl = @json(\App\Support\Locale::isPersian());

    function numberText(value) {
        var parts = String(value).split(".");
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, numberFormat.thousands);

        return parts.join(numberFormat.decimal).replace(/\d/g, function (d) { return numberFormat.digits[Number(d)]; });
    }

    var charts = [];

    // The palette lives in cortendesk.css as custom properties; ApexCharts
    // cannot read those itself, so they are resolved off the root element on
    // every render — which is also how the light/dark flip stays in sync.
    // Series order matches the design system: blue, accent, teal, purple, amber.
    function theme() {
        var css = getComputedStyle(document.documentElement);
        var token = function (name) { return css.getPropertyValue(name).trim(); };

        return {
            series: ["--rd-blue", "--rd-accent-ink", "--rd-teal", "--rd-purple", "--rd-amber"].map(token),
            ink: token("--rd-ink"),
            muted: token("--rd-ink-muted"),
            grid: token("--rd-border"),
            surface: token("--rd-surface"),
            mode: document.documentElement.getAttribute("data-bs-theme") === "light" ? "light" : "dark"
        };
    }

    function baseOptions(t) {
        return {
            chart: { fontFamily: "inherit", foreColor: t.muted, toolbar: { show: false }, background: "transparent" },
            grid: { borderColor: t.grid, strokeDashArray: 3 },
            tooltip: { theme: t.mode },
            legend: { labels: { colors: t.muted }, markers: { size: 5 } },
            dataLabels: { enabled: false }
        };
    }

    function render() {
        charts.forEach(function (c) { c.destroy(); });
        charts = [];
        var t = theme();

        if (connectionData) {
            // Daily connections, stacked by type. Bars thin out as the range
            // grows so 90 days stays readable; a hairline gap separates them.
            var days = connectionData.labels.length;
            var connEl = document.querySelector("#chart-connections");

            // ApexCharts draws the first category on the left in every
            // language, so a right-to-left chart is fed newest first.
            var labels = connectionData.labels.slice();
            var dates = (connectionData.dates || []).slice();
            var series = connectionData.series.map(function (s) { return { name: s.name, data: s.data.slice() }; });
            if (chartRtl) {
                labels.reverse();
                dates.reverse();
                series.forEach(function (s) { s.data.reverse(); });
            }

            // Which days carry a label: the first and the last always, and as
            // many in between as fit at about 62px a label. ApexCharts spaces
            // its ticks from the first category only, which leaves the last
            // day unlabelled, so every day is ticked and the rest are blanked
            // by the label formatter below.
            var plot = Math.max(120, (connEl.clientWidth || 600) - 50);
            var step = Math.max(1, Math.ceil(62 / (plot / Math.max(1, days - 1))));
            var gaps = Math.max(1, Math.floor((days - 1) / step));
            var shown = {};
            for (var i = 0; i < gaps; i++) shown[labels[i * step]] = true;
            shown[labels[days - 1]] = true;

            // The step of the value axis: a whole number that reaches the
            // tallest day in five steps, and never less than one.
            var tallest = 0;
            series.forEach(function (s) { s.data.forEach(function (v) { if (v > tallest) tallest = v; }); });
            var valueStep = Math.max(1, Math.ceil(tallest / 5));

            var conn = new ApexCharts(connEl, Object.assign(baseOptions(t), {
                chart: Object.assign(baseOptions(t).chart, { type: "bar", height: 300, stacked: true }),
                series: series,
                colors: t.series.slice(0, 3),
                // Room at both ends of the plot: a day's label is wider than
                // its band, and the label of the first day was cut by the
                // edge of the chart.
                grid: Object.assign(baseOptions(t).grid, { padding: { left: 18, right: 18 } }),
                plotOptions: { bar: {
                    columnWidth: days > 60 ? "80%" : (days > 20 ? "62%" : "45%"),
                    borderRadius: 3,
                    borderRadiusApplication: "end",
                    borderRadiusWhenStacked: "last"
                } },
                stroke: { show: true, width: 2, colors: [t.surface] },
                xaxis: {
                    categories: labels,
                    tickAmount: days - 1,
                    axisBorder: { color: t.grid },
                    axisTicks: { show: false },
                    // (The size of these labels is set in cortendesk.css, with the
                    // rest of the chart's text; an option here would not win.)
                    labels: { rotate: 0, hideOverlappingLabels: true,
                        formatter: function (value) { return shown[value] ? value : ""; } }
                },
                // The value axis is divided into five equal steps and its top is
                // raised to a whole multiple of the step: left to its own scale
                // it ticked 0 to 9 eleven times and, every tick rounded, wrote
                // the same number twice. With no sessions at all the range is 0
                // to 4, as before. The tick formatter is also the one that writes
                // the values in the tooltip; Persian names the day of a bar in
                // full in it. The tooltip takes its own day: the axis labels
                // above are blanked.
                tooltip: Object.assign(baseOptions(t).tooltip, {
                    x: { formatter: function (value, opts) { return dates.length ? dates[opts.dataPointIndex] : labels[opts.dataPointIndex]; } }
                }),
                yaxis: {
                    min: 0,
                    max: valueStep * 5,
                    tickAmount: 5,
                    opposite: chartRtl,
                    labels: { formatter: function (v) { return numberFormat ? numberText(Math.round(v)) : Math.round(v); } }
                },
                legend: Object.assign(baseOptions(t).legend, { position: "bottom", horizontalAlign: chartRtl ? "right" : "left", offsetY: 4 })
            }));
            charts.push(conn);
        }

        // Platform donut: wide hole carrying the total; identity is carried by
        // the .rd-legend list beside it, so Apex's own legend stays off.
        if (hasPlatformData) {
            var plat = new ApexCharts(document.querySelector("#chart-platforms"), Object.assign(baseOptions(t), {
                chart: Object.assign(baseOptions(t).chart, { type: "donut", height: 240 }),
                series: platformData.values,
                labels: platformData.labels,
                // In Persian the tooltip writes the platform's share in its digits
                // (the default title, "name: ", stays as it is).
                tooltip: Object.assign(baseOptions(t).tooltip, numberFormat ? { y: {
                    formatter: numberText,
                    title: { formatter: function (name) { return name ? name + ":  " : ""; } }
                } } : {}),
                colors: t.series.slice(0, platformData.labels.length),
                stroke: { width: 2, colors: [t.surface] },
                plotOptions: { pie: { donut: { size: "78%", labels: { show: true,
                    // The value in the hole is the total, or the share of the segment under the pointer.
                    name: { fontSize: "12px", color: t.muted, offsetY: 20 },
                    value: Object.assign({ fontSize: "26px", fontWeight: 600, color: t.ink, offsetY: -14 },
                        numberFormat ? { formatter: numberText } : {}),
                    total: { show: true, label: totalLabels.devices, color: t.muted, fontSize: "12px", formatter: function (w) {
                        var total = w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0);

                        return numberFormat ? numberText(total) : total;
                    } }
                } } } },
                legend: { show: false }
            }));
            charts.push(plat);
        }

        charts.forEach(function (c) { c.render(); });
    }

    render();

    // The tick budget above is width-derived, so a resize (or a phone turning
    // sideways) has to recompute it. Debounced — Apex resizes the SVG itself.
    var resizeTimer;
    window.addEventListener("resize", function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(render, 250);
    });

    // Re-render with the right mode colors when the topbar theme toggle flips.
    new MutationObserver(function (muts) {
        muts.forEach(function (m) { if (m.attributeName === "data-bs-theme") render(); });
    }).observe(document.documentElement, { attributes: true });
})();
</script>
@endpush
