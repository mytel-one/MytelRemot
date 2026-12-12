<div>
    <div class="card">

        {{-- Toolbar --}}
        <div class="rd-toolbar">
            <div class="rd-toolbar-search">
                <div class="input-group">
                    <span class="input-group-text"><i class="ri-search-line"></i></span>
                    <input type="search" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other" class="form-control" placeholder="{{ \App\Support\SearchHint::placeholder(__('logs.search_device_id_from_path')) }}"
                           wire:model.live.debounce.300ms="search">
                </div>
            </div>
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
                    <th>{{ __('common.from') }}</th>
                    <th>{{ __('logs.direction') }}</th>
                    <th>{{ __('logs.path') }}</th>
                    <th>{{ __('logs.files') }}</th>
                    <th>{{ __('common.ip') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($transfers as $transfer)
                    <tr wire:key="t{{ $transfer->id }}">
                        <td class="text-nowrap">
                            <span title="{{ \App\Support\Locale::title($transfer->created_at) }}">{{ $transfer->created_at?->diffForHumans() }}</span>
                        </td>
                        <td><span class="fw-semibold">{{ $transfer->rustdesk_id }}</span></td>
                        {{-- One line: "Demo Administrator" broke over two, and made every row
                             as tall as two lines, while the path had room to spare. The
                             second line carries its own nowrap: the theme balances its
                             wrapping (text-wrap), which turns the cell's back off. --}}
                        <td class="text-nowrap">
                            <span class="rd-cell-title">{{ $transfer->from_peer ?: '—' }}</span>
                            <span class="rd-cell-sub text-nowrap">{{ $transfer->from_name }}</span>
                        </td>
                        <td>
                            @if ($transfer->direction === 1)
                                <span class="badge bg-warning-subtle text-warning"><i class="ri-arrow-down-line me-1"></i>{{ __('common.receive') }}</span>
                            @else
                                <span class="badge bg-info-subtle text-info"><i class="ri-arrow-up-line me-1"></i>{{ __('common.send') }}</span>
                            @endif
                        </td>
                        {{-- The path wraps rather than truncates (issue #144): it is the
                             one column worth the width. It is code, so it keeps its own
                             direction: in a right-to-left cell its leading slash was
                             drawn after the file name. --}}
                        <td class="w-100" style="min-width: 240px;">
                            @if ($transfer->isClipboard())
                                <span class="badge bg-secondary-subtle text-secondary me-1" title="{{ __('logs.copied_and_pasted_through_clipboard') }}">{{ __('common.clipboard') }}</span>
                            @endif
                            <span class="rd-mono text-break" dir="ltr" title="{{ $transfer->isClipboard() ? implode(', ', $transfer->fileNames()) : $transfer->path }}">{{ $transfer->pathLabel() ?: '—' }}</span>
                        </td>
                        <td>{{ \App\Support\Locale::number($transfer->file_count) }}</td>
                        <td class="rd-mono text-nowrap">{{ $transfer->ip ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="rd-empty-cell">
                            <div class="rd-empty">
                                <div class="rd-empty-icon"><i class="ri-file-transfer-line"></i></div>
                                <p class="rd-empty-title">{{ __('logs.no_file_transfers_match_your') }}</p>
                                <p class="rd-empty-text">{{ __('logs.files_moved_during_remote_session') }}</p>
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
            @forelse ($transfers as $transfer)
                <div class="rd-mini" wire:key="mt{{ $transfer->id }}">
                    {{-- The badge stays on the line of the title: the line under it names
                         who sent the files and needs the whole width of the card for a
                         name like "Demo Administrator". --}}
                    <div class="rd-mini-head align-items-center">
                        <span class="rd-mini-title">{{ $transfer->rustdesk_id }}</span>
                        @if ($transfer->direction === 1)
                            <span class="badge bg-warning-subtle text-warning"><i class="ri-arrow-down-line me-1"></i>{{ __('common.receive') }}</span>
                        @else
                            <span class="badge bg-info-subtle text-info"><i class="ri-arrow-up-line me-1"></i>{{ __('common.send') }}</span>
                        @endif
                    </div>
                    <span class="rd-mini-sub">{{ __('logs.from_peer', ['peer' => $transfer->from_peer ?: '—']) }}@if ($transfer->from_name) ({{ $transfer->from_name }})@endif</span>
                    {{-- The path wraps rather than truncating, as in the table: the file
                         name is the point of the row. The icon is an item of its own, on
                         the start side; the path is code and keeps its own direction. --}}
                    <div class="mt-2 d-flex align-items-start gap-2">
                        @if ($transfer->isClipboard())
                            <span class="badge bg-secondary-subtle text-secondary flex-shrink-0">{{ __('common.clipboard') }}</span>
                        @else
                            <i class="ri-file-line flex-shrink-0"></i>
                        @endif
                        <span class="rd-mono text-break" dir="ltr" title="{{ $transfer->isClipboard() ? implode(', ', $transfer->fileNames()) : $transfer->path }}">{{ $transfer->pathLabel() ?: '—' }}</span>
                    </div>
                    {{-- The exact moment under the relative one: a phone has no hover for
                         the title the table gives its time cells. --}}
                    <span class="rd-mini-sub">
                        {{ trans_choice('common.count_files', $transfer->file_count) }} ·
                        {{ \App\Support\Locale::identifier($transfer->ip ?: '—') }} ·
                        {{ $transfer->created_at?->diffForHumans(short: true) }}
                    </span>
                    @if ($transfer->created_at)
                        <span class="rd-mini-sub">{{ \App\Support\Locale::title($transfer->created_at) }}</span>
                    @endif
                </div>
            @empty
                <div class="rd-empty">
                    <div class="rd-empty-icon"><i class="ri-file-transfer-line"></i></div>
                    <p class="rd-empty-title">{{ __('logs.no_file_transfers_match_your') }}</p>
                    <p class="rd-empty-text">{{ __('logs.files_moved_during_remote_session') }}</p>
                    <button type="button" class="btn btn-sm btn-outline-light" wire:click="resetFilters">{{ __('common.clear_filters') }}</button>
                </div>
            @endforelse
        </div>

        <div class="rd-tablefoot">
            <span>{{ __('common.showing_from_to_of_total', ['from' => $transfers->firstItem() ?? 0, 'to' => $transfers->lastItem() ?? 0, 'total' => $transfers->total()]) }}</span>
            {{ $transfers->links() }}
        </div>
    </div>
</div>
