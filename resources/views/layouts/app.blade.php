@extends('layouts.wrapper')

@section('body')
    <body class="d-flex flex-column" @if(request()->is('reports/*') && !request()->is('reports/*/edit')) data-spy="scroll" data-target="#reports-navbar" data-offset="{{ Auth::check() ? '73' : '145' }}" @endif>
                @include('shared.header')

        <div class="d-flex flex-column flex-fill @auth content @endauth">
            @yield('content')

            @include('shared.modals.confirmation')
            @include('shared.footer')
        </div>
    </body>
@endsection