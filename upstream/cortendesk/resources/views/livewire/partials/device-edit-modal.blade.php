{{-- Add / Edit device modal. Driven by App\Livewire\Concerns\EditsDevices;
     the host passes editorViewData(). --}}
@if ($editingId !== null)
    {{-- rd-scrim: this dialog paints its own backdrop (the theme's scrim for every
         dialog). Wide: two columns, so that the strategy section starts in view
         on a laptop screen instead of hiding whole below the footer. --}}
    <div class="modal fade show d-block rd-scrim" tabindex="-1" role="dialog" aria-modal="true" wire:keydown.escape="closeModal">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form wire:submit="save">
                    <div class="modal-header">
                        <h2 class="modal-title">{{ $editingId === 0 ? __('devices.add_device') : __('devices.edit_device') }}</h2>
                        <button type="button" class="btn-close" aria-label="{{ __('common.close') }}" wire:click="closeModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            {{-- Read-only while a device is edited, not disabled: this is the one line
                                 of the dialog that says which device it is, and as a disabled field it
                                 was drawn like a placeholder, at 2.35:1. The value is the one the
                                 component already holds; it does not change an existing device. --}}
                            <label class="form-label" for="dl-rustdesk-id">{{ __('common.rustdesk_id') }}</label>
                            <input type="text" id="dl-rustdesk-id" class="form-control rd-mono @error('formRustdeskId') is-invalid @enderror"
                                   wire:model="formRustdeskId" @readonly($editingId !== 0)>
                            @error('formRustdeskId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            @if ($editingId === 0)
                                <div class="form-text">{{ __('devices.pre_register_device_by_its') }}</div>
                                {{-- While the approval gate is on, a row added by hand waits like any new device. --}}
                                @if (\App\Models\Device::approvalGateEnabled())
                                    <div class="form-text">{{ __('devices.waits_in_pending_tab_like_any') }}</div>
                                @endif
                            @endif
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="dl-alias">{{ __('common.alias') }}</label>
                                <input type="text" id="dl-alias" class="form-control" wire:model="formAlias" placeholder="{{ __('devices.friendly_name') }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="dl-group">{{ __('common.group') }}</label>
                                <select id="dl-group" class="form-select @error('formGroupId') is-invalid @enderror" wire:model="formGroupId">
                                    <option value="0">{{ __('devices.no_group') }}</option>
                                    @foreach ($editorGroups as $g)
                                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                                    @endforeach
                                </select>
                                @error('formGroupId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="dl-owner">{{ __('devices.owner') }}</label>
                                <select id="dl-owner" class="form-select" wire:model="formUserId">
                                    <option value="0">{{ __('devices.unassigned') }}</option>
                                    @foreach ($editorUsers as $u)
                                        <option value="{{ $u->id }}">{{ $u->username }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="dl-note">{{ __('common.note') }}</label>
                                <textarea id="dl-note" class="form-control" rows="3" wire:model="formNote" maxlength="500"></textarea>
                            </div>
                        </div>
                        <div class="mb-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="dl-can-initiate"
                                       wire:model="formCanInitiate">
                                <label class="form-check-label" for="dl-can-initiate">{{ __('devices.can_start_sessions') }}</label>
                            </div>
                            <div class="form-text">{{ __('devices.off_makes_device_incoming_only') }}</div>
                        </div>

                        {{-- Effective strategy inspector (PLAN C4) --}}
                        @if ($editingId !== 0 && auth()->user()?->is_admin && $strategyExplain)
                            <hr class="my-3">
                            <label class="form-label" for="dl-strategy">{{ __('devices.strategy') }}</label>
                            <select id="dl-strategy" class="form-select" wire:model="formStrategyId">
                                {{-- Name what inheriting gives (#154): the first enabled
                                     strategy below this device's own level. --}}
                                @php($inherited = collect($strategyExplain['steps'])->first(fn ($st) => $st['level'] !== \App\Models\Strategy::LEVEL_DEVICE && in_array($st['state'], ['applied', 'overridden'], true)))
                                <option value="0">{{ __('devices.inherit_owner_group_or_default') }}{{ $inherited ? ': '.$inherited['strategy']->name : '' }}</option>
                                @foreach ($strategies as $s)
                                    <option value="{{ $s->id }}">
                                        {{ $s->name }}@unless ($s->enabled) (disabled)@endunless
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('devices.strategy_set_here_wins_over') }}</div>

                            <div class="mt-2 rd-inset">
                                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <span class="fs-13 text-muted">{{ __('devices.in_force_now') }}</span>
                                    @if ($strategyExplain['resolved'])
                                        <span class="badge bg-success-subtle text-success">{{ $strategyExplain['resolved']->name }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary">{{ __('common.none') }}</span>
                                    @endif
                                </div>
                                <ul class="list-unstyled mb-0 mt-2 fs-13">
                                    @foreach ($strategyExplain['steps'] as $step)
                                        <li class="d-flex justify-content-between align-items-start gap-2 py-1 border-top">
                                            <span class="text-muted">
                                                {{ $step['label'] }}@if ($step['target'])<span class="text-body"> · {{ $step['target'] }}</span>@endif
                                            </span>
                                            <span class="text-end">
                                                @switch ($step['state'])
                                                    @case ('applied')
                                                        <span class="fw-semibold">{{ $step['strategy']->name }}</span>
                                                        <span class="badge bg-success-subtle text-success ms-1">{{ __('devices.wins') }}</span>
                                                        @break
                                                    @case ('overridden')
                                                        <span>{{ $step['strategy']->name }}</span>
                                                        <span class="badge bg-secondary-subtle text-secondary ms-1">{{ __('devices.overridden') }}</span>
                                                        @break
                                                    @case ('disabled')
                                                        <span>{{ $step['strategy']->name }}</span>
                                                        <span class="badge bg-warning-subtle text-warning ms-1">{{ __('devices.disabled_skipped') }}</span>
                                                        @break
                                                    @case ('unset')
                                                        <span class="text-muted">{{ __('devices.not_set') }}</span>
                                                        @break
                                                    @default
                                                        <span class="text-muted">{{ __('devices.no_strategy') }}</span>
                                                @endswitch
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($strategyExplain['acked_at'])
                                    <div class="fs-13 text-muted mt-2">
                                        {{ __('devices.device_last_confirmed_policy_when', ['when' => $strategyExplain['acked_at']->diffForHumans()]) }}
                                    </div>
                                @elseif ($strategyExplain['resolved'])
                                    <div class="fs-13 text-muted mt-2">
                                        {{ __('devices.not_confirmed_by_device_yet') }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" wire:click="closeModal">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ $editingId === 0 ? __('devices.add_device') : __('account.save_changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
