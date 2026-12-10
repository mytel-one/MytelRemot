@extends('layouts.app')

@section('title', __('mytel.teams'))
@section('subtitle', __('common.manage'))

@section('content')
    @livewire(App\MyTel\Livewire\Teams::class)
@endsection
