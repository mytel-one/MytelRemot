@extends('layouts.guest')

@section('title', __('common.client_downloads'))

@section('content')
    {{-- No brand of its own: the signed-out layout carries the product lock-up,
         as it does above the sign-in form. --}}
    <div class="card">

        <div class="card-body p-4">

            <div class="text-center mb-4">
                <h1 class="rd-auth-title">{{ __('common.client_downloads') }}</h1>
                <p class="rd-auth-sub">
                    {{ __('downloads.installers_for_this_server_pre') }}
                </p>
            </div>

            @if ($downloads->isEmpty())
                <div class="rd-empty">
                    <div class="rd-empty-icon"><i class="ri-download-cloud-line"></i></div>
                    <p class="rd-empty-title">{{ __('downloads.no_client_builds_published_yet') }}</p>
                    <p class="rd-empty-text">{{ __('downloads.administrator_uploads_them_under_system') }}</p>
                </div>
            @else
                @foreach ($downloads->groupBy('platform') as $platform => $group)
                    <p class="rd-dl-group">
                        {{-- The mark of the platform as the tiles under it draw it, at their
                             size: at 20 px the four panes of Windows closed into one flag. --}}
                        <x-platform-icon :platform="$platform" size="fs-24" class="rd-dl-icon" />
                        <span>{{ \App\Support\ClientPlatform::label($platform) }}</span>
                    </p>
                    <x-client-download-links :downloads="$group" class="mb-3" />
                @endforeach

                <p class="rd-auth-note mb-0 text-center">
                    {{ __('downloads.only_download_these_from_link') }}
                </p>
            @endif

            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="rd-auth-quiet">
                    <i class="ri-arrow-right-line me-1" aria-hidden="true"></i>{{ __('downloads.console_sign_in') }}
                </a>
            </div>
        </div>
    </div>
@endsection
