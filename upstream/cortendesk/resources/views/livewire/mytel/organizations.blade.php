<div>
    @include('livewire.mytel.partials.notice')

    <div class="card">
        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_organizations')])
            <div class="rd-toolbar-actions">
                <button type="button" class="btn btn-primary" wire:click="create">
                    <i class="ri-add-line"></i>{{ __('mytel.new_organization') }}
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('mytel.organization') }}</th>
                    <th>{{ __('mytel.plan') }}</th>
                    <th>{{ __('common.users') }}</th>
                    <th>{{ __('common.devices') }}</th>
                    <th>{{ __('common.status') }}</th>
                    <th class="text-end">{{ __('common.action') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($organizations as $organizationRow)
                    <tr wire:key="o{{ $organizationRow->id }}">
                        <td>
                            <div class="min-width-0">
                                <span class="fw-medium">{{ $organizationRow->name }}</span>
                                <span class="rd-cell-sub" dir="ltr">{{ $organizationRow->slug }}</span>
                            </div>
                        </td>
                        <td>{{ $organizationRow->plan() ?? '—' }}</td>
                        <td>
                            {{ \App\Support\Locale::number($organizationRow->users_count) }}
                            @if ($organizationRow->limit('max_users'))
                                <span class="text-muted">/ {{ \App\Support\Locale::number($organizationRow->limit('max_users')) }}</span>
                            @endif
                        </td>
                        <td>
                            {{ \App\Support\Locale::number($organizationRow->devices_count) }}
                            @if ($organizationRow->limit('max_devices'))
                                <span class="text-muted">/ {{ \App\Support\Locale::number($organizationRow->limit('max_devices')) }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $organizationRow->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                {{ $organizationRow->is_active ? __('common.active') : __('common.disabled') }}
                            </span>
                        </td>
                        <td class="text-end rd-rowact">
                            <a href="javascript:void(0);" class="rd-act me-2" wire:click="select({{ $organizationRow->id }})">{{ __('mytel.open_organization') }}</a>
                            <a href="javascript:void(0);" class="rd-act me-2" wire:click="edit({{ $organizationRow->id }})">{{ __('common.edit') }}</a>
                            <a href="javascript:void(0);" class="rd-act me-2" wire:click="toggleActive({{ $organizationRow->id }})"
                               wire:confirm="{{ __('mytel.confirm_toggle_organization') }}">
                                {{ $organizationRow->is_active ? __('mytel.disable') : __('mytel.enable') }}
                            </a>
                            @unless ($organizationRow->slug === \App\MyTel\Models\Organization::DEFAULT_SLUG)
                                <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $organizationRow->id }})"
                                   wire:confirm="{{ __('mytel.confirm_delete') }}">{{ __('common.delete') }}</a>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="rd-empty-cell">
                            @include('livewire.mytel.partials.empty', ['icon' => 'ri-community-line', 'title' => __('mytel.no_organizations')])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($organization)
        <div class="card mt-3">
            <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <div>
                    <h4 class="header-title">{{ $organization->name }}</h4>
                    <p class="rd-card-sub mb-0">
                        @if ($organization->note)
                            {{ $organization->note }}
                        @endif
                    </p>
                </div>
                <div class="rd-card-actions">
                    <button type="button" class="btn btn-outline-light" wire:click="$set('showMemberModal', true)">
                        <i class="ri-user-add-line"></i>{{ __('mytel.new_member') }}
                    </button>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('common.users') }}</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-centered mb-0">
                                <tbody>
                                @forelse ($members as $member)
                                    <tr wire:key="u{{ $member->id }}">
                                        <td>
                                            <span dir="ltr">{{ $member->username }}</span>
                                            <span class="rd-cell-sub">{{ $member->name }}</span>
                                        </td>
                                        <td>{{ $member->role?->name ?? '—' }}</td>
                                        <td>
                                            <span class="badge {{ $member->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                                {{ $member->is_active ? __('common.active') : __('common.disabled') }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td class="text-muted" colspan="3">{{ __('mytel.no_members') }}</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>

                        <h6 class="mb-2 mt-4">{{ __('mytel.unassigned_users') }}</h6>
                        @forelse ($unassignedUsers as $user)
                            <div class="d-flex justify-content-between align-items-center border rounded p-2 mb-1" wire:key="a{{ $user->id }}">
                                <span class="text-truncate"><span dir="ltr">{{ $user->username }}</span> &middot; {{ $user->name ?: '—' }}</span>
                                <button type="button" class="btn btn-sm btn-outline-light" wire:click="assignUser({{ $user->id }})">{{ __('mytel.assign') }}</button>
                            </div>
                        @empty
                            <span class="text-muted">{{ __('mytel.no_unassigned_users') }}</span>
                        @endforelse
                    </div>

                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('common.devices') }}</h6>
                        <p class="text-muted">
                            {{ __('mytel.pending_devices_count', ['count' => $pendingDevices]) }}
                        </p>
                        <h6 class="mb-2">{{ __('mytel.unassigned_devices') }}</h6>
                        <div class="mb-2">
                            @include('livewire.mytel.partials.find', ['property' => 'deviceQuery', 'placeholder' => __('mytel.search_devices')])
                        </div>
                        @forelse ($unassignedDevices as $device)
                            <div class="d-flex justify-content-between align-items-center border rounded p-2 mb-1" wire:key="p{{ $device->id }}">
                                <span class="text-truncate">
                                    <span dir="ltr">{{ $device->rustdesk_id }}</span> &middot; {{ $device->hostname ?: '—' }}
                                    &middot; {{ $device->isPending() ? __('common.pending') : __('common.active') }}
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-light" wire:click="assignDevice({{ $device->id }})">{{ __('mytel.assign') }}</button>
                            </div>
                        @empty
                            <span class="text-muted">{{ __('mytel.no_unassigned_devices') }}</span>
                        @endforelse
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
                            <h5 class="modal-title">{{ $editing ? __('mytel.edit_organization') : __('mytel.new_organization') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-organization-name">{{ __('mytel.organization') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-organization-name" class="form-control @error('name') is-invalid @enderror" wire:model="name" autocomplete="off">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-organization-labels">{{ __('mytel.labels') }}</label>
                                <input type="text" id="mt-organization-labels" class="form-control @error('labels') is-invalid @enderror" wire:model="labels" autocomplete="off">
                                <small class="text-muted d-block">{{ __('mytel.labels_hint') }}</small>
                                @error('labels') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-organization-note">{{ __('common.note') }}</label>
                                <textarea id="mt-organization-note" class="form-control @error('note') is-invalid @enderror" wire:model="note" rows="2"></textarea>
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <h6 class="mb-2">{{ __('mytel.limits') }}</h6>
                            <small class="text-muted d-block mb-2">{{ __('mytel.limits_hint') }}</small>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="mt-organization-max-users">{{ __('mytel.max_users') }}</label>
                                    <input type="number" min="1" id="mt-organization-max-users" class="form-control @error('max_users') is-invalid @enderror" wire:model="max_users">
                                    @error('max_users') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="mt-organization-max-devices">{{ __('mytel.max_devices') }}</label>
                                    <input type="number" min="1" id="mt-organization-max-devices" class="form-control @error('max_devices') is-invalid @enderror" wire:model="max_devices">
                                    @error('max_devices') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label" for="mt-organization-max-sessions">{{ __('mytel.max_concurrent_sessions') }}</label>
                                    <input type="number" min="1" id="mt-organization-max-sessions" class="form-control @error('max_concurrent_sessions') is-invalid @enderror" wire:model="max_concurrent_sessions">
                                    @error('max_concurrent_sessions') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-organization-plan">{{ __('mytel.plan') }}</label>
                                <input type="text" id="mt-organization-plan" class="form-control @error('plan') is-invalid @enderror" wire:model="plan" autocomplete="off">
                                @error('plan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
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

    @if ($showMemberModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="createMember">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('mytel.new_member') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeMemberModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-member-username">{{ __('common.username') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-member-username" class="form-control @error('member_username') is-invalid @enderror" wire:model="member_username" autocomplete="off" dir="ltr">
                                @error('member_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-member-name">{{ __('common.display_name') }}</label>
                                <input type="text" id="mt-member-name" class="form-control @error('member_name') is-invalid @enderror" wire:model="member_name" autocomplete="off">
                                @error('member_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-member-email">{{ __('common.email') }}</label>
                                <input type="email" id="mt-member-email" class="form-control @error('member_email') is-invalid @enderror" wire:model="member_email" autocomplete="off" dir="ltr">
                                @error('member_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-member-password">{{ __('common.password') }} <span class="text-danger">*</span></label>
                                <input type="password" id="mt-member-password" class="form-control @error('member_password') is-invalid @enderror" wire:model="member_password" autocomplete="new-password">
                                <small class="text-muted d-block">{{ __('mytel.password_hint') }}</small>
                                @error('member_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-member-role">{{ __('common.role') }}</label>
                                <select id="mt-member-role" class="form-select @error('member_role_id') is-invalid @enderror" wire:model="member_role_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                @error('member_role_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            @error('organization') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeMemberModal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading.remove wire:target="createMember"><i class="ri-save-line me-1"></i>{{ __('mytel.create') }}</span>
                                <span wire:loading wire:target="createMember">{{ __('common.saving') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
