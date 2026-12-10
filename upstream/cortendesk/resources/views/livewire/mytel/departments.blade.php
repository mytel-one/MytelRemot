<div>
    @include('livewire.mytel.partials.notice')

    <div class="card">
        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_departments')])
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
            <div class="rd-toolbar-actions">
                @if ($canManage)
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_department') }}
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('mytel.department') }}</th>
                    <th>{{ __('mytel.parent_department') }}</th>
                    <th>{{ __('common.users') }}</th>
                    <th>{{ __('common.note') }}</th>
                    @if ($canManage)
                        <th class="text-end">{{ __('common.action') }}</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                @forelse ($departments as $department)
                    <tr wire:key="d{{ $department->id }}">
                        <td><span class="fw-medium">{{ $department->name }}</span></td>
                        <td>{{ $department->parent?->name ?? '—' }}</td>
                        <td>{{ \App\Support\Locale::number($department->members_count) }}</td>
                        <td class="text-break">{{ $department->note ?: '—' }}</td>
                        @if ($canManage)
                            <td class="text-end rd-rowact">
                                <a href="javascript:void(0);" class="rd-act me-2" wire:click="edit({{ $department->id }})">{{ __('common.edit') }}</a>
                                <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $department->id }})"
                                   wire:confirm="{{ __('mytel.confirm_delete') }}">{{ __('common.delete') }}</a>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canManage ? 5 : 4 }}" class="rd-empty-cell">
                            @include('livewire.mytel.partials.empty', ['icon' => 'ri-building-line', 'title' => __('mytel.no_departments')])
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
                            <h5 class="modal-title">{{ $editing ? __('mytel.edit_department') : __('mytel.new_department') }}</h5>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-department-name">{{ __('mytel.department') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-department-name" class="form-control @error('name') is-invalid @enderror"
                                       wire:model="name" autocomplete="off">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-department-parent">{{ __('mytel.parent_department') }}</label>
                                <select id="mt-department-parent" class="form-select @error('parent_id') is-invalid @enderror" wire:model="parent_id">
                                    <option value="">{{ __('common.none') }}</option>
                                    @foreach ($departments->where('id', '!==', $editing) as $candidate)
                                        <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                                    @endforeach
                                </select>
                                @error('parent_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-department-note">{{ __('common.note') }}</label>
                                <textarea id="mt-department-note" class="form-control @error('note') is-invalid @enderror" wire:model="note" rows="3"></textarea>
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
</div>
