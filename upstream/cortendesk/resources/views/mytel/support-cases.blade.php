@extends('layouts.app')

@section('title', __('mytel.support_cases'))
@section('subtitle', __('common.manage'))

@section('content')
    @livewire(App\MyTel\Livewire\SupportCases::class)
@endsection
