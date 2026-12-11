@extends('web::layouts.grids.12')

@section('title', 'PI Management')
@section('page_header', 'Planetary Industry Management')

@section('content')
<div class="row">
    <div class="col-md-12">
        <ul class="nav nav-tabs">
            <li><a href="{{ route('seatpi::dashboard') }}">Overview</a></li>
            <li><a href="{{ route('seatpi::planets') }}">Planets</a></li>
            <li><a href="{{ route('seatpi::systems') }}">Systems</a></li>
        </ul>
        <div class="tab-content" style="padding-top: 15px">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin-bottom:0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('pi-content')
        </div>
    </div>
</div>
@stop
