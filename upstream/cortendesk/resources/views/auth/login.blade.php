@extends('layouts.guest')

@section('title', __('common.sign_in'))

@section('content')
    <div class="card">

        <div class="card-body p-4">

            @php
                $oidc = app(\App\Services\OidcService::class);
                $ssoEnabled = $oidc->isEnabled();
                $passwordDisabled = $oidc->localLoginDisabled();
            @endphp

            <div class="text-center mb-4">
                {{-- The title of the page: the slogan beside the card is a paragraph. --}}
                <h1 class="rd-auth-title">{{ __('common.sign_in') }}</h1>
                <p class="rd-auth-sub">
                    {{ $passwordDisabled
                        ? __('auth.use_your_organisation_account_to')
                        : __('auth.enter_your_username_and_password') }}
                </p>
            </div>

            @if ($httpsOnly ?? false)
                <div class="alert alert-warning" role="alert">
                    {!! __('auth.sign_in_only_works_over', [
                        'setting' => '<code>SESSION_SECURE_COOKIE=true</code>',
                        'address' => '<code>https://</code>',
                        'remove' => '<code>SESSION_SECURE_COOKIE</code>',
                    ]) !!}
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-success" role="alert">
                    <i class="ri-checkbox-circle-line me-1" aria-hidden="true"></i>{{ session('status') }}
                </div>
            @endif

            {{-- Why the visitor landed here: a signed-in page asked for an account. --}}
            @if (session('notice'))
                <div class="alert alert-info" role="alert">
                    <i class="ri-information-line me-1" aria-hidden="true"></i>{{ session('notice') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="ri-error-warning-line me-1" aria-hidden="true"></i>{{ $errors->first() }}
                    {{-- A link that is no good is answered with the way to ask for another, as
                         a link of its own: set as the last words of the message it read as
                         the end of a sentence and gave nothing to click. Only where a relay
                         can deliver the new one. --}}
                    @if ($errors->has('reset_link') && app(\App\Services\MailSettings::class)->isEnabled())
                        <a href="{{ route('password.request') }}" class="alert-link">{{ __('messages.reset_request_new') }}</a>
                    @endif
                </div>
            @endif

            @if ($ssoEnabled)
                <div class="mb-3 d-grid">
                    <a href="{{ route('login.oidc') }}" class="btn btn-outline-primary">
                        <i class="ri-shield-user-line me-1"></i> {{ $oidc->buttonLabel() }}
                    </a>
                </div>

                @unless ($passwordDisabled)
                    <div class="rd-auth-or">
                        <hr class="flex-grow-1 my-0">
                        <span>{{ __('auth.or') }}</span>
                        <hr class="flex-grow-1 my-0">
                    </div>
                @endunless
            @endif

            @unless ($passwordDisabled)
            {{-- The form is checked by the server, not by the browser: the browser's own
                 bubble is written in the language of the browser, and a Persian visitor
                 on an English one was answered in English. The server's banner says it
                 in the language of the page, and the field wears the mark of an error. --}}
            <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="username" class="form-label">{{ __('common.username') }}</label>
                    {{-- A user name is an identifier: on a Persian page the theme's sheet
                         lets a field take the direction of what is typed into it, so one
                         written in Latin letters keeps its order. --}}
                    <input class="form-control @error('username') is-invalid @enderror" type="text" id="username" name="username"
                           value="{{ old('username') }}" required autofocus autocomplete="username"
                           placeholder="{{ __('auth.enter_your_username') }}">
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">{{ __('common.password') }}</label>
                    <div class="input-group input-group-merge">
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                               required autocomplete="current-password" placeholder="{{ __('auth.enter_your_password') }}">
                        <div class="input-group-text" data-password="false">
                            <span class="rd-password-eye"></span>
                        </div>
                    </div>
                </div>

                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" checked>
                        <label class="form-check-label" for="remember">{{ __('auth.remember_me') }}</label>
                    </div>
                    {{-- Only offered when a relay exists to deliver the link. --}}
                    @if (app(\App\Services\MailSettings::class)->isEnabled())
                        <a href="{{ route('password.request') }}" class="rd-auth-quiet">{{ __('auth.forgot_password') }}</a>
                    @endif
                </div>

                <div class="mb-0 d-grid">
                    <button class="btn btn-primary" type="submit">
                        <i class="ri-arrow-right-line me-1" aria-hidden="true"></i> {{ __('auth.log_in') }}
                    </button>
                </div>

                {{-- Without a relay there is no link to offer; a line says so instead of
                     leaving the visitor to look for one. After a bounce from the request
                     form the card already says it in its notice: once is enough. --}}
                @unless (app(\App\Services\MailSettings::class)->isEnabled() || session('notice'))
                    <p class="rd-auth-quiet-reset">{{ __('auth.reset_not_available_here') }}</p>
                @endunless
            </form>
            @endunless

            {{-- A quiet link to the published client installers. Just a link,
                 not tiles: the sign-in card stays a sign-in card, and the
                 /downloads page is the place that lists builds. Hidden when
                 nothing is published or the operator turns it off. --}}
            @php
                $showDownloads = \App\Models\Setting::get(
                    'downloads_on_login',
                    config('cortendesk.downloads_on_login') ? '1' : '0'
                ) === '1' && \App\Models\ClientDownload::published()->exists();
            @endphp

            @if ($showDownloads)
                <div class="text-center mt-4">
                    <a href="{{ route('downloads.index') }}" class="rd-auth-quiet">
                        {{-- A plain arrow: the tray of the other download mark, small and beside
                             the words, read as a stray letter on the Persian page. --}}
                        <i class="ri-arrow-down-line me-2" aria-hidden="true"></i>{{ __('auth.download_client') }}
                    </a>
                </div>
            @endif
        </div>
    </div>
@endsection
