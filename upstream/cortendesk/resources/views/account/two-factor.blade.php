@extends('layouts.app')

@section('title', __('common.two_factor_authentication'))
@section('subtitle', __('account.account'))

@section('content')
    @if (session('twofactor_enforced'))
        <div class="alert alert-warning">
            <i class="ri-shield-keyhole-line me-1"></i>{{ session('twofactor_enforced') }}
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-8">
            {{-- The page title already says what this is, so the card is asked to head
                 with its status instead of repeating the title right under it. --}}
            @livewire(App\Livewire\TwoFactorSettings::class, ['ownPage' => true])
        </div>
    </div>
@endsection
