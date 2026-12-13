<div>
    @include('livewire.mytel.partials.notice')

    <div class="card">
        {{-- Every list is built the same way: the page title already names it, so the card opens
             with the one sentence that says what it holds, and the "New …" button sits in the
             toolbar, where the house makes a toolbar action a full-width row on a phone. --}}
        <div class="card-header">
            <p class="rd-card-sub mb-0">{{ __('mytel.departments_hint') }}</p>
        </div>

        <div class="rd-toolbar">
            @include('livewire.mytel.partials.search', ['property' => 'search', 'placeholder' => __('mytel.search_departments')])
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
            @if ($canManage)
                <div class="rd-toolbar-actions">
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_department') }}
                    </button>
                </div>
            @endif
        </div>

        @php
            // An empty list says which of the two it is: nothing added yet, or nothing the search finds.
            $filtered = $listState === 'filtered';
            $empty = [
                'icon' => 'ri-building-line',
                'title' => $filtered ? __('mytel.no_departments_match') : __('mytel.no_departments_yet'),
                'text' => $filtered ? __('mytel.try_another_word_or_clear') : __('mytel.departments_you_add_appear_here'),
                'action' => $filtered || ! $canManage ? null : __('mytel.new_department'),
            ];
        @endphp

        {{-- Desktop table (md and up) --}}
        <div class="table-responsive d-none d-md-block">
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
                {{-- Row actions: one flex row with a gap, so the last link ends flush with the
                     "Action" header whichever link is the last one for this row. --}}
                @foreach ($departments as $department)
                    <tr wire:key="d{{ $department->id }}">
                        <td><span class="fw-medium">{{ $department->name }}</span></td>
                        <td>{{ $department->parent?->name ?? '—' }}</td>
                        <td>{{ \App\Support\Locale::number($department->members_count) }}</td>
                        <td class="text-break">{{ $department->note ?: '—' }}</td>
                        @if ($canManage)
                            <td class="text-end rd-rowact">
                                <span class="d-inline-flex gap-2">
                                    <a href="javascript:void(0);" class="rd-act" wire:click="edit({{ $department->id }})">{{ __('common.edit') }}</a>
                                    <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $department->id }})"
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
        @if ($departments->isEmpty())
            <div class="d-none d-md-block">
                @include('livewire.mytel.partials.empty', $empty)
            </div>
        @endif

        {{-- Phone card list (below md) --}}
        <div class="d-md-none rd-cardlist">
            @forelse ($departments as $department)
                <div class="rd-mini" wire:key="md{{ $department->id }}">
                    <div class="rd-mini-head">
                        <div class="min-width-0">
                            <span class="rd-mini-title">{{ $department->name }}</span>
                            <span class="rd-mini-sub">{{ __('mytel.parent_department') }}: {{ $department->parent?->name ?? '—' }}</span>
                        </div>
                    </div>
                    <div class="mt-2">
                        <span class="rd-mini-sub">{{ __('common.users') }}: {{ \App\Support\Locale::number($department->members_count) }}</span>
                        @if ($department->note)
                            <span class="rd-mini-sub">{{ $department->note }}</span>
                        @endif
                    </div>
                    @if ($canManage)
                        <div class="rd-mini-acts justify-content-end mt-2">
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}"
                               wire:click="edit({{ $department->id }})"><i class="ri-pencil-line"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"
                               wire:click="delete({{ $department->id }})"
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
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h2 class="modal-title">{{ $editing ? __('mytel.edit_department') : __('mytel.new_department') }}</h2>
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
