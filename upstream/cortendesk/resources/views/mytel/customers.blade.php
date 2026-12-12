@extends('mytel.partials.page')

@section('page.title', __('mytel.customers'))
@section('page.subtitle', __('mytel.nav_section'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Customers::class)
@endsection
