@extends('layouts.app')

@section('title', __('mytel.customers'))
@section('subtitle', __('common.manage'))

@section('content')
    @livewire(App\MyTel\Livewire\Customers::class)
@endsection
