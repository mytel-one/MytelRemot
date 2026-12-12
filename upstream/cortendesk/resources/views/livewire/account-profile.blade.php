<div>
    {{-- ---------------------------------------------------------------- Profile --}}
    <div class="card">
        <div class="card-header">
            <h2 class="header-title">{{ __('common.profile') }}</h2>
        </div>
        <div class="card-body">
            {{-- Identity strip: who you are signed in as, before the fields that change it. --}}
            <div class="rd-cell {{ $user->is_admin ? 'rd-tone-accent' : 'rd-tone-purple' }} mb-3">
                <span class="rd-avatar rd-avatar-lg">{{ strtoupper(substr($user->username, 0, 1)) }}</span>
                <div class="min-width-0">
                    <span class="rd-cell-title">{{ $user->name ?: $user->username }}</span>
                    <span class="rd-cell-sub">
                        {{ $user->email ?: __('account.no_email_on_file') }}
                        @if ($user->isSsoLinked())
                            · {{ __('account.signed_in_with_sso') }}
                        @endif
                    </span>
                </div>
            </div>

            @if ($profileSaved)
                <div class="alert alert-success py-2" wire:poll.4s="$set('profileSaved', false)">
                    <i class="ri-check-line me-1"></i>{{ __('account.profile_saved') }}
                </div>
            @endif

            <form wire:submit="saveProfile">
                <div class="mb-3">
                    <label class="form-label" for="account-username">{{ __('common.username') }}</label>
                    {{-- Read-only, not disabled: the disabled colour was too faint to read
                         (2.35:1 in the light theme) and a disabled field cannot be
                         selected, so the user could not copy their own sign-in name. --}}
                    <input type="text" id="account-username" class="form-control" dir="ltr" value="{{ $user->username }}" readonly>
                    <div class="form-text">
                        {{ __('account.your_sign_in_name_only') }}
                    </div>
                </div>

                <div class="mb-3">
                    <label for="account-name" class="form-label">{{ __('common.display_name') }}</label>
                    {{-- A name is prose: it takes its direction from its first letter, so a
                         Persian name starts on the right and a Latin one on the left. --}}
                    <input type="text" id="account-name" class="form-control @error('name') is-invalid @enderror"
                           dir="auto" wire:model="name" placeholder="{{ __('account.your_name') }}">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="account-email" class="form-label">{{ __('common.email') }}</label>
                    {{-- An address: it reads from the left in either language. --}}
                    <input type="email" id="account-email" class="form-control @error('email') is-invalid @enderror"
                           dir="ltr" wire:model="email" placeholder="you@example.com">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    @if ($user->isSsoLinked())
                        <div class="form-text">
                            <i class="ri-information-line me-1"></i>{{ __('account.your_name_and_email_come') }}
                        </div>
                    @endif
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="ri-save-line me-1"></i>{{ __('account.save_changes') }}
                </button>
            </form>
        </div>
    </div>

    {{-- --------------------------------------------------------------- Password --}}
    @if ($user->isSsoProvisioned())
        <div class="card">
            <div class="card-header">
                <h2 class="header-title">{{ __('common.password') }}</h2>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-start gap-2 rd-inset mb-0">
                    <i class="ri-shield-user-line fs-20 text-primary"></i>
                    <div class="text-muted">
                        {{ __('account.this_account_signs_in_through') }}
                        {{ __('account.manage_your_credentials_with_your') }}
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-header">
                <h2 class="header-title">{{ __('account.change_password') }}</h2>
            </div>
            <div class="card-body">
                @if ($passwordSaved)
                    <div class="alert alert-success py-2" wire:poll.4s="$set('passwordSaved', false)">
                        <i class="ri-check-line me-1"></i>{{ __('account.password_changed') }}
                    </div>
                @endif

                <form wire:submit="updatePassword">
                    <div class="mb-3">
                        <label for="current-password" class="form-label">{{ __('account.current_password') }}</label>
                        <input type="password" id="current-password" autocomplete="current-password"
                               class="form-control @error('currentPassword') is-invalid @enderror"
                               wire:model="currentPassword">
                        @error('currentPassword') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label for="new-password" class="form-label">{{ __('common.new_password') }}</label>
                        <input type="password" id="new-password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror"
                               wire:model="password">
                        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">{{ __('common.password_min_length', ['min' => \App\Support\PasswordRules::minLength()]) }}</div>
                    </div>

                    <div class="mb-3">
                        <label for="confirm-password" class="form-label">{{ __('common.confirm_new_password') }}</label>
                        <input type="password" id="confirm-password" autocomplete="new-password"
                               class="form-control @error('passwordConfirmation') is-invalid @enderror"
                               wire:model="passwordConfirmation">
                        @error('passwordConfirmation') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <button type="submit" class="btn btn-outline-primary">
                        <i class="ri-key-2-line me-1"></i>{{ __('account.change_password') }}
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- ------------------------------------------------------------- Appearance --}}
    <div class="card">
        <div class="card-header">
            <h2 class="header-title">{{ __('account.appearance') }}</h2>
        </div>
        <div class="card-body">
            {{-- Each label on one line. On a phone the buttons are flex boxes and
                 "Match system" broke over two, taller than its neighbours; below
                 sm the third is called by the word alone and the three keep less
                 padding at their ends, so they still fit a 360-pixel screen. --}}
            <div class="btn-group" role="group" aria-label="{{ __('account.appearance') }}">
                <input type="radio" class="btn-check" id="theme-dark" value="dark" wire:model.live="theme">
                <label class="btn btn-outline-primary px-2 px-sm-3 text-nowrap" for="theme-dark"><i class="ri-moon-line me-1"></i>{{ __('account.dark') }}</label>
                <input type="radio" class="btn-check" id="theme-light" value="light" wire:model.live="theme">
                <label class="btn btn-outline-primary px-2 px-sm-3 text-nowrap" for="theme-light"><i class="ri-sun-line me-1"></i>{{ __('account.light') }}</label>
                <input type="radio" class="btn-check" id="theme-system" value="system" wire:model.live="theme">
                <label class="btn btn-outline-primary px-2 px-sm-3 text-nowrap" for="theme-system">
                    <i class="ri-computer-line me-1"></i><span class="d-sm-none">{{ __('common.system') }}</span><span class="d-none d-sm-inline">{{ __('account.match_system') }}</span>
                </label>
            </div>
            @error('theme') <div class="text-danger fs-13 mt-2">{{ $message }}</div> @enderror
            <p class="text-muted fs-13 mb-0 mt-2">{{ __('account.saved_to_your_account_so') }}</p>

            <hr>
            <label for="account-locale" class="form-label">{{ __('account.language') }}</label>
            {{-- As wide as its longest option from sm up; the full width of the card on
                 a phone, like the fields above it. --}}
            <div class="row">
                <div class="col-12 col-sm-auto">
                    <select id="account-locale" class="form-select @error('locale') is-invalid @enderror" wire:model.live="locale">
                        <option value="">{{ __('account.match_browser') }}</option>
                        @foreach (\App\Models\User::LOCALES as $code => $name)
                            <option value="{{ $code }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @error('locale') <div class="text-danger fs-13 mt-2">{{ $message }}</div> @enderror
            <p class="text-muted fs-13 mb-0 mt-2">{{ __('account.saved_to_your_account_anything') }}</p>
        </div>
    </div>

    {{-- The switch in the top bar applies and saves the theme on its own (shell.js)
         and tells this component nothing, so the segmented control kept the theme
         that was saved when the page loaded: on a dark page it showed "Light" as
         chosen. The page writes the theme it applies on <html>; follow that
         attribute, and the control can no longer disagree with the page. --}}
    @script
    <script>
        (() => {
            const root = document.documentElement;
            let saving = false;

            const follow = () => {
                // While a save is out, the page is looked at again once it settles.
                if (saving) {
                    return;
                }

                const theme = root.getAttribute('data-rd-theme-pref');

                // The theme the component already holds. Picking a segment makes
                // the shell apply it, which rewrites the attribute as well.
                if (! theme || theme === $wire.theme) {
                    return;
                }

                saving = true;
                // The answer makes the shell apply the theme once more, which wakes
                // this observer again; by then the theme held is the one on the page.
                const settled = () => {
                    saving = false;
                    follow();
                };
                $wire.set('theme', theme).then(settled, settled);
            };

            new MutationObserver(follow).observe(root, { attributes: true, attributeFilter: ['data-rd-theme-pref'] });
        })();
    </script>
    @endscript
</div>
