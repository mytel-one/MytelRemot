@extends('layouts.app')

@section('title', __('common.strategies'))
@section('subtitle', __('mytel.nav_section'))

@section('content')
    @livewire(App\Livewire\StrategyList::class)
@endsection
