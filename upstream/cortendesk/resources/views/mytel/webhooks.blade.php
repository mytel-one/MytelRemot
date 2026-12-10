@extends('mytel.partials.page')

@section('page.title', __('mytel.webhooks'))
@section('page.subtitle', __('common.manage'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Webhooks::class)
@endsection
