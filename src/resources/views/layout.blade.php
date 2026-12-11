@extends('web::layouts.grids.12')

@section('title', 'PI Management')
@section('page_header', 'Planetary Industry Management')

@section('content')
<div class="row">
    <div class="col-md-12">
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
            <div class="text-muted text-center" style="padding: 18px 0 8px; font-size: 12px;">
                SeAT PI Management created and maintained by <a href="https://github.com/cpt-treeds" target="_blank" rel="noopener noreferrer">Cpt Treeds</a>.
            </div>
        </div>
    </div>
</div>
@stop
