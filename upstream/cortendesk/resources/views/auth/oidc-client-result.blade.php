@extends('layouts.guest')

@section('title', $ok ? __('auth.signed_in') : __('auth.sign_in_failed'))

@section('content')
    <div class="card">

        <div class="card-body p-4 text-center">
            <span class="rd-auth-icon {{ $ok ? 'rd-tone-green' : 'rd-tone-red' }}">
                <i class="{{ $ok ? 'ri-checkbox-circle-line' : 'ri-error-warning-line' }}"></i>
            </span>

            <h1 class="rd-auth-title">
                {{ $ok ? __('auth.signed_in_to_rustdesk') : __('auth.sign_in_failed_2') }}
            </h1>

            <p class="rd-auth-sub mb-0">{{ $message }}</p>

            @unless ($ok)
                <p class="rd-auth-foot-note mt-3">
                    {{ __('auth.return_to_rustdesk_client_and') }}
                </p>
            @endunless
        </div>
    </div>
@endsection
