{{-- The page of an error the visitor can act on: a page that is not there, a page
     that is not allowed, a form that grew old. It wears the look of the signed-out
     pages, whichever theme a signed-in account prefers, because it is drawn when
     the page itself cannot be: a request that found no route has no shell.

     The lines are named one by one and not built from the number, so that the
     check of the translations sees every key.

     @var int $status         the status code
     @var string|null $reason the sentence of a refusal that says why (an invitation
                              that is no longer valid), in place of the line of the status --}}
@php
    $lines = [
        403 => [__('errors.head_403'), __('errors.text_403')],
        404 => [__('errors.head_404'), __('errors.text_404')],
        405 => [__('errors.head_405'), __('errors.text_405')],
        410 => [__('errors.head_410'), __('errors.text_410')],
        419 => [__('errors.head_419'), __('errors.text_419')],
        429 => [__('errors.head_429'), __('errors.text_429')],
        500 => [__('errors.head_500'), __('errors.text_500')],
        503 => [__('errors.head_503'), __('errors.text_503')],
    ];
    [$head, $text] = $lines[$status];
    $text = $reason ?? $text;
    $wayBack = [__('errors.to_overview'), __('errors.go_back'), __('errors.previous')];
@endphp
@extends('layouts.guest')

@section('title', $head)

@section('content')
    <div class="card mytel-error">
        <div class="card-body p-4 text-center">
            {{-- The number is a mark, not a quantity: it keeps its Latin digits in every
                 language and stands as one left-to-right island (docs/LOCALIZATION.md). --}}
            <p class="mytel-error-code" dir="ltr" aria-hidden="true">{{ $status }}</p>
            <h1 class="rd-auth-title">{{ $head }}</h1>
            <p class="rd-auth-sub">{{ $text }}</p>

            <div class="d-grid gap-2 d-sm-flex justify-content-sm-center mytel-error-actions">
                <a href="{{ route('overview') }}" class="btn btn-primary">
                    <i class="ri-home-5-line me-1" aria-hidden="true"></i>{{ $status === 419 ? $wayBack[1] : $wayBack[0] }}
                </a>
                @if (in_array($status, [404, 405, 410, 419, 429], true))
                    <button type="button" class="btn btn-outline-secondary" onclick="history.back()">
                        <i class="ri-arrow-left-line me-1" aria-hidden="true"></i>{{ $wayBack[2] }}
                    </button>
                @endif
            </div>
        </div>
    </div>
@endsection
