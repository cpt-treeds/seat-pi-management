@extends('seat-pi::layout')

@section('pi-content')
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-sliders"></i> PI settings</h3>
    </div>
    <form method="POST" action="{{ route('seatpi::settings.update') }}">
        @csrf
        <div class="box-body">
            <h4>Market price provider</h4>
            <p class="text-muted">Choose the price source used for valuations across the PI dashboard. Prices are populated by the scheduled <code>seat:pi:prices</code> command.</p>
            <div class="form-group">
                <label for="price_source">Default price source</label>
                <select class="form-control" id="price_source" name="price_source" required style="max-width:420px">
                    @foreach($priceSources as $key => $label)
                        <option value="{{ $key }}" @selected($selectedPriceSource === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @error('price_source')<div class="text-danger">{{ $message }}</div>@enderror
        </div>
        <div class="box-footer">
            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save settings</button>
        </div>
    </form>
</div>
@stop
