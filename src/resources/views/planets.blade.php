@extends('seat-pi::layout')

@section('pi-content')
<div class="box box-primary">
    <div class="box-header with-border"><h3 class="box-title">Planet colonies and extractor status</h3></div>
    <div class="box-body table-responsive">
        <table class="table table-striped">
            <thead><tr>
                <th>Character</th><th>Corporation</th><th>Planet ID</th><th>System ID</th>
                <th>Planet type</th><th>Pins</th><th>Extractor product IDs</th><th>Extractor expiry</th><th>Last sync</th>
            </tr></thead>
            <tbody>
            @forelse($planets as $planet)
                @php
                    $productIds = [];
                    $expiryTimes = [];
                    $walk = function ($value) use (&$walk, &$productIds, &$expiryTimes) {
                        if (! is_array($value)) return;
                        foreach ($value as $key => $child) {
                            if (in_array($key, ['product_type_id', 'productTypeId'], true) && is_numeric($child)) {
                                $productIds[] = (int) $child;
                            }
                            if (in_array($key, ['expiry_time', 'expiryTime'], true) && is_string($child)) {
                                try { $expiryTimes[] = \Illuminate\Support\Carbon::parse($child); } catch (\Throwable) {}
                            }
                            if (is_array($child)) $walk($child);
                        }
                    };
                    $walk($planet->layout ?? []);
                    $productIds = array_values(array_unique($productIds));
                    $nextExpiry = collect($expiryTimes)->min();
                @endphp
                <tr>
                    <td>{{ optional($planet->character)->character_name ?? $planet->character_id }}</td>
                    <td>{{ $planet->corporation_id }}</td>
                    <td>{{ $planet->planet_id }}</td>
                    <td>{{ $planet->solar_system_id ?? '—' }}</td>
                    <td>{{ $planet->planet_type ?? '—' }}</td>
                    <td>{{ $planet->num_pins ?? '—' }}</td>
                    <td>{{ count($productIds) ? implode(', ', $productIds) : 'Not provided by ESI' }}</td>
                    <td>
                        @if($nextExpiry)
                            {{ $nextExpiry->format('Y-m-d H:i') }}
                            @if($nextExpiry->isPast()) <span class="label label-danger">Expired</span>
                            @elseif($nextExpiry->diffInHours(now()) <= (int) config('seat-pi.alert_extractor_hours', 12))
                                <span class="label label-warning">Restart soon</span>
                            @endif
                        @else
                            Not provided by ESI
                        @endif
                    </td>
                    <td>{{ optional($planet->last_update)->diffForHumans() ?? 'Never' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">No PI colonies synchronized for your SeAT account. Authorize characters and run seat:pi:sync.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $planets->links() }}
    </div>
</div>
<p class="text-muted">Only characters linked to your SeAT account are shown. ESI may not return extractor product or expiry data for every colony; missing values are not estimated.</p>
@stop
