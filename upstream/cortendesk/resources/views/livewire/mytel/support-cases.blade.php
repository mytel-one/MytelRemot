<div>
    @include('livewire.mytel.partials.notice')

    <div class="card">
        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_cases')])
            <select class="form-select rd-toolbar-filter" wire:model.live="status" aria-label="{{ __('common.status') }}">
                <option value="open">{{ __('mytel.filter_open') }}</option>
                <option value="done">{{ __('mytel.filter_done') }}</option>
                <option value="all">{{ __('common.all_statuses') }}</option>
                @foreach ($statuses as $value)
                    @if (in_array($value, \App\MyTel\Models\SupportCase::FILTERABLE_STATUSES, true))
                        <option value="{{ $value }}">{{ \App\MyTel\Models\SupportCase::labelFor($value) }}</option>
                    @endif
                @endforeach
            </select>
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
            <div class="rd-toolbar-actions">
                @if ($canManage)
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_case') }}
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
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
                @forelse ($cases as $case)
                    <tr wire:key="c{{ $case->id }}">
                        <td>
                            <div class="min-width-0">
                                <span class="fw-medium text-break">{{ $case->subject }}</span>
                                @if ($case->ticket_ref)
                                    <span class="rd-cell-sub" dir="ltr">{{ $case->ticket_ref }}</span>
                                @endif
                            </div>
                        </td>
                        <td>{{ $case->customer?->displayName() }}</td>
                        <td>
                            @if ($case->device)
                                <span dir="ltr" class="text-nowrap">{{ $case->device->rustdesk_id }}</span>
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
                                <a href="javascript:void(0);" class="rd-act me-2" wire:click="edit({{ $case->id }})">{{ __('common.edit') }}</a>
                                @if ($case->isOpen())
                                    <a href="javascript:void(0);" class="rd-act me-2" wire:click="changeStatus({{ $case->id }}, '{{ \App\MyTel\Models\SupportCase::RESOLVED }}')">{{ __('mytel.case_status_resolved') }}</a>
                                @else
                                    <a href="javascript:void(0);" class="rd-act me-2" wire:click="changeStatus({{ $case->id }}, '{{ \App\MyTel\Models\SupportCase::OPEN }}')">{{ __('mytel.reopen') }}</a>
                                @endif
                                <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $case->id }})"
                                   wire:confirm="{{ __('mytel.confirm_delete') }}">{{ __('common.delete') }}</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManage ? 6 : 5 }}" class="rd-empty-cell">
                            @include('livewire.mytel.partials.empty', ['icon' => 'ri-customer-service-2-line', 'title' => __('mytel.no_cases')])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $editing ? __('mytel.edit_case') : __('mytel.new_case') }}</h5>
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
