@extends('layouts.app')

@section('title', __('mytel.organizations'))
@section('subtitle', __('common.manage'))

@section('content')
    @livewire(App\MyTel\Livewire\Organizations::class)
@endsection
