@extends('layouts.app')

@section('title', __('common.roles'))
@section('subtitle', __('mytel.nav_section'))

@section('content')
    @livewire(App\Livewire\RoleList::class)
@endsection
