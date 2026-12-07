@extends('layouts.app')

@section('site_title', formatTitle([__('Reports'), config('settings.title')]))

@section('content')
<div class="bg-base-1 flex-fill">
    <div class="container pt-3 mt-3 pb-6">
        @include('reports.add')
    </div>
</div>
@endsection
@include('shared.sidebars.user')