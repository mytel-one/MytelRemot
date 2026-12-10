<div>
    @include('livewire.mytel.partials.notice')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
                <h4 class="header-title">{{ __('mytel.teams') }}</h4>
                <p class="rd-card-sub mb-0">{{ __('mytel.teams_hint') }}</p>
            </div>
            @if ($canManage)
                <div class="rd-card-actions">
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_team') }}
                    </button>
                </div>
            @endif
        </div>

        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_teams')])
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('mytel.team') }}</th>
                    <th>{{ __('common.users') }}</th>
                    <th>{{ __('mytel.customers') }}</th>
                    <th>{{ __('common.action') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($teams as $teamRow)
                    <tr wire:key="t{{ $teamRow->id }}">
                        <td><span class="fw-medium">{{ $teamRow->name }}</span></td>
                        <td>{{ \App\Support\Locale::number($teamRow->members_count) }}</td>
                        <td>{{ \App\Support\Locale::number($teamRow->customers_count) }}</td>
                        <td class="rd-rowact">
                            <a href="javascript:void(0);" class="rd-act me-2" wire:click="select({{ $teamRow->id }})">{{ __('mytel.open_team') }}</a>
                            @if ($canManage)
                                <a href="javascript:void(0);" class="rd-act me-2" wire:click="edit({{ $teamRow->id }})">{{ __('common.edit') }}</a>
                                <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $teamRow->id }})"
                                   wire:confirm="{{ __('mytel.confirm_delete') }}">{{ __('common.delete') }}</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="rd-empty-cell">
                            @include('livewire.mytel.partials.empty', ['icon' => 'ri-team-line', 'title' => __('mytel.no_teams')])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($team)
        <div class="card mt-3">
            <div class="card-header">
                <h4 class="header-title">{{ $team->name }}</h4>
                @if ($team->note)
                    <p class="rd-card-sub mb-0">{{ $team->note }}</p>
                @endif
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('mytel.members') }}</h6>
                        @foreach ($team->members as $member)
                            <span class="badge bg-secondary-subtle text-secondary me-1 mb-1" wire:key="m{{ $member->id }}">
                                {{ $member->displayName() }}
                                @if ($canManage)
                                    <a href="javascript:void(0);" class="text-danger" wire:click="toggleMember({{ $member->id }})"
                                       title="{{ __('mytel.remove_member') }}">&times;</a>
                                @endif
                            </span>
                        @endforeach
                        @if ($canManage)
                            @include('livewire.mytel.partials.find', ['property' => 'memberQuery', 'placeholder' => __('mytel.search_users')])
                            <div class="list-group mt-2">
                                @forelse ($staff->whereNotIn('id', $memberIds) as $candidate)
                                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
                                            wire:click="toggleMember({{ $candidate->id }})">
                                        <span>{{ $candidate->displayName() }} <span class="text-muted" dir="ltr">{{ $candidate->username }}</span></span>
                                        <span class="text-muted">{{ $candidate->role?->name ?? '—' }}</span>
                                    </button>
                                @empty
                                    <span class="text-muted">{{ __('mytel.no_candidates') }}</span>
                                @endforelse
                            </div>
                        @endif
                    </div>
                    <div class="col-lg-6">
                        <h6 class="mb-2">{{ __('mytel.assigned_customers') }}</h6>
                        @foreach ($team->customers as $assigned)
                            <span class="badge bg-primary-subtle text-primary me-1 mb-1" wire:key="c{{ $assigned->id }}">
                                {{ $assigned->displayName() }}
                                @if ($canManage)
                                    <a href="javascript:void(0);" class="text-danger" wire:click="toggleCustomer({{ $assigned->id }})"
                                       title="{{ __('mytel.unassign_customer') }}">&times;</a>
                                @endif
                            </span>
                        @endforeach
                        @if ($canManage)
                            <div class="mt-2">
                                @include('livewire.mytel.partials.find', ['property' => 'customerQuery', 'placeholder' => __('mytel.search_customers')])
                            </div>
                            <div class="list-group mt-2">
                                @forelse ($customerCandidates as $candidate)
                                    <button type="button" class="list-group-item list-group-item-action"
                                            wire:click="toggleCustomer({{ $candidate->id }})">
                                        {{ $candidate->displayName() }}
                                    </button>
                                @empty
                                    <span class="text-muted">{{ __('mytel.no_candidates') }}</span>
                                @endforelse
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card mt-3">
        <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
            <div>
                <h4 class="header-title">{{ __('mytel.technicians') }}</h4>
                <p class="rd-card-sub mb-0">{{ __('mytel.technicians_hint') }}</p>
            </div>
            @if ($canManage)
                <div class="rd-card-actions">
                    <button type="button" class="btn btn-outline-light" wire:click="$set('showTechnicianModal', true)">
                        <i class="ri-user-add-line"></i>{{ __('mytel.new_technician') }}
                    </button>
                </div>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('common.user') }}</th>
                    <th>{{ __('common.display_name') }}</th>
                    <th>{{ __('common.role') }}</th>
                    <th>{{ __('common.status') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($staff as $member)
                    <tr wire:key="s{{ $member->id }}">
                        <td><span dir="ltr">{{ $member->username }}</span></td>
                        <td>{{ $member->name ?: '—' }}</td>
                        <td>{{ $member->role?->name ?? __('common.none') }}</td>
                        <td>
                            <span class="badge {{ $member->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $member->is_active ? __('common.active') : __('common.disabled') }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="rd-empty-cell">
                            @include('livewire.mytel.partials.empty', ['icon' => 'ri-user-shared-line', 'title' => __('mytel.no_technicians')])
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $editing ? __('mytel.edit_team') : __('mytel.new_team') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-team-name">{{ __('mytel.team') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-team-name" class="form-control @error('name') is-invalid @enderror" wire:model="name" autocomplete="off">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-team-note">{{ __('common.note') }}</label>
                                <textarea id="mt-team-note" class="form-control @error('note') is-invalid @enderror" wire:model="note" rows="3"></textarea>
                                @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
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

    @if ($showTechnicianModal)
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="createTechnician">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('mytel.new_technician') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeTechnicianModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-tech-username">{{ __('common.username') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-tech-username" class="form-control @error('tech_username') is-invalid @enderror"
                                       wire:model="tech_username" autocomplete="off" dir="ltr">
                                @error('tech_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-tech-name">{{ __('common.display_name') }}</label>
                                <input type="text" id="mt-tech-name" class="form-control @error('tech_name') is-invalid @enderror" wire:model="tech_name" autocomplete="off">
                                @error('tech_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-tech-email">{{ __('common.email') }}</label>
                                <input type="email" id="mt-tech-email" class="form-control @error('tech_email') is-invalid @enderror" wire:model="tech_email" autocomplete="off" dir="ltr">
                                @error('tech_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-tech-password">{{ __('common.password') }} <span class="text-danger">*</span></label>
                                <input type="password" id="mt-tech-password" class="form-control @error('tech_password') is-invalid @enderror" wire:model="tech_password" autocomplete="new-password">
                                <small class="text-muted d-block">{{ __('mytel.password_hint') }}</small>
                                @error('tech_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-tech-role">{{ __('common.role') }}</label>
                                <select id="mt-tech-role" class="form-select @error('tech_role_id') is-invalid @enderror" wire:model="tech_role_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach ($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                                @error('tech_role_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            @error('organization') <div class="text-danger">{{ $message }}</div> @enderror
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeTechnicianModal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <span wire:loading.remove wire:target="createTechnician"><i class="ri-save-line me-1"></i>{{ __('mytel.create') }}</span>
                                <span wire:loading wire:target="createTechnician">{{ __('common.saving') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
