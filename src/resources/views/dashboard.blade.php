@extends('seat-pi::layout')

@section('pi-content')
<style>
.pi-overview .small-box{border-radius:7px;min-height:108px}
.pi-overview .small-box h3{font-size:25px;white-space:normal}
.pi-overview .small-box p{font-size:12px}
.pi-overview .box{border-radius:7px}
.pi-overview .table td,.pi-overview .table th{vertical-align:middle}
.pi-overview .pi-status{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:700}
.pi-overview .pi-status.ok{background:#dff0d8;color:#3c763d}
.pi-overview .pi-status.warn{background:#fcf8e3;color:#8a6d3b}
.pi-overview .pi-status.bad{background:#f2dede;color:#a94442}
.pi-overview .text-muted{font-size:11px}
.pi-price-source{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 15px}
.pi-price-source label{margin:0}
@media(max-width:767px){.pi-overview .small-box h3{font-size:20px}}
</style>

<div class="pi-overview">
    <p class="text-muted">Price source: {{ $priceSources[$selectedPriceSource] }}. The default is configured in PI Settings.</p>
    <div class="row">
        @foreach ([
            ['label' => 'Characters', 'value' => number_format($characters), 'color' => 'bg-aqua', 'icon' => 'fa-user'],
            ['label' => 'Planets', 'value' => number_format($planets), 'color' => 'bg-blue', 'icon' => 'fa-globe'],
            ['label' => 'Active extractors', 'value' => number_format($activeExtractors), 'color' => 'bg-green', 'icon' => 'fa-crosshairs'],
            ['label' => 'Planets needing restart', 'value' => number_format($planetsNeedRestart), 'color' => 'bg-yellow', 'icon' => 'fa-clock-o'],
        ] as $metric)
        <div class="col-lg-3 col-sm-6 col-xs-6">
            <div class="small-box {{ $metric['color'] }}">
                <div class="inner"><h3>{{ $metric['value'] }}</h3><p>{{ $metric['label'] }}</p></div>
                <div class="icon"><i class="fa {{ $metric['icon'] }}"></i></div>
            </div>
        </div>
        @endforeach
    </div>

    @if($canViewFinance)
    <div class="row">
        <div class="col-lg-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-green"><i class="fa fa-coins"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total estimated PI value</span>
                    <span class="info-box-number">{{ number_format($estimatedTotalValue, 0, ',', '.') }} ISK</span>
                    <span class="progress-description">Remaining extractor output + stored PI inventory</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-teal"><i class="fa fa-line-chart"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Remaining extractor value</span>
                    <span class="info-box-number">{{ number_format($estimatedRemainingValue, 0, ',', '.') }} ISK</span>
                    <span class="progress-description">Full remaining cycles at {{ $priceSources[$selectedPriceSource] }} prices</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-aqua"><i class="fa fa-calendar"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Estimated ISK per 24 hours</span>
                    <span class="info-box-number">{{ number_format($estimatedDailyValue, 0, ',', '.') }} ISK</span>
                    <span class="progress-description">Current extractor rate if programs continue</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-purple"><i class="fa fa-cubes"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Stored PI inventory value</span>
                    <span class="info-box-number">{{ number_format($storedInventoryValue, 0, ',', '.') }} ISK</span>
                    <span class="progress-description">ESI-reported contents; {{ $priceSources[$selectedPriceSource] }}</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-yellow"><i class="fa fa-cubes"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Total stored PI units</span>
                    <span class="info-box-number">{{ number_format($storedInventoryQuantity, 0, ',', '.') }}</span>
                    <span class="progress-description">Total quantity reported in colony pin contents</span>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-sm-6">
            <div class="info-box">
                <span class="info-box-icon bg-maroon"><i class="fa fa-archive"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">Estimated stored cargo volume</span>
                    <span class="info-box-number">{{ number_format($storedInventoryVolume, 2, ',', '.') }} m³</span>
                    <span class="progress-description">Combined volume of stored PI items across all planets</span>
                </div>
            </div>
        </div>
    </div>

    @endif

    <div class="box box-success">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-cubes"></i> PI inventory across all planets</h3>
        </div>
        <div class="box-body table-responsive">
            <p class="text-muted">Quantities are grouped by item type across every synchronized planet, including Launchpads and Storage Facilities. Each pin's contents are counted once.</p>
            <table class="table table-striped">
                <thead><tr><th>Item</th><th>Total units</th><th>In Launchpads</th><th>In other structures</th><th>Planets</th>@if($canViewFinance)<th>Estimated value</th>@endif</tr></thead>
                <tbody>
                @forelse($inventoryByType as $item)
                    <tr>
                        <td>
                            <span class="pi-product-type">
                                <img class="pi-product-icon" src="https://images.evetech.net/types/{{ $item['type_id'] }}/icon?size=32" alt="" loading="lazy" onerror="this.style.display='none'">
                                <span>Type {{ $item['type_id'] }}</span>
                            </span>
                        </td>
                        <td><strong>{{ number_format($item['quantity'], 0, ',', '.') }}</strong></td>
                        <td>{{ number_format($item['launchpad_quantity'], 0, ',', '.') }}</td>
                        <td>{{ number_format($item['other_quantity'], 0, ',', '.') }}</td>
                        <td>{{ number_format($item['planet_count']) }}</td>
                        @if($canViewFinance)<td>{{ $item['value'] > 0 ? number_format($item['value'], 0, ',', '.') . ' ISK' : '—' }}</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canViewFinance ? 6 : 5 }}">No inventory was reported by ESI in the synchronized colony layouts.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .pi-product-type{display:inline-flex;align-items:center;gap:8px;min-height:32px}
        .pi-product-icon{width:32px;height:32px;object-fit:contain;border:1px solid rgba(140,160,175,.25);border-radius:4px;background:#111820}
    </style>

    @if($expiredExtractors > 0)
        <div class="alert alert-danger">
            <i class="fa fa-exclamation-triangle"></i>
            <strong>{{ number_format($expiredExtractors) }} extractor(s) expired.</strong>
            Check the extractor list below and restart those programs in-game.
        </div>
    @endif

    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-hourglass-half"></i> Extractors ending soon</h3>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-striped">
                <thead><tr><th>Character</th><th>Planet</th><th>System</th><th>Product type</th><th>Time remaining</th><th>Estimated remaining output</th>@if($canViewFinance)<th>Estimated value</th>@endif</tr></thead>
                <tbody>
                @forelse($extractorRows as $extractor)
                    <tr>
                        <td>{{ $extractor['character_name'] }}</td>
                        <td>{{ $extractor['planet_type'] }}</td>
                        <td>{{ $extractor['solar_system_name'] }}</td>
                        <td>
                            @if(!empty($extractor['product_type_id']))
                                <span class="pi-product-type">
                                    <img
                                        class="pi-product-icon"
                                        src="https://images.evetech.net/types/{{ $extractor['product_type_id'] }}/icon?size=32"
                                        alt="EVE item {{ $extractor['product_type_id'] }}"
                                        title="EVE item type {{ $extractor['product_type_id'] }}"
                                        loading="lazy"
                                        onerror="this.style.display='none'"
                                    >
                                    <span>{{ $extractor['product_type_id'] }}</span>
                                </span>
                            @else
                                <span class="text-muted">Unknown</span>
                            @endif
                        </td>
                        <td>
                            @if($extractor['remaining_seconds'] === null)
                                <span class="pi-status">No expiry data</span>
                            @elseif($extractor['remaining_seconds'] < 0)
                                <span class="pi-status bad">Expired</span>
                            @elseif($extractor['remaining_seconds'] <= (int) config('seat-pi.extractor_alert_hours', 12) * 3600)
                                <span class="pi-status warn">{{ $extractor['remaining_label'] }}</span>
                            @else
                                <span class="pi-status ok">{{ $extractor['remaining_label'] }}</span>
                            @endif
                            @if($extractor['expiry_at'])
                                <div class="text-muted">{{ $extractor['expiry_at']->timezone(config('app.timezone'))->format('d-m-Y H:i') }}</div>
                            @endif
                        </td>
                        <td>{{ $extractor['remaining_quantity'] > 0 ? number_format($extractor['remaining_quantity']) : '—' }}</td>
                        @if($canViewFinance)
                        <td>
                            @if($extractor['price_available'])
                                {{ number_format($extractor['remaining_value'], 0, ',', '.') }} ISK
                            @else
                                <span class="text-muted">Price unavailable</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7">No extractor programs found in the synchronized colony data.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="box-footer text-muted">
            Remaining output is an estimate using complete cycles before the ESI expiry timestamp. Actual output can differ; extractor heads, depletion, downtime and interrupted programs are not simulated.
        </div>
    </div>

    <div class="box box-info">
        <div class="box-header with-border"><h3 class="box-title"><i class="fa fa-globe"></i> Planet overview</h3></div>
        <div class="box-body table-responsive">
            <table class="table table-striped">
                <thead><tr><th>Character</th><th>Planet</th><th>Solar system</th><th>Extractors</th><th>Restart status</th><th>Next expiry</th>@if($canViewFinance)<th>Remaining extractor value</th>@endif<th>Stored units</th><th>Stored volume</th>@if($canViewFinance)<th>Stored inventory value</th>@endif</tr></thead>
                <tbody>
                @forelse($planetSummaries as $planet)
                    <tr>
                        <td>{{ $planet['character_name'] }}</td>
                        <td>{{ $planet['planet_type'] }} <span class="text-muted">#{{ $planet['planet_id'] }}</span></td>
                        <td>{{ $planet['solar_system_name'] }}</td>
                        <td>{{ number_format($planet['extractors']) }}</td>
                        <td>@if($planet['needs_restart'])<span class="pi-status warn">Restart soon / overdue</span>@else<span class="pi-status ok">No restart due</span>@endif</td>
                        <td>
                            @if($planet['next_expiry'])
                                {{ $planet['next_expiry']->timezone(config('app.timezone'))->format('d-m H:i') }}
                                <div class="text-muted">{{ $planet['next_expiry']->diffForHumans(now()) }}</div>
                            @else
                                <span class="text-muted">No expiry reported</span>
                            @endif
                        </td>
                        @if($canViewFinance)<td>{{ number_format($planet['remaining_value'], 0, ',', '.') }} ISK</td>@endif
                        <td>{{ number_format($planet['inventory_quantity'], 0, ',', '.') }}</td>
                        <td>{{ number_format($planet['inventory_volume'], 2, ',', '.') }} m³</td>
                        @if($canViewFinance)<td>{{ number_format($planet['inventory_value'], 0, ',', '.') }} ISK</td>@endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $canViewFinance ? 10 : 8 }}">No colonies found. Authorize PI characters and run <code>php artisan seat:pi:sync</code>.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="box box-default">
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

    @if($canViewFinance)
    <p class="text-muted">
        Corporations: {{ number_format($corporations) }} · Alliances: {{ number_format($alliances) }}.
        Stored cargo volume uses official EVE SDE item volumes; unknown item volumes are excluded. Selected price source: {{ $priceSources[$selectedPriceSource] }}. Janice uses five-day median sell prices; missing Janice quotes are excluded rather than silently substituted. This is an indicative gross value, not guaranteed sale proceeds; taxes, broker fees, hauling and market liquidity are excluded.
        Last rendered: {{ now()->format('d-m-Y H:i:s') }}.
    </p>
    @else
        <p class="text-muted">Financial valuations are hidden. Contact an administrator to request the PI Finance permission.</p>
    @endif
</div>
@stop
