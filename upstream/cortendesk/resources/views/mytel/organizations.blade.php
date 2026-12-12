@extends('mytel.partials.page')

@section('page.title', __('mytel.organizations'))
@section('page.subtitle', __('mytel.nav_section'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Organizations::class)
@endsection
