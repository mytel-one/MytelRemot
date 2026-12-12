@extends('layouts.guest')

@section('title', __('auth.choose_new_password'))

@section('content')
    <div class="card">

        <div class="card-body p-4">
            <div class="text-center mb-4">
                <h1 class="rd-auth-title">{{ __('auth.choose_new_password') }}</h1>
                <p class="rd-auth-sub">{{ __('auth.this_link_can_be_used') }}</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert"><i class="ri-error-warning-line me-1" aria-hidden="true"></i>{{ $errors->first() }}</div>
            @endif

            {{-- Checked by the server, in the language of the page, as on the sign-in card. --}}
            <form method="POST" action="{{ route('password.update', ['token' => $token]) }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="password" class="form-label">{{ __('common.new_password') }}</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                           required autofocus autocomplete="new-password">
                    <div class="form-text">{{ __('common.password_min_length', ['min' => \App\Support\PasswordRules::minLength()]) }}</div>
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">{{ __('common.confirm_new_password') }}</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="form-control @error('password_confirmation') is-invalid @enderror" required autocomplete="new-password">
                </div>

                <div class="mb-0 d-grid">
                    <button class="btn btn-primary" type="submit">
                        <i class="ri-key-2-line me-1" aria-hidden="true"></i> {{ __('auth.set_password') }}
                    </button>
                </div>
            </form>

            <div class="rd-auth-foot">
                <a href="{{ route('login') }}"><i class="ri-arrow-left-line me-1" aria-hidden="true"></i>{{ __('auth.back_to_sign_in') }}</a>
            </div>
        </div>
    </div>
@endsection
