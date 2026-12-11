@extends('seat-pi::layout')

@section('pi-content')
<div class="row">
    @foreach ([
        'Characters' => $characters,
        'Planets' => $planets,
        'Corporations' => $corporations,
        'Alliances' => $alliances,
    ] as $label => $value)
    <div class="col-lg-3 col-xs-6">
        <div class="small-box bg-aqua">
            <div class="inner"><h3>{{ number_format($value) }}</h3><p>{{ $label }}</p></div>
            <div class="icon"><i class="fa fa-globe"></i></div>
        </div>
    </div>
    @endforeach
</div>
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Recorded stock movements by PI tier</h3></div>
    <div class="box-body table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Tier</th><th>Net quantity</th></tr></thead>
            <tbody>
            @forelse($byTier as $row)
                <tr><td>{{ $row->tier ?? 'Unclassified' }}</td><td>{{ number_format($row->quantity) }}</td></tr>
            @empty
                <tr><td colspan="2">No stock movements recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted">Only opted-in, authorized characters are included. ESI colony data may be stale.</p>
@stop
