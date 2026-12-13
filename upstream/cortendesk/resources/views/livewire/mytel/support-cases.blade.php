<div>
    @include('livewire.mytel.partials.notice')

    {{-- Every list is built the same way: the page title already names it, so the card opens
         with the one sentence that says what it holds, and the "New …" button sits in the
         toolbar, where the house makes a toolbar action a full-width row on a phone. --}}
    <div class="card">
        <div class="card-header">
            <p class="rd-card-sub mb-0">{{ __('mytel.cases_hint') }}</p>
        </div>

        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_cases')])
            {{-- The status filter is named in the row: closed, "To do" on its own reads as a task
                 rather than as the filter that is on. The label and its select travel together,
                 so the one is never left at the end of a row without the other; the select keeps
                 the width of every toolbar filter, which holds the longest of its options. --}}
            <div class="d-flex align-items-center gap-1 flex-grow-1 flex-sm-grow-0">
                <label class="form-label mb-0 text-nowrap" for="mt-case-status-filter">{{ __('common.status') }}</label>
                <select id="mt-case-status-filter" class="form-select rd-toolbar-filter" wire:model.live="status">
                    <option value="open">{{ __('mytel.filter_open') }}</option>
                    <option value="done">{{ __('mytel.filter_done') }}</option>
                    <option value="all">{{ __('common.all_statuses') }}</option>
                    @foreach ($statuses as $value)
                        @if (in_array($value, \App\MyTel\Models\SupportCase::FILTERABLE_STATUSES, true))
                            <option value="{{ $value }}">{{ \App\MyTel\Models\SupportCase::labelFor($value) }}</option>
                        @endif
                    @endforeach
                </select>
            </div>
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
            @if ($canManage)
                <div class="rd-toolbar-actions">
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_case') }}
                    </button>
                </div>
            @endif
        </div>

        @php
            // An empty list says which of three things it is: nothing added yet, a queue with
            // nothing left to do while finished cases exist, or nothing that the search and the
            // status filter find.
            $empty = [
                'icon' => 'ri-customer-service-2-line',
                'title' => __('mytel.no_cases_yet'),
                'text' => __('mytel.cases_you_add_appear_here'),
                'action' => $canManage ? __('mytel.new_case') : null,
            ];
            if ($listState === 'queue') {
                $empty['title'] = __('mytel.no_cases_to_do');
                $empty['text'] = __('mytel.finished_cases_are_under_finished');
            } elseif ($listState === 'filtered') {
                $empty['title'] = __('mytel.no_cases_match');
                $empty['text'] = __('mytel.try_another_word_or_status');
                $empty['action'] = null;
            }
        @endphp

        {{-- Desktop table (md and up) --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('mytel.subject') }}</th>
                    <th>{{ __('mytel.customer') }}</th>
                    <th>{{ __('common.device') }}</th>
                    <th>{{ __('common.status') }}</th>
                    <th>{{ __('mytel.assignee') }}</th>
                    @if ($canManage)
                        <th class="text-end">{{ __('common.action') }}</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                {{-- Row actions: one flex row with a gap, so the last link ends flush with the
                     "Action" header whichever link is the last one for this row. --}}
                @foreach ($cases as $case)
                    <tr wire:key="c{{ $case->id }}">
                        <td>
                            <div class="min-width-0">
                                <span class="fw-medium text-break">{{ $case->subject }}</span>
                                {{-- A reference is read left to right, but its line belongs to the
                                     cell: the isolate is inside the line, not the line itself. --}}
                                @if ($case->ticket_ref)
                                    <span class="rd-cell-sub">{{ \App\Support\Locale::identifier($case->ticket_ref) }}</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $case->customer?->displayName() }}</td>
                        <td>
                            @if ($case->device)
                                <span class="text-nowrap">{{ \App\Support\Locale::identifier($case->device->rustdesk_id) }}</span>
                                <span class="rd-cell-sub">{{ $case->device->hostname }}</span>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $case->isOpen() ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }}">
                                {{ $case->statusLabel() }}
                            </span>
                        </td>
                        <td>{{ $case->assignee?->displayName() ?? '—' }}</td>
                        @if ($canManage)
                            <td class="text-end rd-rowact">
                                <span class="d-inline-flex gap-2">
                                    <a href="javascript:void(0);" class="rd-act" wire:click="edit({{ $case->id }})">{{ __('common.edit') }}</a>
                                    @if ($case->isOpen())
                                        <a href="javascript:void(0);" class="rd-act" wire:click="changeStatus({{ $case->id }}, '{{ \App\MyTel\Models\SupportCase::RESOLVED }}')">{{ __('mytel.case_status_resolved') }}</a>
                                    @else
                                        <a href="javascript:void(0);" class="rd-act" wire:click="changeStatus({{ $case->id }}, '{{ \App\MyTel\Models\SupportCase::OPEN }}')">{{ __('mytel.reopen') }}</a>
                                    @endif
                                    <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $case->id }})"
                                       wire:confirm="{{ __('mytel.confirm_delete') }}" data-rd-confirm="delete">{{ __('common.delete') }}</a>
                                </span>
                            </td>
                        @endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- The empty state sits under the table, never in a cell of it: a cell spans the full
             width of the table, which can be wider than the card, and centres on that width. --}}
        @if ($cases->isEmpty())
            <div class="d-none d-md-block">
                @include('livewire.mytel.partials.empty', $empty)
            </div>
        @endif

        {{-- Phone card list (below md) --}}
        <div class="d-md-none rd-cardlist">
            @forelse ($cases as $case)
                <div class="rd-mini" wire:key="mc{{ $case->id }}">
                    <div class="rd-mini-head">
                        <div class="min-width-0">
                            <span class="rd-mini-title">{{ $case->subject }}</span>
                            @if ($case->ticket_ref)
                                <span class="rd-mini-sub">{{ \App\Support\Locale::identifier($case->ticket_ref) }}</span>
                            @endif
                        </div>
                        <span class="badge {{ $case->isOpen() ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' }} flex-shrink-0">
                            {{ $case->statusLabel() }}
                        </span>
                    </div>
                    {{-- The table has a header for every column; a card has not, so each value
                         that is not its own label (a name under another name) is named here. --}}
                    <div class="mt-2">
                        <span class="rd-mini-sub">{{ __('mytel.customer') }}: {{ $case->customer?->displayName() }}</span>
                        @if ($case->device)
                            <span class="rd-mini-sub">{{ __('common.device') }}: {{ \App\Support\Locale::identifier($case->device->rustdesk_id) }}@if ($case->device->hostname) &middot; {{ $case->device->hostname }}@endif</span>
                        @endif
                        <span class="rd-mini-sub">{{ __('mytel.assignee') }}: {{ $case->assignee?->displayName() ?? '—' }}</span>
                    </div>
                    @if ($canManage)
                        <div class="rd-mini-acts justify-content-end mt-2">
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}"
                               wire:click="edit({{ $case->id }})"><i class="ri-pencil-line"></i></a>
                            @if ($case->isOpen())
                                <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('mytel.case_status_resolved') }}" aria-label="{{ __('mytel.case_status_resolved') }}"
                                   wire:click="changeStatus({{ $case->id }}, '{{ \App\MyTel\Models\SupportCase::RESOLVED }}')"><i class="ri-check-double-line"></i></a>
                            @else
                                <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('mytel.reopen') }}" aria-label="{{ __('mytel.reopen') }}"
                                   wire:click="changeStatus({{ $case->id }}, '{{ \App\MyTel\Models\SupportCase::OPEN }}')"><i class="ri-restart-line"></i></a>
                            @endif
                            <a href="javascript:void(0);" class="rd-iconbtn text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"
                               wire:click="delete({{ $case->id }})"
                               wire:confirm="{{ __('mytel.confirm_delete') }}" data-rd-confirm="delete"><i class="ri-delete-bin-line"></i></a>
                        </div>
                    @endif
                </div>
            @empty
                @include('livewire.mytel.partials.empty', $empty)
            @endforelse
        </div>
    </div>

    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h2 class="modal-title">{{ $editing ? __('mytel.edit_case') : __('mytel.new_case') }}</h2>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-case-customer">{{ __('mytel.customer') }} <span class="text-danger">*</span></label>
                                <select id="mt-case-customer" class="form-select @error('customer_id') is-invalid @enderror" wire:model.live="customer_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->displayName() }}</option>
                                    @endforeach
                                </select>
                                @error('customer_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-case-device">{{ __('common.device') }}</label>
                                <select id="mt-case-device" class="form-select @error('device_id') is-invalid @enderror" wire:model="device_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach ($customerDevices as $device)
                                        <option value="{{ $device->id }}">{{ $device->rustdesk_id }} · {{ $device->hostname }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block">{{ __('mytel.case_device_hint') }}</small>
                                @error('device_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <label class="form-label" for="mt-case-subject">{{ __('mytel.subject') }} <span class="text-danger">*</span></label>
                                    <input type="text" id="mt-case-subject" class="form-control @error('subject') is-invalid @enderror"
                                           wire:model="subject" autocomplete="off">
                                    @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-5 mb-3">
                                    <label class="form-label" for="mt-case-ref">{{ __('mytel.ticket_ref') }}</label>
                                    <input type="text" id="mt-case-ref" class="form-control @error('ticket_ref') is-invalid @enderror"
                                           wire:model="ticket_ref" autocomplete="off" dir="ltr">
                                    @error('ticket_ref') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-case-note">{{ __('common.note') }}</label>
                                <textarea id="mt-case-note" class="form-control @error('note') is-invalid @enderror" wire:model="note" rows="4"></textarea>
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="mt-case-status">{{ __('common.status') }}</label>
                                    <select id="mt-case-status" class="form-select" wire:model="case_status">
                                        @foreach ($statuses as $value)
                                            <option value="{{ $value }}">{{ \App\MyTel\Models\SupportCase::labelFor($value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label" for="mt-case-assignee">{{ __('mytel.assignee') }}</label>
                                    <select id="mt-case-assignee" class="form-select @error('assignee_id') is-invalid @enderror" wire:model="assignee_id">
                                        <option value="">{{ __('common.none') }}</option>
                                        @foreach ($staff as $member)
                                            <option value="{{ $member->id }}">{{ $member->displayName() }}</option>
                                        @endforeach
                                    </select>
                                    @error('assignee_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            @error('organization') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading.remove wire:target="save"><i class="ri-save-line me-1"></i>{{ __('common.save') }}</span>
                                <span wire:loading wire:target="save">{{ __('common.saving') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
