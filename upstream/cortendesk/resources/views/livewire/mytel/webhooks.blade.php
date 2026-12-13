<div>
    @include('livewire.mytel.partials.notice')

    @if ($plainSecret !== null)
        <div class="alert alert-warning py-2 mb-3" role="status">
            <strong>{{ __('mytel.secret') }}</strong>
            <div class="rd-mono text-break mt-1" dir="ltr">{{ $plainSecret }}</div>
            <div>{{ __('mytel.secret_shown_once') }}</div>
        </div>
    @endif

    @if ($testResult !== null)
        <div class="alert {{ $testResult['ok'] ? 'alert-success' : 'alert-danger' }} py-2 mb-3">
            @if ($testResult['ok'])
                {{ __('mytel.test_ok', ['status' => $testResult['status'], 'ms' => $testResult['duration_ms']]) }}
            @else
                {{ __('mytel.test_failed', ['error' => $testResult['error'] ?? '?']) }}
            @endif
        </div>
    @endif

    {{-- Every list is built the same way: the page title already names it, so the card opens
         with the one sentence that says what it holds, and the "New …" button sits in the
         toolbar, where the house makes a toolbar action a full-width row on a phone. --}}
    <div class="card">
        <div class="card-header">
            <p class="rd-card-sub mb-0">{{ __('mytel.webhooks_hint') }}</p>
        </div>

        <div class="rd-toolbar">
            @include('livewire.mytel.partials.organization-picker', ['organizations' => $organizations])
            @if ($canManage)
                <div class="rd-toolbar-actions">
                    <button type="button" class="btn btn-primary" wire:click="create">
                        <i class="ri-add-line"></i>{{ __('mytel.new_webhook') }}
                    </button>
                </div>
            @endif
        </div>

        @php
            // Nothing narrows this list, so an empty one is always one nothing was added to yet.
            $empty = [
                'icon' => 'ri-links-line',
                'title' => __('mytel.no_webhooks_yet'),
                'text' => __('mytel.webhooks_you_add_appear_here'),
                'action' => $canManage ? __('mytel.new_webhook') : null,
            ];
        @endphp

        {{-- Desktop table (md and up) --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('common.name') }}</th>
                    <th>{{ __('mytel.url') }}</th>
                    <th>{{ __('mytel.events') }}</th>
                    <th>{{ __('common.status') }}</th>
                    <th>{{ __('mytel.last_delivery') }}</th>
                    @if ($canManage)
                        <th class="text-end">{{ __('common.action') }}</th>
                    @endif
                </tr>
                </thead>
                <tbody>
                {{-- Row actions: one flex row with a gap, so the last link ends flush with the
                     "Action" header whichever link is the last one for this row. --}}
                @foreach ($webhooks as $webhook)
                    <tr wire:key="w{{ $webhook->id }}">
                        <td><span class="fw-medium">{{ $webhook->name }}</span></td>
                        <td class="text-break">{{ \App\Support\Locale::identifier($webhook->url) }}</td>
                        <td>
                            @foreach ((array) $webhook->events as $event)
                                <span class="badge bg-secondary-subtle text-secondary me-1">{{ \App\MyTel\Models\Webhook::eventLabel($event) }}</span>
                            @endforeach
                        </td>
                        <td>
                            <span class="badge {{ $webhook->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $webhook->is_active ? __('common.enabled') : __('common.disabled') }}
                            </span>
                        </td>
                        <td>
                            @if ($webhook->last_delivery_at)
                                <span class="badge {{ $webhook->last_status !== null && $webhook->last_status < 300 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $webhook->last_status ?? '—' }}
                                </span>
                                <span class="rd-cell-sub">{{ \App\Support\Locale::dateTime($webhook->last_delivery_at) }}</span>
                                @if ($webhook->last_error)
                                    <span class="rd-cell-sub text-break">{{ $webhook->last_error }}</span>
                                @endif
                            @else
                                {{ __('common.never') }}
                            @endif
                        </td>
                        @if ($canManage)
                            <td class="text-end rd-rowact">
                                <span class="d-inline-flex gap-2">
                                    <a href="javascript:void(0);" class="rd-act" wire:click="sendTest({{ $webhook->id }})">{{ __('mytel.send_test') }}</a>
                                    <a href="javascript:void(0);" class="rd-act" wire:click="rotateSecret({{ $webhook->id }})"
                                       wire:confirm="{{ __('mytel.confirm_rotate_secret') }}">{{ __('mytel.rotate_secret') }}</a>
                                    <a href="javascript:void(0);" class="rd-act" wire:click="edit({{ $webhook->id }})">{{ __('common.edit') }}</a>
                                    <a href="javascript:void(0);" class="rd-act" wire:click="toggle({{ $webhook->id }})">
                                        {{ $webhook->is_active ? __('mytel.disable') : __('mytel.enable') }}
                                    </a>
                                    <a href="javascript:void(0);" class="text-danger" wire:click="delete({{ $webhook->id }})"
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
        @if ($webhooks->isEmpty())
            <div class="d-none d-md-block">
                @include('livewire.mytel.partials.empty', $empty)
            </div>
        @endif

        {{-- Phone card list (below md) --}}
        <div class="d-md-none rd-cardlist">
            @forelse ($webhooks as $webhook)
                <div class="rd-mini" wire:key="mw{{ $webhook->id }}">
                    <div class="rd-mini-head">
                        <div class="min-width-0">
                            <span class="rd-mini-title">{{ $webhook->name }}</span>
                            <span class="rd-mini-sub">{{ \App\Support\Locale::identifier($webhook->url) }}</span>
                        </div>
                        <span class="badge {{ $webhook->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} flex-shrink-0">
                            {{ $webhook->is_active ? __('common.enabled') : __('common.disabled') }}
                        </span>
                    </div>
                    {{-- The table has a header for every column; a card has not, so the date,
                         which the table shows under its status, is named here. --}}
                    <div class="mt-2">
                        <div>
                            @foreach ((array) $webhook->events as $event)
                                <span class="badge bg-secondary-subtle text-secondary me-1 mb-1">{{ \App\MyTel\Models\Webhook::eventLabel($event) }}</span>
                            @endforeach
                        </div>
                        <span class="rd-mini-sub mt-1">
                            {{ __('mytel.last_delivery') }}:
                            @if ($webhook->last_delivery_at)
                                <span class="badge {{ $webhook->last_status !== null && $webhook->last_status < 300 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $webhook->last_status ?? '—' }}</span>
                                {{ \App\Support\Locale::dateTime($webhook->last_delivery_at) }}
                            @else
                                {{ __('common.never') }}
                            @endif
                        </span>
                        @if ($webhook->last_error)
                            <span class="rd-mini-sub">{{ $webhook->last_error }}</span>
                        @endif
                    </div>
                    @if ($canManage)
                        <div class="rd-mini-acts justify-content-end mt-2">
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('mytel.send_test') }}" aria-label="{{ __('mytel.send_test') }}"
                               wire:click="sendTest({{ $webhook->id }})"><i class="ri-flask-line"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('mytel.rotate_secret') }}" aria-label="{{ __('mytel.rotate_secret') }}"
                               wire:click="rotateSecret({{ $webhook->id }})"
                               wire:confirm="{{ __('mytel.confirm_rotate_secret') }}"><i class="ri-refresh-line"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}"
                               wire:click="edit({{ $webhook->id }})"><i class="ri-pencil-line"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ $webhook->is_active ? __('mytel.disable') : __('mytel.enable') }}"
                               aria-label="{{ $webhook->is_active ? __('mytel.disable') : __('mytel.enable') }}"
                               wire:click="toggle({{ $webhook->id }})">
                                <i class="{{ $webhook->is_active ? 'ri-forbid-line' : 'ri-check-line' }}"></i>
                            </a>
                            <a href="javascript:void(0);" class="rd-iconbtn text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"
                               wire:click="delete({{ $webhook->id }})"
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
                            <h2 class="modal-title">{{ $editing ? __('mytel.edit_webhook') : __('mytel.new_webhook') }}</h2>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label" for="mt-webhook-name">{{ __('common.name') }} <span class="text-danger">*</span></label>
                                <input type="text" id="mt-webhook-name" class="form-control @error('name') is-invalid @enderror" wire:model="name" autocomplete="off">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="mt-webhook-url">{{ __('mytel.url') }} <span class="text-danger">*</span></label>
                                <input type="url" id="mt-webhook-url" class="form-control @error('url') is-invalid @enderror" wire:model="url" autocomplete="off" dir="ltr" placeholder="https://example.com/hook">
                                <small class="text-muted d-block">{{ __('mytel.url_hint') }}</small>
                                @error('url') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <span class="form-label">{{ __('mytel.events') }} <span class="text-danger">*</span></span>
                                @foreach ($events as $event)
                                    <div class="form-check">
                                        <input class="form-check-input @error('events') is-invalid @enderror" type="checkbox" id="mt-event-{{ $event }}"
                                               wire:model="events" value="{{ $event }}">
                                        <label class="form-check-label" for="mt-event-{{ $event }}">{{ \App\MyTel\Models\Webhook::eventLabel($event) }}</label>
                                    </div>
                                @endforeach
                                @error('events') <div class="text-danger">{{ $message }}</div> @enderror
                                @error('events.*') <div class="text-danger">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="mt-webhook-active" wire:model="is_active">
                                <label class="form-check-label" for="mt-webhook-active">{{ __('common.enabled') }}</label>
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
