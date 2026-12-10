<div>
    @include('livewire.mytel.partials.notice')

    <div class="card">
        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_customers')])
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
            <div class="rd-toolbar-actions">
                @if ($canManage)
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_customer') }}
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('mytel.customer') }}</th>
                    <th>{{ __('common.email') }}</th>
                    <th>{{ __('mytel.phone') }}</th>
                    <th>{{ __('mytel.account_manager') }}</th>
                    <th>{{ __('common.devices') }}</th>
                    <th>{{ __('common.status') }}</th>
                    <th class="text-end">{{ __('common.action') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($customers as $customerRow)
                    <tr wire:key="c{{ $customerRow->id }}">
                        <td>
                            <div class="min-width-0">
                                <span class="fw-medium">{{ $customerRow->displayName() }}</span>
                                <span class="rd-cell-sub">{{ $customerRow->company ? $customerRow->contact_person : '' }}</span>
                            </div>
                        </td>
                        <td dir="ltr">{{ $customerRow->email ?: '—' }}</td>
                        <td dir="ltr">{{ $customerRow->phone ?: '—' }}</td>
                        <td>{{ $customerRow->accountManager?->displayName() ?? '—' }}</td>
                        <td>{{ \App\Support\Locale::number($customerRow->devices_count) }}</td>
                        <td>
                            <span class="badge {{ $customerRow->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $customerRow->is_active ? __('common.active') : __('common.disabled') }}
                            </span>
                        </td>
                        <td class="text-end rd-rowact">
                            <a href="javascript:void(0);" class="rd-act me-2" wire:click="select({{ $customerRow->id }})">{{ __('mytel.open_customer') }}</a>
                            @if ($canManage)
                                <a href="javascript:void(0);" class="rd-act me-2" wire:click="edit({{ $customerRow->id }})">{{ __('common.edit') }}</a>
                                <a href="javascript:void(0);" class="rd-act me-2" wire:click="toggleActive({{ $customerRow->id }})">
                                    {{ $customerRow->is_active ? __('mytel.disable') : __('mytel.enable') }}
                                </a>
                                <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $customerRow->id }})"
                                   wire:confirm="{{ __('mytel.confirm_delete') }}">{{ __('common.delete') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="rd-empty-cell">
                            @include('livewire.mytel.partials.empty', ['icon' => 'ri-building-2-line', 'title' => __('mytel.no_customers')])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($customer)
        <div class="card mt-3">
            <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div>
                    <h4 class="header-title">{{ $customer->displayName() }}</h4>
                    <p class="rd-card-sub mb-0">
                        {{ $customer->contact_person }}
                        @if ($customer->email)
                            &middot; <span dir="ltr">{{ $customer->email }}</span>
                        @endif
                        @if ($customer->phone)
                            &middot; <span dir="ltr">{{ $customer->phone }}</span>
                        @endif
                    </p>
                </div>
                @if ($canManage)
                    <div class="rd-card-actions">
                        <button type="button" class="btn btn-outline-light" wire:click="$set('showContactModal', true)">
                            <i class="ri-user-add-line"></i>{{ __('mytel.new_contact') }}
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-body">
                @if ($customer->note)
                    <p class="text-break">{{ $customer->note }}</p>
                @endif
                @if ($customer->labels)
                    <p>
                        @foreach ($customer->labels as $label)
                            <span class="badge bg-secondary-subtle text-secondary me-1">{{ $label }}</span>
                        @endforeach
                    </p>
                @endif

                <div class="row g-3 mt-0">
                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('common.devices') }}</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-centered mb-0">
                                <tbody>
                                @forelse ($customer->devices as $device)
                                    <tr wire:key="d{{ $device->id }}">
                                        <td>
                                            <span dir="ltr" class="text-nowrap">{{ $device->rustdesk_id }}</span>
                                            <span class="rd-cell-sub">{{ $device->hostname }}</span>
                                        </td>
                                        <td class="text-end">
                                            @if ($canManage)
                                                <a href="javascript:void(0);" class="text-danger" wire:click="detachDevice({{ $device->id }})"
                                                   title="{{ __('mytel.unassign_device') }}">&times;</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td class="text-muted">{{ __('mytel.no_devices') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($canManage)
                            <div class="mt-2">
                                @include('livewire.mytel.partials.find', ['property' => 'deviceQuery', 'placeholder' => __('mytel.search_devices')])
                            </div>
                            <div class="list-group mt-2">
                                @foreach ($deviceCandidates->take(20) as $device)
                                    <button type="button" class="list-group-item list-group-item-action" wire:click="attachDevice({{ $device->id }})">
                                        <span dir="ltr">{{ $device->rustdesk_id }}</span> &middot; {{ $device->hostname }} &middot; {{ $device->isPending() ? __('common.pending') : __('common.active') }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('mytel.technicians') }}</h6>
                        @forelse ($customer->technicians as $technician)
                            <span class="badge bg-secondary-subtle text-secondary me-1 mb-1" wire:key="t{{ $technician->id }}">
                                {{ $technician->displayName() }}
                                @if ($canManage)
                                    <a href="javascript:void(0);" class="text-danger" wire:click="detachTechnician({{ $technician->id }})">&times;</a>
                                @endif
                            </span>
                        @empty
                            <span class="text-muted">{{ __('mytel.no_technicians') }}</span>
                        @endforelse
                        @if ($canManage)
                            <div class="mt-2">
                                @include('livewire.mytel.partials.find', ['property' => 'technicianQuery', 'placeholder' => __('mytel.search_users')])
                            </div>
                            <div class="list-group mt-2">
                                @foreach ($technicianCandidates as $technician)
                                    <button type="button" class="list-group-item list-group-item-action" wire:click="attachTechnician({{ $technician->id }})">
                                        {{ $technician->displayName() }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('mytel.support_cases') }}</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-centered mb-0">
                                <tbody>
                                @forelse ($cases as $case)
                                    <tr wire:key="k{{ $case->id }}">
                                        <td class="text-break">{{ $case->subject }}</td>
                                        <td><span class="badge bg-secondary-subtle text-secondary">{{ $case->statusLabel() }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td class="text-muted">{{ __('mytel.no_cases') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('mytel.notes') }}</h6>
                        @forelse ($customer->notes as $noteRow)
                            <div class="border rounded p-2 mb-2" wire:key="n{{ $noteRow->id }}">
                                <small class="text-muted">{{ $noteRow->author?->displayName() ?? '—' }} &middot; {{ $noteRow->created_at ? \App\Support\Locale::dateTime($noteRow->created_at) : '' }}</small>
                                <div class="text-break">{{ $noteRow->body }}</div>
                            </div>
                        @empty
                            <span class="text-muted">{{ __('mytel.no_notes') }}</span>
                        @endforelse
                        <textarea class="form-control @error('noteBody') is-invalid @enderror" wire:model="noteBody" rows="2"
                                  placeholder="{{ __('mytel.note_placeholder') }}"></textarea>
                        @error('noteBody') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        <button type="button" class="btn btn-outline-light mt-2" wire:click="addNote">
                            <i class="ri-add-line"></i>{{ __('mytel.add_note') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $editing ? __('mytel.edit_customer') : __('mytel.new_customer') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-customer-company">{{ __('mytel.company') }}</label>
                                <input type="text" id="mt-customer-company" class="form-control @error('company') is-invalid @enderror" wire:model="company" autocomplete="off">
                                @error('company') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-customer-contact">{{ __('mytel.contact_person') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-customer-contact" class="form-control @error('contact_person') is-invalid @enderror" wire:model="contact_person" autocomplete="off">
                                @error('contact_person') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <label class="form-label" for="mt-customer-email">{{ __('common.email') }}</label>
                                    <input type="email" id="mt-customer-email" class="form-control @error('email') is-invalid @enderror" wire:model="email" autocomplete="off" dir="ltr">
                                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-5 mb-3">
                                    <label class="form-label" for="mt-customer-phone">{{ __('mytel.phone') }}</label>
                                    <input type="text" id="mt-customer-phone" class="form-control @error('phone') is-invalid @enderror" wire:model="phone" autocomplete="off" dir="ltr">
                                    @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-customer-labels">{{ __('mytel.labels') }}</label>
                                <input type="text" id="mt-customer-labels" class="form-control @error('labels') is-invalid @enderror" wire:model="labels" autocomplete="off">
                                <small class="text-muted d-block">{{ __('mytel.labels_hint') }}</small>
                                @error('labels') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-customer-manager">{{ __('mytel.account_manager') }}</label>
                                <select id="mt-customer-manager" class="form-select @error('account_manager_id') is-invalid @enderror" wire:model="account_manager_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach ($staff as $member)
                                        <option value="{{ $member->id }}">{{ $member->displayName() }}</option>
                                    @endforeach
                                </select>
                                @error('account_manager_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-customer-note">{{ __('common.note') }}</label>
                                <textarea id="mt-customer-note" class="form-control @error('note') is-invalid @enderror" wire:model="note" rows="3"></textarea>
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="mt-customer-active" wire:model="is_active">
                                <label class="form-check-label" for="mt-customer-active">{{ __('common.active') }}</label>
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

    @if ($showContactModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="createContact">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('mytel.new_contact') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeContactModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted">{{ __('mytel.contact_hint') }}</p>
                            <div class="mb-3">
                                <label class="form-label" for="mt-contact-username">{{ __('common.username') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-contact-username" class="form-control @error('contact_username') is-invalid @enderror"
                                       wire:model="contact_username" autocomplete="off" dir="ltr">
                                @error('contact_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-contact-name">{{ __('common.display_name') }}</label>
                                <input type="text" id="mt-contact-name" class="form-control @error('contact_name') is-invalid @enderror" wire:model="contact_name" autocomplete="off">
                                @error('contact_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-contact-email">{{ __('common.email') }}</label>
                                <input type="email" id="mt-contact-email" class="form-control @error('contact_email') is-invalid @enderror" wire:model="contact_email" autocomplete="off" dir="ltr">
                                @error('contact_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-contact-password">{{ __('common.password') }} <span class="text-danger">*</span></label>
                                <input type="password" id="mt-contact-password" class="form-control @error('contact_password') is-invalid @enderror" wire:model="contact_password" autocomplete="new-password">
                                <small class="text-muted d-block">{{ __('mytel.password_hint') }}</small>
                                @error('contact_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeContactModal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading.remove wire:target="createContact"><i class="ri-save-line me-1"></i>{{ __('mytel.create') }}</span>
                                <span wire:loading wire:target="createContact">{{ __('common.saving') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
