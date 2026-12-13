<div>
    <div class="card">

        {{-- Toolbar. No title of its own: the page title right above already names the card. --}}
        <div class="rd-toolbar">
            <div>
                <p class="rd-card-sub mb-0">
                    {{ __('downloads.installers_you_built_with') }} <strong>{{ __('common.build_installers') }}</strong>{{ __('downloads.published_on_sign_in_page') }}
                    <a href="{{ route('downloads.index') }}" target="_blank" rel="noopener">{{ route('downloads.index') }}</a>
                    {{ __('downloads.link_anyone_can_open_no') }}
                </p>
            </div>
            <div class="rd-toolbar-actions">
                <button type="button" class="btn btn-primary" wire:click="create" @disabled(! $canManage)>
                    <i class="ri-upload-2-line me-1" aria-hidden="true"></i>{{ __('downloads.upload_build') }}
                </button>
            </div>
        </div>

        {{-- Desktop table (md and up). rd-col-compact keeps a short value on one line and
             takes only the room it needs. The platform mark stands in the label cell, the
             way it does in the card and in the preview below: a column of its own cost
             more room than the label had, and the label broke in two. --}}
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover table-centered mb-0">
                <thead>
                <tr>
                    <th>{{ __('downloads.label') }}</th>
                    <th>{{ __('downloads.file') }}</th>
                    <th class="rd-col-compact">{{ __('common.size') }}</th>
                    <th class="rd-col-compact">{{ __('common.version') }}</th>
                    <th class="rd-col-compact">{{ __('downloads.downloads') }}</th>
                    <th class="rd-col-compact">{{ __('common.status') }}</th>
                    <th class="text-end">{{ __('common.action') }}</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($downloads as $download)
                    <tr wire:key="cd-{{ $download->id }}">
                        <td>
                            {{-- The label is cut short with its whole text on the pointer, rather
                                 than broken in two or pushed over its neighbours. --}}
                            <div class="d-inline-flex align-items-center gap-2 max-width-100">
                                <x-platform-icon :platform="$download->platform" size="fs-20" class="flex-shrink-0" />
                                <span class="fw-semibold text-truncate" title="{{ $download->label }}">{{ $download->label }}</span>
                            </div>
                            @if ($download->notes)
                                <span class="d-block rd-card-sub">{{ $download->notes }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="rd-mono fs-13">{{ $download->original_name }}</span>
                            @unless ($download->fileExists())
                                {{-- The bytes live in the /data volume; a row without them
                                     means the volume was replaced, not that the row is wrong. --}}
                                <span class="badge bg-danger-subtle text-danger ms-1" title="{{ __('downloads.stored_file_is_missing_from') }}">{{ __('downloads.file_missing') }}</span>
                            @endunless
                        </td>
                        <td class="rd-col-compact">{{ $download->humanSize() }}</td>
                        <td class="rd-col-compact">{{ $download->version ? \App\Support\Locale::identifier($download->version) : '—' }}</td>
                        {{-- The count is written out with its unit: a Persian zero on its own
                             is a dot, and reads as a switched-on control rather than a number. --}}
                        <td class="rd-col-compact">
                            {{ trans_choice('downloads.count_downloads', $download->download_count, ['count' => \App\Support\Locale::number($download->download_count)]) }}
                        </td>
                        <td class="rd-col-compact">
                            @if ($download->is_published)
                                <span class="badge bg-success-subtle text-success">{{ __('downloads.published') }}</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">{{ __('downloads.hidden') }}</span>
                            @endif
                        </td>
                        <td class="text-end rd-rowact">
                            <a href="javascript:void(0);" class="rd-iconbtn me-1" title="{{ __('downloads.move_up') }}" aria-label="{{ __('downloads.move_up') }}"
                               wire:click="move({{ $download->id }}, 'up')"><i class="ri-arrow-up-line" aria-hidden="true"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn me-2" title="{{ __('downloads.move_down') }}" aria-label="{{ __('downloads.move_down') }}"
                               wire:click="move({{ $download->id }}, 'down')"><i class="ri-arrow-down-line" aria-hidden="true"></i></a>
                            <a href="javascript:void(0);" class="rd-act me-2"
                               wire:click="togglePublished({{ $download->id }})">{{ $download->is_published ? __('downloads.hide') : __('downloads.publish') }}</a>
                            <a href="javascript:void(0);" class="rd-act me-2" wire:click="edit({{ $download->id }})">{{ __('common.edit') }}</a>
                            <a href="javascript:void(0);" class="text-danger"
                               wire:click="deleteDownload({{ $download->id }})"
                               wire:confirm="{{ __('downloads.delete_this_build_uploaded_file') }}" data-rd-confirm="delete">{{ __('common.delete') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="rd-empty-cell">
                            <div class="rd-empty">
                                <div class="rd-empty-icon"><i class="ri-download-cloud-line"></i></div>
                                <p class="rd-empty-title">{{ __('downloads.no_client_builds_uploaded_yet') }}</p>
                                <p class="rd-empty-text">
                                    {{ __('downloads.build_installer_with') }} <strong>{{ __('common.build_installers') }}</strong>{{ __('downloads.then_upload_it_here_cortendesk', ['product' => \App\Support\ProductName::for()]) }}
                                </p>
                                <button type="button" class="btn btn-sm btn-outline-light" wire:click="create" @disabled(! $canManage)>{{ __('downloads.upload_build') }}</button>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile card list (below md) --}}
        <div class="d-md-none rd-cardlist">
            @forelse ($downloads as $download)
                <div class="rd-mini" wire:key="mcd-{{ $download->id }}">
                    <div class="rd-mini-head">
                        {{-- The icon at the size of the preview tile below, so the one
                             platform is not drawn two ways on one page. --}}
                        <div class="d-flex align-items-center gap-2 min-width-0">
                            <x-platform-icon :platform="$download->platform" size="fs-22" class="flex-shrink-0" />
                            <div class="min-width-0">
                                <span class="rd-mini-title">{{ $download->label }}</span>
                                <span class="rd-mini-sub rd-mono">{{ $download->original_name }}</span>
                            </div>
                        </div>
                        @if ($download->is_published)
                            <span class="badge bg-success-subtle text-success">{{ __('downloads.published') }}</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">{{ __('downloads.hidden') }}</span>
                        @endif
                    </div>
                    <div class="rd-mini-foot">
                        {{-- Size, version and count are each an island of their own. Set as one
                             string, the Latin unit of the size takes the numbers after it
                             into its run, and in right-to-left the count stands apart
                             from its word. A version is data and keeps its Latin digits. --}}
                        <span class="rd-mini-sub">
                            {{ \App\Support\Locale::identifier($download->humanSize()) }}@if ($download->version) · {{ \App\Support\Locale::identifier($download->version) }}@endif ·
                            {{ trans_choice('downloads.count_downloads', $download->download_count, ['count' => \App\Support\Locale::number($download->download_count)]) }}
                        </span>
                        {{-- The same five actions as the table, so the order of the builds can
                             be changed from a phone too. --}}
                        <div class="rd-mini-acts">
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('downloads.move_up') }}" aria-label="{{ __('downloads.move_up') }}"
                               wire:click="move({{ $download->id }}, 'up')"><i class="ri-arrow-up-line" aria-hidden="true"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('downloads.move_down') }}" aria-label="{{ __('downloads.move_down') }}"
                               wire:click="move({{ $download->id }}, 'down')"><i class="ri-arrow-down-line" aria-hidden="true"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ $download->is_published ? __('downloads.hide') : __('downloads.publish') }}" aria-label="{{ $download->is_published ? __('downloads.hide') : __('downloads.publish') }}"
                               wire:click="togglePublished({{ $download->id }})"><i class="{{ $download->is_published ? 'ri-eye-off-line' : 'ri-eye-line' }}" aria-hidden="true"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}"
                               wire:click="edit({{ $download->id }})"><i class="ri-pencil-line" aria-hidden="true"></i></a>
                            <a href="javascript:void(0);" class="rd-iconbtn text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}"
                               wire:click="deleteDownload({{ $download->id }})"
                               wire:confirm="{{ __('downloads.delete_this_build_uploaded_file') }}" data-rd-confirm="delete"><i class="ri-delete-bin-line" aria-hidden="true"></i></a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rd-empty">
                    <div class="rd-empty-icon"><i class="ri-download-cloud-line"></i></div>
                    <p class="rd-empty-title">{{ __('downloads.no_client_builds_uploaded_yet') }}</p>
                    <button type="button" class="btn btn-sm btn-outline-light" wire:click="create" @disabled(! $canManage)>{{ __('downloads.upload_build') }}</button>
                </div>
            @endforelse
        </div>
    </div>

    {{-- Preview of what the sign-in page shows, so publishing is not a guess --}}
    @if ($downloads->where('is_published', true)->isNotEmpty())
        <div class="card">
            <div class="card-header">
                <h2 class="card-title mb-0">{{ __('downloads.sign_in_page_preview') }}</h2>
            </div>
            <div class="card-body">
                <x-client-download-links :downloads="$downloads->where('is_published', true)->values()" compact />
            </div>
        </div>
    @endif

    {{-- Upload / edit modal (plain Bootstrap markup, toggled by Livewire) --}}
    @if ($showModal)
        {{-- rd-scrim: this dialog paints its own backdrop (the theme's scrim for every dialog). --}}
        <div class="modal fade show d-block rd-scrim" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="cd-title">
            {{-- modal-lg: with a one-line file field the body would be taller than a laptop
                 screen, and in Persian the help under "Published" was cut mid-sentence. --}}
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form wire:submit="save">
                        <div class="modal-header">
                            <h2 class="modal-title" id="cd-title">{{ $editing ? __('downloads.edit_build') : __('downloads.upload_build') }}</h2>
                            <button type="button" class="btn-close" wire:click="closeModal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">

                            <div class="mb-3">
                                <label class="form-label" for="cd-file">
                                    {{ __('downloads.installer') }} {!! $editing ? '' : '<span class="text-danger">*</span>' !!}
                                </label>
                                {{-- rd-filepick: the browser's own file control is in the browser's
                                     language and paint. This one is the theme's; the real input
                                     stays behind it, and it is still what Livewire listens to.
                                     The row is wire:ignore because the name of the file in flight
                                     is written by the script at the foot of this view: Livewire
                                     re-renders while a large file uploads, and would otherwise
                                     put the empty text back. The invalid state stays on the
                                     outer box, which Livewire does update. --}}
                                <div class="rd-filepick @error('file') is-invalid @enderror">
                                    <div class="rd-filepick-row" wire:ignore>
                                        <input type="file" id="cd-file" class="visually-hidden" tabindex="-1" wire:model="file">
                                        <button type="button" class="btn btn-sm btn-light" data-cd-pick>
                                            <i class="ri-folder-open-line me-1" aria-hidden="true"></i>{{ __('downloads.choose_file') }}
                                        </button>
                                        <span class="rd-filepick-name {{ ($file || $editing) ? '' : 'rd-filepick-empty' }}" data-cd-name
                                              data-empty="{{ __('downloads.no_file_chosen') }}" aria-live="polite">{{ $file instanceof \Illuminate\Http\UploadedFile ? $file->getClientOriginalName() : ($downloads->firstWhere('id', $editing)?->original_name ?? __('downloads.no_file_chosen')) }}</span>
                                    </div>
                                    {{-- Upload feedback, driven by the script at the foot of this view.

                                         A wrong type or an oversize file is refused in the browser,
                                         before a byte is sent; nobody should wait out a 3 GB upload to
                                         be told it was never going to be accepted (issue #192). The
                                         server checks both again on Save.

                                         The last message covers what the browser cannot foresee: a
                                         file of an allowed size that the server still does not take
                                         (a proxy's own size limit or timeout, a full disk, PHP out of
                                         time). None of that re-renders anything. --}}
                                    <div wire:ignore data-cd-upload
                                         data-extensions="{{ implode(',', \App\Support\ClientPlatform::allowedExtensions()) }}"
                                         data-max-bytes="{{ $maxKb * 1024 }}"
                                         data-msg-type="{{ __('messages.file_type_not_allowed', ['allowed' => implode(', ', \App\Support\ClientPlatform::allowedExtensions())]) }}"
                                         data-msg-size="{{ __('messages.build_too_large', ['mb' => round($maxKb / 1024)]) }}"
                                         data-msg-rejected="{{ __('downloads.that_file_was_rejected_before', ['mb' => round($maxKb / 1024)]) }}">
                                        <div class="mt-2" style="display: none;" data-cd-upload-progress>
                                            <div class="progress" role="progressbar" aria-label="{{ __('common.uploading') }}"
                                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                                <div class="progress-bar" style="width: 0;"></div>
                                            </div>
                                            <div class="form-text">{{ __('common.uploading') }} <span data-cd-upload-percent>0%</span></div>
                                        </div>
                                        <div class="invalid-feedback" style="display: none;" data-cd-upload-error></div>
                                    </div>
                                </div>
                                @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                <div class="form-text">
                                    {{ $editing ? __('downloads.pick_file_only_to_replace') : '' }}
                                    {{ __('downloads.up_to_mb_mb_platform', ['mb' => round($maxKb / 1024)]) }}
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="cd-label">{{ __('downloads.label') }} <span class="text-danger">*</span></label>
                                <input type="text" id="cd-label" class="form-control @error('label') is-invalid @enderror"
                                       wire:model="label" autocomplete="off" placeholder="{{ __('downloads.e_g_windows_64_bit') }}">
                                @error('label') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label" for="cd-platform">{{ __('downloads.platform_icon') }}</label>
                                    <select id="cd-platform" class="form-select @error('platform') is-invalid @enderror"
                                            wire:model="platform">
                                        @foreach ($platformOptions as $value => $text)
                                            <option value="{{ $value }}">{{ $text }}</option>
                                        @endforeach
                                    </select>
                                    @error('platform') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label" for="cd-version">{{ __('common.version') }}</label>
                                    <input type="text" id="cd-version" class="form-control rd-version @error('version') is-invalid @enderror"
                                           wire:model="version" placeholder="{{ __('downloads.e_g_1_4_0') }}">
                                    @error('version') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="cd-notes">{{ __('common.note') }}</label>
                                <textarea id="cd-notes" rows="2" class="form-control @error('notes') is-invalid @enderror"
                                          wire:model="notes" placeholder="{{ __('downloads.shown_under_label_in_console') }}"></textarea>
                                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="cd-published"
                                           wire:model="isPublished">
                                    <label class="form-check-label" for="cd-published">{{ __('downloads.published') }}</label>
                                </div>
                                <div class="form-text">
                                    {{ __('downloads.published_builds_are_downloadable_by') }} <strong>{{ __('downloads.anyone') }}</strong> {{ __('downloads.with_link_that_is_what') }}
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" wire:click="closeModal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-primary" wire:target="file" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">{{ $editing ? __('account.save_changes') : __('downloads.upload') }}</span>
                                <span wire:loading wire:target="save">{{ __('common.saving') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @script
    <script>
        // Registered once per component, on document, so it still fires for the
        // modal markup Livewire adds and removes on each open/close.
        const cdBox = () => document.querySelector('[data-cd-upload]');
        const cdFile = () => document.querySelector('#cd-file');

        const cdError = (message) => {
            const el = cdBox()?.querySelector('[data-cd-upload-error]');
            if (el) {
                el.textContent = message;
                el.style.display = message ? 'block' : 'none';
            }
        };

        // The name next to the picker button. Livewire never re-renders it (the row
        // is wire:ignore), so it is kept true from here: at once when a file is
        // chosen, long before a large one has finished uploading.
        const cdName = (name) => {
            const el = document.querySelector('[data-cd-name]');
            if (! el) {
                return;
            }
            el.textContent = name || el.dataset.empty;
            el.classList.toggle('rd-filepick-empty', ! name);
        };

        // The button stands in for the file control it sits in front of.
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-cd-pick]');
            if (button) {
                cdFile()?.click();
            }
        });

        // null hides the bar.
        const cdProgress = (percent) => {
            const el = cdBox()?.querySelector('[data-cd-upload-progress]');
            if (! el) {
                return;
            }
            el.style.display = percent === null ? 'none' : 'block';
            el.querySelector('.progress').setAttribute('aria-valuenow', percent ?? 0);
            el.querySelector('.progress-bar').style.width = (percent ?? 0) + '%';
            el.querySelector('[data-cd-upload-percent]').textContent = (percent ?? 0) + '%';
        };

        // Capture phase: this runs before Livewire's own change listener on the
        // input, so stopping the event here means the upload never starts.
        document.addEventListener('change', (event) => {
            const box = cdBox();
            const file = event.target.id === 'cd-file' ? event.target.files[0] : null;
            if (! box || ! file) {
                return;
            }

            const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
            let message = '';
            if (! box.dataset.extensions.split(',').includes(extension)) {
                message = box.dataset.msgType;
            } else if (file.size > Number(box.dataset.maxBytes)) {
                message = box.dataset.msgSize;
            }

            if (message) {
                event.stopPropagation();
                event.target.value = '';
                // Drop a file staged by an earlier pick, so Save cannot store
                // one the operator no longer sees in the field.
                $wire.set('file', null);
                cdProgress(null);
            }
            cdError(message);
            cdName(message ? '' : file.name);
        }, true);

        // A cancelled upload leaves nothing staged, so the name goes with it.
        document.addEventListener('livewire-upload-cancel', () => cdName(''));

        // So does a file the server drops while saving (the disk was full, the
        // store failed): the row is never re-rendered, only told from here.
        $wire.$watch('file', (value) => {
            if (value === null || value === '') {
                cdName('');
            }
        });

        document.addEventListener('livewire-upload-start', () => { cdError(''); cdProgress(0); });
        document.addEventListener('livewire-upload-progress', (event) => cdProgress(event.detail.progress));
        document.addEventListener('livewire-upload-finish', () => cdProgress(null));
        document.addEventListener('livewire-upload-cancel', () => cdProgress(null));
        document.addEventListener('livewire-upload-error', () => {
            cdProgress(null);
            cdError(cdBox()?.dataset.msgRejected ?? '');
        });
    </script>
    @endscript
</div>
