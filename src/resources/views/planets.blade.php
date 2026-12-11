@extends('seat-pi::layout')

@section('pi-content')
@php
    $planetGroups = $planets->getCollection()->groupBy('character_id');
@endphp

<style>
    .pi-screen { color:#d5dce2; background:#080d11; border:1px solid #26343d; border-radius:9px; padding:16px; box-shadow:0 8px 26px rgba(0,0,0,.24); }
    .pi-screen-head { display:flex; align-items:center; justify-content:space-between; gap:12px; border-bottom:1px solid #26343d; padding-bottom:12px; margin-bottom:14px; }
    .pi-screen-title { color:#f0f4f7; font-size:19px; font-weight:600; letter-spacing:.2px; }
    .pi-muted { color:#89959e; font-size:12px; }
    .pi-character { background:linear-gradient(90deg,#17232b,#10181e); border:1px solid #2b3b44; border-radius:7px; padding:12px 14px; margin:0 0 15px; }
    .pi-character-name { color:#f0f4f7; font-size:16px; font-weight:600; }
    .pi-character-meta { color:#91a0a9; font-size:11px; margin-top:3px; }
    .pi-planet { background:#0c1217; border:1px solid #26343d; border-radius:7px; margin:12px 0; overflow:hidden; }
    .pi-planet-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; padding:10px 13px; background:#151e24; border-bottom:1px solid #293941; }
    .pi-planet-name { color:#e7edf1; font-weight:600; }
    .pi-planet-sub { color:#84939c; font-size:11px; }
    .pi-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(125px,1fr)); gap:9px; padding:12px; }
    .pi-stat { background:#111a20; border-radius:5px; padding:9px 10px; min-height:64px; }
    .pi-stat-label { color:#87969f; text-transform:uppercase; font-size:9px; letter-spacing:.7px; }
    .pi-stat-value { color:#e1e9ee; font-size:17px; margin-top:4px; font-weight:600; }
    .pi-pin { display:flex; align-items:center; justify-content:space-between; gap:12px; border-top:1px solid #1e2b32; padding:10px 13px; }
    .pi-pin-name { color:#d7e0e5; font-weight:600; }
    .pi-pin-detail { color:#8999a2; font-size:11px; margin-top:3px; }
    .pi-expiry { color:#72d7c8; font-weight:600; }
    .pi-expiry.soon { color:#ffc66d; }
    .pi-expiry.expired { color:#ff7777; }
    .pi-empty { color:#95a2aa; padding:25px; text-align:center; }
    .pi-legend { color:#87949c; font-size:11px; padding-top:10px; }
    @media(max-width:600px){ .pi-screen{padding:9px}.pi-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.pi-screen-title{font-size:16px} }
</style>

<div class="pi-screen">
    <div class="pi-screen-head">
        <div>
            <div class="pi-screen-title"><i class="fa fa-globe"></i> Planetary Industry</div>
            <div class="pi-muted">Colony overview · alleen karakters van jouw SeAT-account</div>
        </div>
        <div class="pi-muted text-right">{{ $planets->total() }} planeten</div>
    </div>

    @forelse($planetGroups as $characterId => $characterPlanets)
        @php
            $character = $characterPlanets->first()->character;
            $characterName = optional($character)->character_name ?? ('Character ' . $characterId);
            $corpName = optional($character)->corporation_name;
        @endphp
        <section class="pi-character">
            <div class="pi-character-name"><i class="fa fa-user-circle-o"></i> {{ $characterName }}</div>
            <div class="pi-character-meta">
                {{ $corpName ?: ('Corporation ' . $characterPlanets->first()->corporation_id) }}
                · {{ $characterPlanets->count() }} kolon{{ $characterPlanets->count() === 1 ? 'y' : 'ies' }}
                · Character ID {{ $characterId }}
            </div>

            @foreach($characterPlanets as $planet)
                @php
                    $layout = is_array($planet->layout) ? $planet->layout : [];
                    $pins = data_get($layout, 'pins', []);
                    if (! is_array($pins)) $pins = [];
                    $productIds = [];
                    array_walk_recursive($layout, function ($value, $key) use (&$productIds) {
                        if (in_array($key, ['product_type_id', 'productTypeId'], true) && is_numeric($value)) {
                            $productIds[] = (int) $value;
                        }
                    });
                    $productIds = array_values(array_unique($productIds));
                    $expiry = $planet->expires_at;
                    $expiryClass = !$expiry ? '' : ($expiry->isPast() ? 'expired' : ($expiry->diffInHours(now()) <= (int) config('seat-pi.extractor_alert_hours', 12) ? 'soon' : ''));
                @endphp
                <article class="pi-planet">
                    <div class="pi-planet-head">
                        <div>
                            <div class="pi-planet-name"><i class="fa fa-globe"></i> Planet {{ $planet->planet_id }}</div>
                            <div class="pi-planet-sub">
                                {{ $planet->planet_type ?: 'Planet type unavailable' }}
                                · System {{ $planet->solar_system_id ?: '—' }}
                                · Upgrade {{ $planet->upgrade_level ?? '—' }}
                            </div>
                        </div>
                        <div class="pi-planet-sub">Last sync: {{ optional($planet->last_update)->diffForHumans() ?? 'Never' }}</div>
                    </div>

                    <div class="pi-stats">
                        <div class="pi-stat">
                            <div class="pi-stat-label">Command center level</div>
                            <div class="pi-stat-value">{{ $planet->upgrade_level ?? '—' }}</div>
                        </div>
                        <div class="pi-stat">
                            <div class="pi-stat-label">Installations / pins</div>
                            <div class="pi-stat-value">{{ ($planet->num_pins ?? count($pins)) ?: '—' }}</div>
                        </div>
                        <div class="pi-stat">
                            <div class="pi-stat-label">Extractor products</div>
                            <div class="pi-stat-value">{{ count($productIds) }}</div>
                        </div>
                        <div class="pi-stat">
                            <div class="pi-stat-label">Next extractor expiry</div>
                            @if($expiry)
                                <div class="pi-stat-value pi-expiry {{ $expiryClass }}">{{ $expiry->diffForHumans() }}</div>
                                <div class="pi-muted">{{ $expiry->format('d-m-Y H:i') }} UTC</div>
                            @else
                                <div class="pi-stat-value">—</div>
                                <div class="pi-muted">Niet aangeleverd door ESI</div>
                            @endif
                        </div>
                    </div>

                    @if(count($pins))
                        @foreach($pins as $pin)
                            @php
                                $pinType = data_get($pin, 'type_id', data_get($pin, 'pin_type_id'));
                                $pinName = data_get($pin, 'type_name') ?: ($pinType ? 'Installation type ' . $pinType : 'Planetary installation');
                                $expiryPin = data_get($pin, 'expiry_time', data_get($pin, 'expiryTime'));
                            @endphp
                            <div class="pi-pin">
                                <div>
                                    <div class="pi-pin-name"><i class="fa fa-industry"></i> {{ $pinName }}</div>
                                    <div class="pi-pin-detail">
                                        @if(data_get($pin, 'schematic_id')) Schematic {{ data_get($pin, 'schematic_id') }} · @endif
                                        @if(data_get($pin, 'latitude') !== null) Pin location available @else Pin details from ESI @endif
                                    </div>
                                </div>
                                <div class="pi-pin-detail text-right">
                                    @if($expiryPin)
                                        Cycle / expiry: {{ $expiryPin }}
                                    @elseif(data_get($pin, 'contents'))
                                        Stored contents reported by ESI
                                    @else
                                        Details not provided
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="pi-pin"><div class="pi-pin-detail">Pin details are not present in the saved ESI layout.</div></div>
                    @endif

                    @if(count($productIds))
                        <div class="pi-pin">
                            <div>
                                <div class="pi-pin-name">Product type IDs</div>
                                <div class="pi-pin-detail">Product names and quantities are not included in this ESI response.</div>
                            </div>
                            <div class="pi-pin-detail text-right">{{ implode(', ', $productIds) }}</div>
                        </div>
                    @endif
                </article>
            @endforeach
        </section>
    @empty
        <div class="pi-empty">
            <i class="fa fa-globe fa-2x"></i>
            <h4>No colonies found</h4>
            <p>Autoriseer je PI-karakters in SeAT en voer daarna <code>seat:pi:sync</code> uit.</p>
        </div>
    @endforelse

    <div class="pi-legend">
        Extractor-aftellingen worden alleen getoond wanneer ESI een echte eindtijd terugstuurt.
        Voorraad, output per uur en volledige productiecurves zijn niet beschikbaar via deze ESI-data.
    </div>
    <div class="text-center" style="padding-top:14px">{{ $planets->links() }}</div>
</div>
@stop
