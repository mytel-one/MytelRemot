@extends('mytel.partials.page')

@section('page.title', __('mytel.departments'))
@section('page.subtitle', __('mytel.nav_section'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Departments::class)
@endsection
