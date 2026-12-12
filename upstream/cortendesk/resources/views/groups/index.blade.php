@extends('layouts.app')

@section('title', __('common.groups'))
@section('subtitle', __('mytel.nav_section'))

@section('content')
    @livewire(App\Livewire\GroupList::class)
@endsection
