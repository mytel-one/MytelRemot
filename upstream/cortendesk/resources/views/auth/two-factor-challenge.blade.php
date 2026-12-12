@extends('layouts.guest')

@section('title', __('common.two_factor_authentication'))

@section('content')
    <div class="card">

        <div class="card-body p-4">

            <div class="text-center mb-4">
                <h1 class="rd-auth-title">{{ __('auth.two_step_verification') }}</h1>
                <p class="rd-auth-sub">{{ __('auth.enter_6_digit_code_from') }}</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <i class="ri-error-warning-line me-1" aria-hidden="true"></i>{{ $errors->first() }}
                </div>
            @endif

            {{-- Checked by the server, in the language of the page, as on the sign-in card. --}}
            <form method="POST" action="{{ route('login.2fa.attempt') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="code" class="form-label">{{ __('auth.authentication_code') }}</label>
                    <input class="form-control rd-code-input rd-mono @error('code') is-invalid @enderror" type="text" id="code" name="code"
                           required autofocus autocomplete="one-time-code" inputmode="text"
                           placeholder="123456">
                    <div class="form-text">{{ __('auth.recovery_code_xxxxx_xxxxx_works') }}</div>
                </div>

                <div class="mb-0 d-grid">
                    <button class="btn btn-primary" type="submit">
                        <i class="ri-shield-check-line me-1" aria-hidden="true"></i> {{ __('auth.verify') }}
                    </button>
                </div>
            </form>

            <div class="rd-auth-foot">
                <a href="{{ route('login') }}">{{ __('auth.sign_in_as_someone_else') }}</a>
            </div>
        </div>
    </div>
@endsection
