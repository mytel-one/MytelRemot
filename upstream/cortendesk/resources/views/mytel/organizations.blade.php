@extends('mytel.partials.page')

@section('page.title', __('mytel.organizations'))
@section('page.subtitle', __('common.manage'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Organizations::class)
@endsection
