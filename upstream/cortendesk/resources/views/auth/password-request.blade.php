@extends('layouts.guest')

@section('title', __('auth.reset_password'))

@section('content')
    <div class="card">

        <div class="card-body p-4">
            <div class="text-center mb-4">
                <h1 class="rd-auth-title">{{ __('auth.reset_password') }}</h1>
                <p class="rd-auth-sub">{{ __('auth.enter_your_username_or_email') }}</p>
            </div>

            @if (session('status'))
                <div class="alert alert-success" role="alert"><i class="ri-checkbox-circle-line me-1" aria-hidden="true"></i>{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert"><i class="ri-error-warning-line me-1" aria-hidden="true"></i>{{ $errors->first() }}</div>
            @endif

            {{-- Checked by the server, in the language of the page, as on the sign-in card. --}}
            <form method="POST" action="{{ route('password.email') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="login" class="form-label">{{ __('auth.username_or_email') }}</label>
                    <input class="form-control @error('login') is-invalid @enderror" type="text" id="login" name="login"
                           value="{{ old('login') }}" required autofocus autocomplete="username"
                           placeholder="{{ __('auth.username_or_email_placeholder') }}">
                </div>

                <div class="mb-0 d-grid">
                    <button class="btn btn-primary" type="submit">
                        <i class="ri-mail-send-line me-1" aria-hidden="true"></i> {{ __('auth.send_reset_link') }}
                    </button>
                </div>
            </form>

            <div class="rd-auth-foot">
                <a href="{{ route('login') }}"><i class="ri-arrow-left-line me-1" aria-hidden="true"></i>{{ __('auth.back_to_sign_in') }}</a>
            </div>
        </div>
    </div>
@endsection
