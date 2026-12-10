@extends('layouts.app')

@section('title', __('mytel.webhooks'))
@section('subtitle', __('common.manage'))

@section('content')
    @livewire(App\MyTel\Livewire\Webhooks::class)
@endsection
