<div>
    <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
            {{-- On the account page the card sits among others and names itself; on
                 the two-factor page the title above it already does. --}}
            <h2 class="header-title">{{ $ownPage ? __('common.status') : __('common.two_factor_authentication') }}</h2>
            @if ($enabled)
                <span class="badge bg-success-subtle text-success"><i class="rd-dot"></i>{{ __('common.enabled') }}</span>
            @elseif ($ssoOnly)
                <span class="badge bg-success-subtle text-success">{{ __('account.two_factor_badge_sso') }}</span>
            @else
                <span class="badge bg-secondary-subtle text-secondary">{{ __('common.disabled') }}</span>
            @endif
        </div>
        <div class="card-body">

            {{-- One-time recovery codes (shown right after enable / regenerate) --}}
            @if (! empty($recoveryCodes))
                <div class="alert alert-warning">
                    {{-- Not .rd-empty-title: that component hard-sets --rd-ink and
                         would drop this heading out of the alert's own colour. --}}
                    <p class="fw-semibold mb-1"><i class="ri-key-2-line me-1"></i>{{ __('account.save_your_recovery_codes') }}</p>
                    <p class="mb-2 fs-13">{{ __('account.each_code_works_once_store') }} <strong>{{ __('account.they_wont_be_shown_again') }}</strong></p>
                    <div class="row row-cols-2 g-1 mb-2" id="recovery-codes">
                        @foreach ($recoveryCodes as $code)
                            <div class="col"><span class="rd-codechip">{{ $code }}</span></div>
                        @endforeach
                    </div>
                    {{-- Copy / Download / "{{ __('account.ive_saved_them') }}" need ~276px side by side and the
                         alert offers ~266px at 390px, so the row wraps rather than squeezing
                         the labels. ms-auto on the last one still pushes it right, on
                         whichever line it lands. --}}
                    {{-- The file is named after the product this console is configured as. --}}
                    @php($recoveryFile = (\Illuminate\Support\Str::slug((string) config('brand.name')) ?: 'mytel-remote').'-recovery-codes.txt')
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-light"
                                onclick="rdCopy(Array.from(document.querySelectorAll('#recovery-codes span')).map(e=>e.textContent.trim()).join('\n'), this)">
                            <i class="ri-file-copy-line me-1"></i>{{ __('account.copy') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-light"
                                onclick="(function(){var t=Array.from(document.querySelectorAll('#recovery-codes span')).map(e=>e.textContent.trim()).join('\n');var b=new Blob([t],{type:'text/plain'});var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download='{{ $recoveryFile }}';a.click();})()">
                            <i class="ri-download-2-line me-1"></i>{{ __('common.download') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-primary ms-auto" wire:click="dismissRecoveryCodes">
                            {{ __('account.ive_saved_them') }}
                        </button>
                    </div>
                </div>
            @endif

            @if ($enabled && $ssoOnly)
                {{-- Turned on before 1.19 (issue #129): nothing asks for the code,
                     and there is no password to confirm turning it off with. --}}
                <div class="alert alert-success py-2 fs-13"><i class="ri-shield-check-line me-1"></i>{{ __('account.two_factor_handled_by_sso') }}</div>
                <button type="button" class="btn btn-outline-light" wire:click="disable">
                    <i class="ri-shield-cross-line me-1"></i>{{ __('account.disable_2fa') }}
                </button>
            @elseif ($enabled)
                {{-- Enabled state: status + recovery count + disable/regenerate --}}
                @if (empty($recoveryCodes))
                    <p class="text-muted mb-3">
                        {{ __('account.two_factor_authentication_is_protecting') }}
                        @if ($confirmedAt){{ __('account.enabled_since_date', ['date' => \App\Support\Locale::date($confirmedAt)]) }}@endif
                        {{ trans_choice('account.you_have_count_recovery_code', $remaining) }}
                        @if ($remaining <= 2)
                            <span class="badge bg-warning-subtle text-warning ms-1">{{ __('account.running_low_regenerate_soon') }}</span>
                        @endif
                    </p>

                    @if ($required)
                        <div class="alert alert-info py-2 fs-13"><i class="ri-lock-line me-1"></i>{{ __('account.your_account_requires_two_factor') }}</div>
                    @endif

                    <div class="rd-inset">
                        <label class="form-label">{{ __('account.account_password') }}</label>
                        <input type="password" class="form-control @error('disablePassword') is-invalid @enderror"
                               wire:model="disablePassword" autocomplete="current-password" style="max-width:320px;">
                        @error('disablePassword') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        {{-- "Regenerate recovery codes" alone is ~180px; with "Disable 2FA"
                             beside it the pair overruns the ~266px inside the inset at 390px. --}}
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-outline-light" wire:click="regenerateRecoveryCodes">
                                <i class="ri-refresh-line me-1"></i>{{ __('account.regenerate_recovery_codes') }}
                            </button>
                            @unless ($required)
                                <button type="button" class="btn btn-outline-danger" wire:click="disable">
                                    <i class="ri-shield-cross-line me-1"></i>{{ __('account.disable_2fa') }}
                                </button>
                            @endunless
                        </div>
                        <div class="form-text">{{ __('account.re_enter_your_password_to') }}</div>
                    </div>
                @endif

            @elseif ($settingUp)
                {{-- Wizard: scan QR + confirm code --}}
                <p class="text-muted">{{ __('account.scan_this_qr_code_with') }}</p>

                <div class="row">
                    {{-- On the padding of the card, as the sentence above it and the key box beside
                         it: centred in its column, the code began 30 px to the right of both. --}}
                    <div class="col-md-5 mb-3">
                        <div class="d-inline-block bg-white rounded p-2">{!! $qrSvg !!}</div>
                    </div>
                    <div class="col-md-7">
                        {{-- The key is read and typed by hand: it wraps in groups of four instead
                             of being cut off in a one-line field. It is an island of the
                             left-to-right page whatever the language: flush to the end of the
                             line on a Persian page, it asked to be read from the right, and the
                             groups were typed in reverse. --}}
                        <label class="form-label fs-13 text-muted mb-1" for="tf-secret">{{ __('account.cant_scan_enter_this_key') }}</label>
                        <div class="rd-secret mb-3">
                            <span class="rd-mono rd-secret-text" id="tf-secret" dir="ltr">{{ trim(chunk_split($secret, 4, ' ')) }}</span>
                            <button type="button" class="btn btn-sm btn-light rd-secret-copy" title="{{ __('common.copy') }}" aria-label="{{ __('common.copy') }}"
                                    onclick="rdCopy(this.previousElementSibling.textContent.replace(/\s+/g, ''), this)">
                                <i class="ri-file-copy-line" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form wire:submit="confirmSetup">
                            <label class="form-label">{{ __('common.verification_code') }}</label>
                            {{-- The full width of the card on a phone like the other fields, short
                                 from sm up — but wide enough for the six digits of its example,
                                 which used to lose its last one at the border. The feedback stays
                                 inside the column, beside its control. --}}
                            <div class="row">
                                <div class="col-12 col-sm-4">
                                    <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                                           class="form-control @error('confirmCode') is-invalid @enderror"
                                           dir="ltr" wire:model="confirmCode" placeholder="123456">
                                    @error('confirmCode') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            <div class="d-flex gap-2 mt-3">
                                <button type="submit" class="btn btn-primary"><i class="ri-check-line me-1"></i>{{ __('account.verify_and_enable') }}</button>
                                <button type="button" class="btn btn-light" wire:click="cancelSetup">{{ __('common.cancel') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

            @elseif ($ssoOnly)
                {{-- Signs in only through the identity provider (issue #129). --}}
                <div class="alert alert-success py-2 fs-13 mb-0"><i class="ri-shield-check-line me-1"></i>{{ __('account.two_factor_handled_by_sso') }}</div>
            @else
                {{-- Off, not yet setting up --}}
                <p class="text-muted">{{ __('account.add_second_step_to_your') }}</p>
                @if ($required && $ssoSession)
                    <div class="alert alert-info py-2 fs-13"><i class="ri-information-line me-1"></i>{{ __('account.two_factor_required_for_password') }}</div>
                @elseif ($required)
                    <div class="alert alert-warning py-2 fs-13"><i class="ri-error-warning-line me-1"></i>{{ __('account.two_factor_authentication_is_required') }}</div>
                @endif
                <button type="button" class="btn btn-primary" wire:click="startSetup">
                    <i class="ri-shield-check-line me-1"></i>{{ __('account.enable_two_factor_authentication') }}
                </button>
            @endif
        </div>
    </div>
</div>
