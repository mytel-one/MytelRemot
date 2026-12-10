@extends('mytel.partials.page')

@section('page.title', __('mytel.teams'))
@section('page.subtitle', __('common.manage'))

@section('page.content')
    @livewire(App\MyTel\Livewire\Teams::class)
@endsection
