@php
    // What an audit row is about, by the code the console stores (ConsoleAudit::record),
    // shown as a name in the language of the console. A code is matched with "-" as with
    // "_": the console has written "address-book" as well as "address_book". A code that
    // has no name here is shown as it is stored.
    $targetNames = [
        'address_book' => __('logs.target_type_address_book'),
        'api_token' => __('logs.target_type_api_token'),
        'backup' => __('logs.target_type_backup'),
        'client_download' => __('logs.target_type_client_download'),
        'connection' => __('logs.target_type_connection'),
        'customer' => __('logs.target_type_customer'),
        'department' => __('logs.target_type_department'),
        'device' => __('logs.target_type_device'),
        'device_group' => __('logs.target_type_device_group'),
        'group' => __('logs.target_type_group'),
        'invitation' => __('logs.target_type_invitation'),
        'logs' => __('logs.target_type_logs'),
        'organization' => __('logs.target_type_organization'),
        'role' => __('logs.target_type_role'),
        'setting' => __('logs.target_type_settings'),
        'settings' => __('logs.target_type_settings'),
        'strategy' => __('logs.target_type_strategy'),
        'support_case' => __('logs.target_type_support_case'),
        'team' => __('logs.target_type_team'),
        'user' => __('logs.target_type_user'),
        'webhook' => __('logs.target_type_webhook'),
    ];
@endphp
<div>
    <div class="card">

        {{-- Toolbar --}}
        <div class="rd-toolbar">
            <div class="rd-toolbar-search">
                <div class="input-group">
                    <span class="input-group-text"><i class="ri-search-line"></i></span>
                    <input type="search" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other" class="form-control" placeholder="{{ \App\Support\SearchHint::placeholder(__('logs.search_operator_or_details')) }}"
                           wire:model.live.debounce.300ms="search">
                </div>
            </div>
            <select class="form-select rd-toolbar-filter" wire:model.live="action" aria-label="{{ __('common.action') }}">
                <option value="">{{ __('logs.all_actions') }}</option>
                @foreach ($actionGroups as $area => $actions)
                    <optgroup label="{{ $area }}">
                        @foreach ($actions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </optgroup>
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
                    <th>{{ __('logs.time') }}</th>
                    <th>{{ __('logs.operator') }}</th>
                    <th>{{ __('common.action') }}</th>
                    <th>{{ __('common.target') }}</th>
                    <th>{{ __('logs.details') }}</th>
                    <th>{{ __('common.ip') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($audits as $audit)
                    @php
                        $targetName = $targetNames[str_replace('-', '_', (string) $audit->target_type)] ?? $audit->target_type;
                        // The name of the action in the language of the console (the filter's
                        // catalogue); a code it does not know is written as it is.
                        $actionName = \App\Support\Label::get('audit_action', $audit->action, $audit->action);
                    @endphp
                    {{-- One line each: "demo-admin" broke at its hyphen and the times over
                         two lines, while the Details column had room to spare. --}}
                    <tr wire:key="a{{ $audit->id }}">
                        <td class="text-nowrap">
                            <span title="{{ \App\Support\Locale::title($audit->created_at) }}">{{ $audit->created_at?->diffForHumans() }}</span>
                        </td>
                        <td class="text-nowrap">
                            <span class="rd-cell">
                                <span class="rd-avatar rd-tone-purple">{{ strtoupper(substr($audit->username ?: '?', 0, 1)) }}</span>
                                <span class="min-width-0"><span class="rd-cell-title">{{ $audit->username }}</span></span>
                            </span>
                        </td>
                        <td>
                            {{-- The code stays as the hint: it is what the exports write. --}}
                            <span class="badge bg-secondary-subtle text-secondary" title="{{ $audit->action }}">{{ $actionName }}</span>
                        </td>
                        <td>
                            @if ($audit->target_type || $audit->target_id)
                                <span class="rd-cell-title">{{ $audit->target_id ?: '—' }}</span>
                                <span class="rd-cell-sub">{{ $targetName }}</span>
                            @else
                                —
                            @endif
                        </td>
                        {{-- The summary is an English sentence, on the Persian page too (the
                             console records it in English). An island of its own direction,
                             the quote that closes a name stays at its end, on one line or
                             wrapped. --}}
                        <td><bdi dir="ltr">{{ $audit->summary }}</bdi></td>
                        <td class="rd-mono text-nowrap">{{ $audit->ip ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="rd-empty-cell">
                            <div class="rd-empty">
                                <div class="rd-empty-icon"><i class="ri-history-line"></i></div>
                                <p class="rd-empty-title">{{ __('logs.no_audit_entries_match_your') }}</p>
                                <p class="rd-empty-text">{{ __('logs.changes_made_in_console_users') }}</p>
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
            @forelse ($audits as $audit)
                @php
                    $targetName = $targetNames[str_replace('-', '_', (string) $audit->target_type)] ?? $audit->target_type;
                    $actionName = \App\Support\Label::get('audit_action', $audit->action, $audit->action);
                @endphp
                <div class="rd-mini" wire:key="ma{{ $audit->id }}">
                    <div class="rd-mini-head">
                        <div class="min-width-0">
                            <span class="rd-mini-title">{{ $audit->username }}</span>
                            <span class="rd-mini-sub"><bdi dir="ltr">{{ $audit->summary }}</bdi></span>
                        </div>
                        <span class="badge bg-secondary-subtle text-secondary" title="{{ $audit->action }}">{{ $actionName }}</span>
                    </div>
                    <div class="rd-mini-foot">
                        <span class="rd-mini-sub">
                            @if ($audit->target_id){{ \App\Support\Locale::identifier($audit->target_id) }} · @endif{{ $targetName ?: '—' }}
                        </span>
                        <span class="rd-mini-sub text-end">
                            {{ \App\Support\Locale::identifier($audit->ip ?: '—') }} · {{ $audit->created_at?->diffForHumans(short: true) }}
                        </span>
                        {{-- The exact moment under the relative one: a phone has no hover for
                             the title the table gives its time cells. --}}
                        @if ($audit->created_at)
                            <span class="rd-mini-sub">{{ \App\Support\Locale::title($audit->created_at) }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="rd-empty">
                    <div class="rd-empty-icon"><i class="ri-history-line"></i></div>
                    <p class="rd-empty-title">{{ __('logs.no_audit_entries_match_your') }}</p>
                    <p class="rd-empty-text">{{ __('logs.changes_made_in_console_users') }}</p>
                    <button type="button" class="btn btn-sm btn-outline-light" wire:click="resetFilters">{{ __('common.clear_filters') }}</button>
                </div>
            @endforelse
        </div>

        <div class="rd-tablefoot">
            <span>{{ __('common.showing_from_to_of_total', ['from' => $audits->firstItem() ?? 0, 'to' => $audits->lastItem() ?? 0, 'total' => $audits->total()]) }}</span>
            {{ $audits->links() }}
        </div>
    </div>
</div>
