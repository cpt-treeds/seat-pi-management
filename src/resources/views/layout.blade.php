@extends('web::layouts.grids.12')

@section('title', 'PI Management')
@section('page_header', 'Planetary Industry Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <ul class="nav nav-tabs">
            @can('seat-pi.overview')
                <li><a href="{{ route('seatpi::dashboard') }}">Overview</a></li>
            @endcan
            @can('seat-pi.extractors')
                <li><a href="{{ route('seatpi::dashboard') }}">Extractors</a></li>
            @endcan
            @can('seat-pi.planets')
                <li><a href="{{ route('seatpi::planets') }}">Planets</a></li>
            @endcan
        </ul>
        <div class="tab-content" style="padding-top: 15px">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @yield('pi-content')
        </div>
    </div>
</div>
@stop
