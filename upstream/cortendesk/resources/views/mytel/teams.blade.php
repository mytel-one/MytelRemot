@extends('mytel.partials.page')

@section('page.title', __('mytel.teams'))
@section('page.subtitle', __('mytel.nav_section'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Teams::class)
@endsection
