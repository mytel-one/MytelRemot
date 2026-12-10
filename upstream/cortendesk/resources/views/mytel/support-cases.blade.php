@extends('mytel.partials.page')

@section('page.title', __('mytel.support_cases'))
@section('page.subtitle', __('common.manage'))

@section('page.content')
    @livewire(App\MyTel\Livewire\SupportCases::class)
@endsection
