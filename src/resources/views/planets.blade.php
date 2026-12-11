@extends('seat-pi::layout')

@section('pi-content')
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Planet colonies</h3></div>
    <div class="box-body table-responsive">
        <table class="table table-striped">
            <thead><tr>
                <th>Character ID</th><th>Corporation ID</th><th>Alliance ID</th>
                <th>Planet ID</th><th>System ID</th><th>Type</th><th>Pins</th><th>Last sync</th>
            </tr></thead>
            <tbody>
            @forelse($planets as $planet)
                <tr>
                    <td>{{ $planet->character_id }}</td><td>{{ $planet->corporation_id }}</td>
                    <td>{{ $planet->alliance_id ?? '—' }}</td><td>{{ $planet->planet_id }}</td>
                    <td>{{ $planet->solar_system_id ?? '—' }}</td><td>{{ $planet->planet_type ?? '—' }}</td>
                    <td>{{ $planet->num_pins ?? '—' }}</td><td>{{ optional($planet->last_update)->diffForHumans() ?? 'Never' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">No PI colonies synchronized. Authorize characters and run seat:pi:sync.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $planets->links() }}
    </div>
</div>
@stop
