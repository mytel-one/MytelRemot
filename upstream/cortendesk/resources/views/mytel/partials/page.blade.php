{{-- The one place the MyTel pages bind to the app shell (ADR-002). A page extends this
     and fills `page.title`, `page.subtitle` and `page.content`. The pages and the Livewire
     views under resources/views/livewire/mytel include nothing else of the shell, so if the
     shell changes its sections, only this file follows. --}}
@extends('layouts.app')

@section('title')@yield('page.title')@endsection
@section('subtitle')@yield('page.subtitle')@endsection

@section('content')
    @yield('page.content')
@endsection
