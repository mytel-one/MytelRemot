@extends('mytel.partials.page')

@section('page.title', __('mytel.customers'))
@section('page.subtitle', __('common.manage'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Customers::class)
@endsection
