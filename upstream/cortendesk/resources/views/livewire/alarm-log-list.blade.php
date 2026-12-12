@php
    // What the Details column and the card show of a record, as [key, value] pairs.
    // AlarmLog::infoPairs() is the client's record as key/value pairs; the client
    // wraps what it has to say in one "message" pair, and alone that is shown as
    // the sentence, without its key. Text that is no JSON object is shown as it
    // is, with no key either (null).
    $alarmInfo = function ($alarm): array {
        $pairs = $alarm->infoPairs();

        if ($pairs === []) {
            return $alarm->info ? [[null, $alarm->info]] : [];
        }

        return array_keys($pairs) === ['message']
            ? [[null, $pairs['message']]]
            : array_map(fn ($value, $key) => [$key, $value], array_values($pairs), array_keys($pairs));
    };
@endphp
<div>
    <div class="card">

        {{-- Toolbar --}}
        <div class="rd-toolbar">
            <div class="rd-toolbar-search">
                <div class="input-group">
                    <span class="input-group-text"><i class="ri-search-line"></i></span>
                    <input type="search" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other" class="form-control" placeholder="{{ \App\Support\SearchHint::placeholder(__('logs.search_device_id_info')) }}"
                           wire:model.live.debounce.300ms="search">
                </div>
            </div>
            <select class="form-select rd-toolbar-filter" wire:model.live="type" aria-label="{{ __('logs.alarm_type') }}">
                <option value="">{{ __('logs.all_types') }}</option>
                @foreach ($types as $typ => $meta)
                    <option value="{{ $typ }}">{{ \App\Support\Label::get('alarm_type', $typ, $meta['label']) }}</option>
                @endforeach
            </select>
            <x-jalali-date-filter property="dateFromJalali" label="logs.from_date"><input type="date" class="form-control rd-toolbar-filter" wire:model.live="dateFrom" aria-label="{{ __('logs.from_date') }}"></x-jalali-date-filter>
            <x-jalali-date-filter property="dateToJalali" label="logs.to_date"><input type="date" class="form-control rd-toolbar-filter" wire:model.live="dateTo" aria-label="{{ __('logs.to_date') }}"></x-jalali-date-filter>
            {{-- The options say what the number counts, and on a phone the select keeps
                 the width of its text instead of stretching over a whole row. --}}
            <select class="form-select rd-toolbar-narrow rd-toolbar-rows" wire:model.live="perPage" aria-label="{{ __('logs.rows_per_page') }}">
                <option value="20">{{ trans_choice('common.count_rows', 20) }}</option>
                <option value="50">{{ trans_choice('common.count_rows', 50) }}</option>
                <option value="100">{{ trans_choice('common.count_rows', 100) }}</option>
            </select>
            <div class="rd-toolbar-actions">
                <button type="button" class="btn btn-outline-light" wire:click="resetFilters">{{ __('common.reset') }}</button>
                <button type="button" class="btn btn-outline-light" wire:click="export">
                    <i class="ri-download-2-line"></i>{{ __('common.export_csv') }}
                </button>
            </div>
        </div>

        {{-- Desktop table (md and up) --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('logs.when') }}</th>
                    <th>{{ __('common.device') }}</th>
                    <th>{{ __('common.type') }}</th>
                    <th>{{ __('logs.details') }}</th>
                    <th>{{ __('logs.conn') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($alarms as $alarm)
                    <tr wire:key="a{{ $alarm->id }}">
                        <td>
                            <span title="{{ \App\Support\Locale::title($alarm->created_at) }}">{{ $alarm->created_at?->diffForHumans() }}</span>
                        </td>
                        <td>
                            @if ($alarm->rustdesk_id === \App\Models\AlarmLog::CONSOLE_SOURCE)
                                <span class="badge bg-secondary-subtle text-secondary"><i class="ri-terminal-box-line me-1"></i>{{ __('common.console') }}</span>
                            @else
                                <span class="fw-semibold">
                                {{ $alarm->rustdesk_id === \App\Models\AlarmLog::CONSOLE_SOURCE ? __('common.console') : $alarm->rustdesk_id }}
                            </span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $alarm->typeSeverity() }}-subtle text-{{ $alarm->typeSeverity() }}">
                                <i class="ri-alarm-warning-line me-1"></i>{{ $alarm->typeLabel() }}
                            </span>
                        </td>
                        {{-- One pair that is "message" is the sentence alone: with its key in
                             front, "message: More than thirty failed attempts", the text
                             read as a field and its name. --}}
                        <td>
                            @if ($alarm->infoPairs() !== [])
                                <small class="d-inline-block text-truncate align-middle" style="max-width: 320px;"
                                       title="{{ $alarm->info }}">
                                    @foreach ($alarmInfo($alarm) as [$key, $value])
                                        <span class="me-2">@if ($key !== null)<span class="text-muted">{{ $key }}:</span> @endif{{ $value }}</span>
                                    @endforeach
                                </small>
                            @else
                                <span class="d-inline-block text-truncate align-middle" style="max-width: 320px;"
                                      title="{{ $alarm->info }}">{{ $alarm->info ?: '—' }}</span>
                            @endif
                        </td>
                        <td class="rd-mono">{{ $alarm->conn_id ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="rd-empty-cell">
                            <div class="rd-empty">
                                <div class="rd-empty-icon"><i class="ri-alarm-warning-line"></i></div>
                                <p class="rd-empty-title">{{ __('logs.no_alarms_match_your_filters') }}</p>
                                <p class="rd-empty-text">{{ __('logs.nothing_has_been_flagged_in') }}</p>
                                <button type="button" class="btn btn-sm btn-outline-light" wire:click="resetFilters">{{ __('common.clear_filters') }}</button>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile card list (below md) --}}
        <div class="d-md-none rd-cardlist">
            @forelse ($alarms as $alarm)
                <div class="rd-mini" wire:key="ma{{ $alarm->id }}">
                    <div class="rd-mini-head">
                        <span class="rd-mini-title">{{ $alarm->rustdesk_id }}</span>
                        <span class="badge bg-{{ $alarm->typeSeverity() }}-subtle text-{{ $alarm->typeSeverity() }}">
                            {{ $alarm->typeLabel() }}
                        </span>
                    </div>
                    <div class="mt-2">
                        {{-- The same text as the Details column, wrapped in full rather than
                             cut with an ellipsis: the card showed the raw JSON record. The
                             icon is an item of its own in a row with a gap, so it keeps
                             its distance from the text in either direction. --}}
                        @if ($alarm->info)
                            <div class="d-flex align-items-start gap-2">
                                <i class="ri-information-line flex-shrink-0"></i>
                                <small class="min-width-0 text-break">
                                    @foreach ($alarmInfo($alarm) as [$key, $value])
                                        <span class="d-inline-block me-2">@if ($key !== null)<span class="text-muted">{{ $key }}:</span> @endif{{ $value }}</span>
                                    @endforeach
                                </small>
                            </div>
                        @endif
                        <span class="rd-mini-sub">
                            @if ($alarm->conn_id){{ strtolower(__('logs.conn')) }} {{ \App\Support\Locale::identifier($alarm->conn_id) }} · @endif{{ $alarm->created_at?->diffForHumans(short: true) }}
                        </span>
                        {{-- The exact moment under the relative one: a phone has no hover for
                             the title the table gives its time cells. --}}
                        @if ($alarm->created_at)
                            <span class="rd-mini-sub">{{ \App\Support\Locale::title($alarm->created_at) }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rd-empty">
                    <div class="rd-empty-icon"><i class="ri-alarm-warning-line"></i></div>
                    <p class="rd-empty-title">{{ __('logs.no_alarms_match_your_filters') }}</p>
                    <p class="rd-empty-text">{{ __('logs.nothing_has_been_flagged_in') }}</p>
                    <button type="button" class="btn btn-sm btn-outline-light" wire:click="resetFilters">{{ __('common.clear_filters') }}</button>
                </div>
            @endforelse
        </div>

        <div class="rd-tablefoot">
            <span>{{ __('common.showing_from_to_of_total', ['from' => $alarms->firstItem() ?? 0, 'to' => $alarms->lastItem() ?? 0, 'total' => $alarms->total()]) }}</span>
            {{ $alarms->links() }}
        </div>
    </div>
</div>
