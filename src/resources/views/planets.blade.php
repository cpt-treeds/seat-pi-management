@extends('seat-pi::layout')

@section('pi-content')
@php
    $planetGroups = $planets->getCollection()->groupBy('character_id');
    $pinNames = [
        2469 => 'Basic Industry Facility (Lava)', 2470 => 'Advanced Industry Facility (Lava)',
        2471 => 'Basic Industry Facility (Plasma)', 2472 => 'Advanced Industry Facility (Plasma)',
        2473 => 'Basic Industry Facility (Barren)', 2474 => 'Advanced Industry Facility (Barren)',
        2475 => 'High-Tech Production Plant (Barren)', 2480 => 'Advanced Industry Facility (Temperate)',
        2481 => 'Basic Industry Facility (Temperate)', 2482 => 'High-Tech Production Plant (Temperate)',
        2483 => 'Basic Industry Facility (Storm)', 2484 => 'Advanced Industry Facility (Storm)',
        2485 => 'Advanced Industry Facility (Oceanic)', 2490 => 'Basic Industry Facility (Oceanic)',
        2491 => 'Advanced Industry Facility (Ice)', 2492 => 'Basic Industry Facility (Gas)',
        2493 => 'Basic Industry Facility (Ice)', 2494 => 'Advanced Industry Facility (Gas)',
        2524 => 'Command Center (Barren)', 2525 => 'Command Center (Oceanic)',
        2533 => 'Command Center (Ice)', 2534 => 'Command Center (Gas)',
        2535 => 'Storage Facility (Oceanic)', 2536 => 'Storage Facility (Gas)',
        2541 => 'Storage Facility (Barren)', 2542 => 'Launchpad (Oceanic)',
        2543 => 'Launchpad (Gas)', 2544 => 'Launchpad (Barren)',
        2549 => 'Command Center (Lava)', 2550 => 'Command Center (Storm)',
        2551 => 'Command Center (Plasma)', 2552 => 'Launchpad (Ice)',
        2555 => 'Launchpad (Lava)', 2556 => 'Launchpad (Plasma)',
        2557 => 'Launchpad (Storm)', 2558 => 'Storage Facility (Lava)',
        2560 => 'Storage Facility (Plasma)', 2561 => 'Storage Facility (Storm)',
        2562 => 'Storage Facility (Temperate)',
        2574 => 'Improved Command Center (Storm)', 2576 => 'Advanced Command Center (Storm)',
        2577 => 'Elite Command Center (Storm)', 2578 => 'Limited Command Center (Temperate)',
        2581 => 'Standard Command Center (Temperate)', 2582 => 'Improved Command Center (Temperate)',
        2585 => 'Advanced Command Center (Temperate)', 2586 => 'Elite Command Center (Temperate)',
    ];
    $alertHours = (int) config('seat-pi.extractor_alert_hours', 12);
@endphp

<style>
.pi-wrap{color:#dce5eb;background:#0b1116;border:1px solid #263640;border-radius:10px;padding:16px}
.pi-top{display:flex;justify-content:space-between;align-items:center;gap:12px;padding-bottom:13px;border-bottom:1px solid #2a3942;margin-bottom:15px}
.pi-filter{display:flex;align-items:center;gap:10px;flex-wrap:wrap;background:#121d24;border:1px solid #2b3c46;padding:10px 12px;border-radius:7px;margin-bottom:15px}
.pi-filter label{font-size:11px;color:#a8b8c1;margin:0}.pi-filter select{background:#0b1319;color:#e4edf2;border:1px solid #3b505c;border-radius:5px;padding:7px 10px;min-width:220px}.pi-filter button,.pi-filter a{padding:7px 12px;border-radius:5px;font-size:11px;text-decoration:none}
.pi-filter button{background:#176b73;border:1px solid #24848a;color:white}.pi-filter a{background:#263640;color:#c4d1d8}
.pi-title{font-size:20px;font-weight:700;color:#f4f7f9}.pi-sub{font-size:12px;color:#91a1ab;margin-top:3px}
.pi-char{margin:0 0 18px}.pi-char-head{padding:10px 13px;background:#17232b;border:1px solid #30414b;border-radius:7px 7px 0 0}
.pi-char-name{font-weight:700;color:#fff;font-size:16px;display:flex;align-items:center;gap:10px}.pi-eve-icon{width:42px;height:42px;object-fit:contain;vertical-align:middle;border-radius:5px;background:#0a1116;border:1px solid #344650;padding:2px}.pi-eve-icon.sm{width:34px;height:34px}.pi-eve-icon.portrait{width:48px;height:48px;border-radius:50%}.pi-planet-orb{width:46px;height:46px;display:inline-block;flex:none;border-radius:50%;border:1px solid #52616a;box-shadow:0 0 12px rgba(80,160,190,.18);background:radial-gradient(circle at 32% 28%,#c9b8a0 0%,#826f5a 22%,#493e37 52%,#151b20 76%)}.pi-planet-image{width:46px;height:46px;display:inline-block;flex:none;object-fit:cover;border-radius:50%;border:1px solid #52616a;box-shadow:0 0 12px rgba(80,160,190,.18);background:#10181e}.pi-char-meta{font-size:11px;color:#9eafb9;margin-top:3px}
.pi-planet{border:1px solid #293943;border-top:0;background:#10181e;padding:0;margin-bottom:12px}
.pi-planet-summary{list-style:none;cursor:pointer;padding:13px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center}
.pi-planet-summary::-webkit-details-marker,.pi-char-summary::-webkit-details-marker{display:none}
.pi-planet-summary:after{content:'＋ Details';font-size:11px;color:#8fbac4;margin-left:auto}
.pi-planet-toggle[open]>.pi-planet-summary:after{content:'－ Hide details'}
.pi-planet-body{padding:0 13px 13px}
.pi-char-toggle{margin:0 0 18px}
.pi-char-summary{list-style:none;cursor:pointer;padding:10px 13px;background:#17232b;border:1px solid #30414b;border-radius:7px;display:flex;justify-content:space-between;align-items:center;gap:10px}
.pi-char-summary:after{content:'＋ Show planets';font-size:11px;color:#8fbac4;white-space:nowrap}
.pi-char-toggle[open]>.pi-char-summary:after{content:'－ Hide planets'}
.pi-char-toggle>.pi-char-body{padding-top:0}
.pi-planet-head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:11px}
.pi-planet-name{font-size:15px;font-weight:700;color:#f0f5f8}.pi-planet-meta{font-size:11px;color:#8fa1ac}
.pi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px;margin-bottom:12px}
.pi-metric{background:#172229;border:1px solid #263740;border-radius:6px;padding:9px 11px;min-height:62px}
.pi-metric-label{font-size:9px;letter-spacing:.7px;text-transform:uppercase;color:#92a4ae}
.pi-metric-value{font-size:17px;font-weight:700;color:#f2f6f8;margin-top:4px}
.pi-building-title{font-size:12px;text-transform:uppercase;letter-spacing:.6px;color:#9db0bb;padding:8px 0 5px;border-bottom:1px solid #2a3942}
.pi-building{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:9px 3px;border-bottom:1px solid #202d35}
.pi-building:last-child{border-bottom:0}.pi-building-name{font-weight:600;color:#dfe8ed;font-size:12px}
.pi-building-info{font-size:11px;color:#93a4ae;margin-top:3px}.pi-building-right{text-align:right;font-size:11px;color:#b5c3ca;white-space:nowrap}
.pi-pill{display:inline-block;padding:3px 7px;border-radius:12px;font-size:10px;font-weight:700;background:#24343c;color:#b9c9d1}
.pi-pill.ok{background:#12352f;color:#78dfc2}.pi-pill.warn{background:#49351b;color:#ffd18a}.pi-pill.bad{background:#482327;color:#ff9b9b}
.pi-empty{padding:30px;text-align:center;color:#9aabb4}.pi-foot{font-size:11px;color:#8798a2;padding-top:10px}
@media(max-width:600px){.pi-wrap{padding:9px}.pi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.pi-building{align-items:flex-start;flex-direction:column}.pi-building-right{text-align:left;white-space:normal}}
</style>

<div class="pi-wrap">
    <div class="pi-top">
        <div>
            <div class="pi-title"><i class="fa fa-globe"></i> Planetary Industry</div>
            <div class="pi-sub">Your colonies · grouped by character and planet</div>
        </div>
        <span class="pi-pill">{{ $planets->total() }} planets</span>
    </div>

    <form class="pi-filter" method="GET" action="{{ route('seatpi::planets') }}">
        <label for="pi-character-filter"><i class="fa fa-user"></i> View Character</label>
        <select id="pi-character-filter" name="character_id" onchange="this.form.submit()">
            <option value="">All linked characters</option>
            @foreach($characters as $characterOption)
                <option value="{{ $characterOption->character_id }}" {{ (int) $selectedCharacterId === (int) $characterOption->character_id ? 'selected' : '' }}>
                    {{ $characterOption->character_name }}
                </option>
            @endforeach
        </select>
        <button type="submit"><i class="fa fa-filter"></i> Apply</button>
        @if($selectedCharacterId)
            <a href="{{ route('seatpi::planets') }}"><i class="fa fa-times"></i> Clear Filter</a>
        @endif
    </form>

    @forelse($planetGroups as $characterId => $characterPlanets)
        @php
            $character = $characterPlanets->first()->character;
            $characterName = optional($character)->character_name ?: ('Character ' . $characterId);
        @endphp
        <details class="pi-char-toggle" open>
            <summary class="pi-char-summary">
                <div>
                    <div class="pi-char-name"><img class="pi-eve-icon portrait" loading="lazy" src="https://images.evetech.net/characters/{{ $characterId }}/portrait?size=64" alt="" onerror="this.hidden=true"><span>{{ $characterName }}</span></div>
                    <div class="pi-char-meta">{{ optional($character)->corporation_name ?: ('Corporation ' . $characterPlanets->first()->corporation_id) }} · {{ $characterPlanets->count() }} planets</div>
                </div>
            </summary>
            <div class="pi-char-body">
            @foreach($characterPlanets as $planet)
                @php
                    $layout = is_array($planet->layout) ? $planet->layout : [];
                    $pins = data_get($layout, 'pins', []);
                    if (!is_array($pins)) $pins = [];
                    $extractors = [];
                    $processors = [];
                    $storage = [];
                    $launchpads = [];
                    $otherPins = [];
                    $expiries = [];

                    foreach ($pins as $pin) {
                        $typeId = (int) data_get($pin, 'type_id', 0);
                        $name = $typeNames[$typeId] ?? $pinNames[$typeId] ?? 'Unknown installation';
                        $pin['_display_name'] = $name;
                        $pin['_type_id'] = $typeId;
                        $extractor = data_get($pin, 'extractor_details');
                        $factory = data_get($pin, 'factory_details');
                        $contents = data_get($pin, 'contents', []);
                        $pin['_extractor'] = (array) ($extractor ?? []);
                        $pin['_factory'] = (array) ($factory ?? []);
                        $pin['_contents'] = (array) ($contents ?? []);
                        // ESI payloads may expose schematic_id directly on the pin
                        // instead of nesting it under factory_details.
                        $pin['_schematic_id'] = (int) data_get($pin, 'factory_details.schematic_id', data_get($pin, 'schematic_id', 0));

                        if (!empty($pin['_extractor'])) {
                            $extractors[] = $pin;
                            $end = data_get($pin, 'expiry_time');
                            if ($end) {
                                try {
                                    $endAt = \Illuminate\Support\Carbon::parse($end);
                                    if ($endAt->year > 2000) $expiries[] = $endAt;
                                } catch (\Throwable $e) {}
                            }
                        } elseif (!empty($pin['_factory']) || $pin['_schematic_id'] > 0) {
                            $processors[] = $pin;
                        } elseif (stripos($name, 'Launchpad') !== false) {
                            $launchpads[] = $pin;
                        } elseif (stripos($name, 'Storage') !== false) {
                            $storage[] = $pin;
                        } else {
                            $otherPins[] = $pin;
                        }
                    }

                    // Aggregate actual contents reported by ESI across all pins on this planet.
                    // These are stored items only; extractor output and in-progress jobs are not inventory.
                    $stockByType = [];
                    foreach ($pins as $stockPin) {
                        foreach ((array) data_get($stockPin, 'contents', []) as $stockItem) {
                            $stockTypeId = (int) data_get($stockItem, 'type_id', 0);
                            $stockQuantity = (int) data_get($stockItem, 'amount', data_get($stockItem, 'quantity', 0));
                            if ($stockTypeId > 0 && $stockQuantity > 0) {
                                $stockByType[$stockTypeId] = ($stockByType[$stockTypeId] ?? 0) + $stockQuantity;
                            }
                        }
                    }
                    $planetEstimatedValue = 0.0;
                    $valuedItems = [];
                    foreach ($stockByType as $stockTypeId => $stockQuantity) {
                        $priceRow = $marketPrices->get($stockTypeId);
                        $unitPrice = $priceRow ? ($priceRow->average_price ?: $priceRow->adjusted_price) : null;
                        if ($unitPrice !== null && (float) $unitPrice > 0) {
                            $lineValue = $stockQuantity * (float) $unitPrice;
                            $planetEstimatedValue += $lineValue;
                            $valuedItems[] = ['type_id' => $stockTypeId, 'quantity' => $stockQuantity, 'unit_price' => (float) $unitPrice, 'total' => $lineValue];
                        } else {
                            $valuedItems[] = ['type_id' => $stockTypeId, 'quantity' => $stockQuantity, 'unit_price' => null, 'total' => null];
                        }
                    }
                    usort($expiries, function ($a, $b) { return $a->timestamp <=> $b->timestamp; });
                    $nextExpiry = count($expiries) ? $expiries[0] : null;
                    $expiryStatus = !$nextExpiry ? 'No ESI expiry data' : ($nextExpiry->isPast() ? 'Expired' : ($nextExpiry->diffInHours(now()) <= $alertHours ? 'Expiring Soon' : 'Active'));
                    $expiryClass = !$nextExpiry ? '' : ($nextExpiry->isPast() ? 'bad' : ($nextExpiry->diffInHours(now()) <= $alertHours ? 'warn' : 'ok'));
                    $totalPins = count($pins);
                    $planetType = $planet->planet_type ?: 'Planet';
                @endphp

                <details class="pi-planet pi-planet-toggle">
                    <summary class="pi-planet-summary">
                    <div class="pi-planet-head">
                        <div>
                            <div style="display:flex;align-items:center;gap:10px">
                                @php
                                    $planetRenderTypeIds = [
                                        'temperate' => 11,
                                        'ice' => 12,
                                        'gas' => 13,
                                        'oceanic' => 2014,
                                        'lava' => 2015,
                                        'barren' => 2016,
                                        'storm' => 2017,
                                        'plasma' => 2063,
                                        'shattered' => 30889,
                                    ];
                                    $planetTypeKey = strtolower(trim(str_replace(['planet (', ')'], '', $planetType)));
                                    $planetTypeKey = str_replace(['planet ', ' '], ['', ''], $planetTypeKey);
                                    $planetTypeKey = str_replace(['ocean'], ['oceanic'], $planetTypeKey);
                                    $planetRenderTypeId = $planetRenderTypeIds[$planetTypeKey] ?? null;
                                @endphp
                                @if($planetRenderTypeId)
                                    <img class="pi-planet-image" loading="lazy" src="https://images.evetech.net/types/{{ $planetRenderTypeId }}/render?size=64" alt="{{ $planetType }} planet" onerror="if(!this.dataset.iconFallback){this.dataset.iconFallback='1';this.src='https://images.evetech.net/types/{{ $planetRenderTypeId }}/icon?size=64';}else{this.style.display='none';this.nextElementSibling.style.display='inline-block';}">
                                    <span class="pi-planet-orb" aria-hidden="true" style="display:none"></span>
                                @else
                                    <span class="pi-planet-orb" aria-hidden="true"></span>
                                @endif
                                <div class="pi-planet-name">{{ $planetType }} <span class="pi-planet-meta">#{{ $planet->planet_id }}</span></div>
                            </div>
                            <div class="pi-planet-meta"><i class="fa fa-map-marker"></i> {{ $planet->solar_system_name ?: 'Unknown System' }}{{ $planet->solar_system_id ? ' (' . $planet->solar_system_id . ')' : '' }} · Command Center level {{ $planet->upgrade_level ?? '—' }}</div>
                        </div>
                        <div class="pi-planet-meta">
                            ESI checked: {{ optional($planet->last_update)->diffForHumans() ?? 'Not synchronized yet' }}
                            · Quantity change last seen: {{ optional($planet->contents_updated_at)->diffForHumans() ?? 'Awaiting first inventory check' }}
                        </div>
                    </div>
                    </summary>
                    <div class="pi-planet-body">
                    <div class="pi-grid">
                        <div class="pi-metric"><div class="pi-metric-label">Structures / Pins</div><div class="pi-metric-value">{{ $totalPins }}</div></div>
                        <div class="pi-metric"><div class="pi-metric-label">Estimated Inventory Value</div><div class="pi-metric-value" style="font-size:15px">{{ number_format($planetEstimatedValue, 0, ',', '.') }} ISK</div></div>
                        <div class="pi-metric"><div class="pi-metric-label">Extractors</div><div class="pi-metric-value">{{ count($extractors) }}</div></div>
                        <div class="pi-metric"><div class="pi-metric-label">Processors</div><div class="pi-metric-value">{{ count($processors) }}</div></div>
                        <div class="pi-metric"><div class="pi-metric-label">Storage Facilities</div><div class="pi-metric-value">{{ count($storage) }}</div></div>
                        <div class="pi-metric"><div class="pi-metric-label">Launchpads</div><div class="pi-metric-value">{{ count($launchpads) }}</div></div>
                        <div class="pi-metric"><div class="pi-metric-label">Next Extractor</div><div class="pi-metric-value" style="font-size:13px"><span class="pi-pill {{ $expiryClass }}">{{ $expiryStatus }}</span></div>@if($nextExpiry)<div class="pi-sub">{{ $nextExpiry->format('d-m H:i') }} UTC</div>@endif</div>
                    </div>

                    @if(count($stockByType))
                        <div class="pi-building-title"><i class="fa fa-coins"></i> Inventory and Estimated Value</div>
                        @foreach($valuedItems as $item)
                            <div class="pi-building">
                                <div style="display:flex;align-items:center;gap:9px">
                                    <img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ $item['type_id'] }}/icon?size=64" alt="" onerror="this.hidden=true">
                                    <div><div class="pi-building-name">{{ $typeNames[$item['type_id']] ?? 'Unknown item' }}</div><div class="pi-building-info">{{ number_format($item['quantity']) }} units · @if($item['unit_price'] !== null) {{ number_format($item['unit_price'], 2, ',', '.') }} ISK per stuk @else price unavailable @endif</div></div>
                                </div>
                                <div class="pi-building-right">@if($item['total'] !== null)<strong>{{ number_format($item['total'], 0, ',', '.') }} ISK</strong>@else —@endif</div>
                            </div>
                        @endforeach
                        <div class="pi-foot">Value is based on the ESI average price (or adjusted price when no average is available). This is an estimate, not guaranteed sale proceeds.</div>
                    @endif

                    @if(count($extractors))
                        <div class="pi-building-title"><i class="fa fa-crosshairs"></i> Extractors · expiry and output monitoring</div>
                        @foreach($extractors as $pin)
                            @php
                                $detail = $pin['_extractor'];
                                $end = data_get($pin, 'expiry_time');
                                $remaining = null;
                                $status = 'No expiry time';
                                $statusClass = '';
                                if ($end) {
                                    try {
                                        $endAt = \Illuminate\Support\Carbon::parse($end);
                                        if ($endAt->year > 2000) {
                                            $remaining = $endAt->diffForHumans();
                                            $status = $endAt->isPast() ? 'Expired' : ($endAt->diffInHours(now()) <= $alertHours ? 'Expiring Soon' : 'Active');
                                            $statusClass = $endAt->isPast() ? 'bad' : ($endAt->diffInHours(now()) <= $alertHours ? 'warn' : 'ok');
                                        }
                                    } catch (\Throwable $e) {}
                                }
                            @endphp
                            <div class="pi-building">
                                <div>
                                    <div class="pi-building-name" style="display:flex;align-items:center;gap:9px"><img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ $pin['_type_id'] }}/icon?size=64" alt="" onerror="this.hidden=true"><span>{{ $pin['_display_name'] }}</span></div>
                                    <div class="pi-building-info">
                                        @if(data_get($detail, 'product_type_id'))<img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ data_get($detail, 'product_type_id') }}/icon?size=64" alt="" onerror="this.hidden=true"> Product: {{ $typeNames[(int) data_get($detail, 'product_type_id')] ?? 'Unknown product' }}@else Product unknown @endif
                                        · {{ data_get($detail, 'qty_per_cycle') ? number_format((int) data_get($detail, 'qty_per_cycle')) . ' per cycle' : 'Output unavailable' }}
                                        · {{ data_get($detail, 'cycle_time') ? number_format((int) data_get($detail, 'cycle_time') / 60, 0) . ' min/cycle' : 'Unknown cycle time' }}
                                        · {{ count(data_get($detail, 'heads', [])) }} heads
                                    </div>
                                </div>
                                <div class="pi-building-right">
                                    <span class="pi-pill {{ $statusClass }}">{{ $status }}</span>
                                    @if($remaining)<div>{{ $remaining }}</div>@endif
                                </div>
                            </div>
                        @endforeach
                    @endif

                    @if(count($processors))
                        @php
                            // Aggregate both production output and recipe input rates across all factories.
                            $totalProductionPerHour = [];
                            $totalInputsPerHour = [];
                            foreach ($processors as $factoryPin) {
                                $factorySchematicId = (int) ($factoryPin['_schematic_id'] ?? data_get($factoryPin['_factory'], 'schematic_id', data_get($factoryPin, 'schematic_id', 0)));
                                $factorySchematic = $schematics[$factorySchematicId] ?? null;
                                $factoryCycleTime = (int) data_get($factorySchematic, 'cycle_time', 0);
                                if ($factoryCycleTime <= 0) continue;
                                foreach ((array) data_get($factorySchematic, 'types', []) as $recipeType) {
                                    $recipeTypeId = (int) data_get($recipeType, 'type_id', 0);
                                    $recipeQuantity = (int) data_get($recipeType, 'quantity', 0);
                                    if (!(bool) data_get($recipeType, 'is_input', false) && $recipeTypeId > 0 && $recipeQuantity > 0) {
                                        $totalProductionPerHour[$recipeTypeId] = ($totalProductionPerHour[$recipeTypeId] ?? 0) + ($recipeQuantity * 3600 / $factoryCycleTime);
                                    }
                                    if ((bool) data_get($recipeType, 'is_input', false)) {
                                        $requiredTypeId = (int) data_get($recipeType, 'type_id', 0);
                                        $requiredQuantity = (int) data_get($recipeType, 'quantity', 0);
                                        if ($requiredTypeId > 0 && $requiredQuantity > 0) {
                                            $totalInputsPerHour[$requiredTypeId] = ($totalInputsPerHour[$requiredTypeId] ?? 0) + ($requiredQuantity * 3600 / $factoryCycleTime);
                                        }
                                    }
                                }
                            }
                        @endphp
                        <div class="pi-building-title"><i class="fa fa-cogs"></i> Production Facilities · products and recipe requirements</div>
                        @foreach($processors as $pin)
                            @php
                                $contents = $pin['_contents'];
                                $contentSummary = [];
                                foreach ($contents as $item) {
                                    $contentSummary[] = ($typeNames[(int) data_get($item, 'type_id', 0)] ?? 'Unknown item') . ': ' . number_format((int) data_get($item, 'amount', 0)) . ' units in storage';
                                }
                                $schematicId = (int) ($pin['_schematic_id'] ?? data_get($pin['_factory'], 'schematic_id', data_get($pin, 'schematic_id', 0)));
                                $schematic = $schematics[$schematicId] ?? null;
                                $recipeTypes = (array) data_get($schematic, 'types', []);
                                $productType = collect($recipeTypes)->first(function ($recipeType) {
                                    return !(bool) data_get($recipeType, 'is_input', false);
                                });
                                $productTypeId = (int) data_get($productType, 'type_id', 0);
                                $productName = $typeNames[$productTypeId] ?? 'Unknown product';
                                $productQuantity = (int) data_get($productType, 'quantity', 0);
                                $cycleTime = (int) data_get($schematic, 'cycle_time', 0);
                                $productPerHour = $cycleTime > 0 ? ($productQuantity * 3600 / $cycleTime) : null;
                                $inputMaterials = array_values(array_filter($recipeTypes, function ($recipeType) {
                                    return (bool) data_get($recipeType, 'is_input', false);
                                }));
                            @endphp
                            <div class="pi-building">
                                <div style="min-width:55%">
                                    <div class="pi-building-name" style="display:flex;align-items:center;gap:9px"><img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ $pin['_type_id'] }}/icon?size=64" alt="" onerror="this.hidden=true"><span>{{ $pin['_display_name'] }}</span></div>
                                    @if($schematic)
                                        <div class="pi-building-info">
                                            Makes: <strong>{{ $productName }}</strong> · {{ number_format($productQuantity) }} per cycle · cycle {{ $cycleTime > 0 ? number_format($cycleTime / 60) . ' min' : 'unknown' }}
                                        </div>
                                        <div class="pi-building-info">
                                            Production rate: <strong>{{ $productPerHour !== null ? number_format($productPerHour, 2, ',', '.') . ' ' . $productName . ' / hour' : 'cycle time unavailable' }}</strong>
                                        </div>
                                        <div class="pi-building-info">
                                            Needs per cycle:
                                            @foreach($inputMaterials as $material)
                                                @if(!$loop->first) · @endif
                                                {{ number_format((int) data_get($material, 'quantity', 0)) }} × {{ $typeNames[(int) data_get($material, 'type_id', 0)] ?? 'Unknown material' }}
                                            @endforeach
                                        </div>
                                        @if($cycleTime > 0 && count($inputMaterials))
                                            <div class="pi-building-info">
                                                Input per hour:
                                                @foreach($inputMaterials as $material)
                                                    @if(!$loop->first) · @endif
                                                    {{ number_format((int) data_get($material, 'quantity', 0) * 3600 / $cycleTime, 2, ',', '.') }} × {{ $typeNames[(int) data_get($material, 'type_id', 0)] ?? 'Unknown material' }}
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <div class="pi-building-info">Schematic {{ $schematicId ?: 'unknown' }} · recipe details unavailable</div>
                                    @endif
                                </div>
                                <div class="pi-building-right">{{ count($contentSummary) ? implode(' · ', $contentSummary) : 'No stored contents reported' }}</div>
                            </div>
                        @endforeach
                        @if(count($totalProductionPerHour))
                            <div class="pi-building-title">Total production per hour · all factories on this planet</div>
                            @foreach($totalProductionPerHour as $producedTypeId => $producedQuantity)
                                <div class="pi-building">
                                    <div class="pi-building-name">{{ $typeNames[$producedTypeId] ?? 'Unknown product' }}</div>
                                    <div class="pi-building-right"><strong>{{ number_format($producedQuantity, 2, ',', '.') }} units / hour</strong></div>
                                </div>
                            @endforeach
                        @endif
                        @if(count($totalInputsPerHour))
                            <div class="pi-building-title">Total materials required per hour · all factories on this planet</div>
                            @foreach($totalInputsPerHour as $requiredTypeId => $requiredQuantity)
                                <div class="pi-building">
                                    <div class="pi-building-name">{{ $typeNames[$requiredTypeId] ?? 'Unknown material' }}</div>
                                    <div class="pi-building-right"><strong>{{ number_format($requiredQuantity, 2, ',', '.') }} units / hour</strong></div>
                                </div>
                            @endforeach
                        @endif
                    @endif

                    @if(count($storage))
                        <div class="pi-building-title"><i class="fa fa-cubes"></i> Storage Facilities</div>
                        @foreach($storage as $pin)
                            @php
                                $contentSummary = [];
                                foreach ((array) data_get($pin, 'contents', []) as $item) {
                                    $contentSummary[] = ($typeNames[(int) data_get($item, 'type_id', 0)] ?? 'Unknown item') . ': ' . number_format((int) data_get($item, 'amount', 0)) . ' units';
                                }
                            @endphp
                            <div class="pi-building">
                                <div class="pi-building-name" style="display:flex;align-items:center;gap:9px"><img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ $pin['_type_id'] }}/icon?size=64" alt="" onerror="this.hidden=true"><span>{{ $pin['_display_name'] }}</span></div>
                                <div class="pi-building-right">{{ count($contentSummary) ? implode(' · ', $contentSummary) : 'No contents reported by ESI' }}</div>
                            </div>
                        @endforeach
                    @endif

                    @if(count($launchpads))
                        @php
                            $launchpadStock = [];
                            $launchpadValueTotal = 0.0;
                            $launchpadUnpricedUnits = 0;
                            $launchpadVolumeTotal = 0.0;
                            foreach ($launchpads as $launchpad) {
                                foreach ((array) data_get($launchpad, 'contents', []) as $storedItem) {
                                    $storedTypeId = (int) data_get($storedItem, 'type_id', 0);
                                    $storedQuantity = (int) data_get($storedItem, 'amount', data_get($storedItem, 'quantity', 0));
                                    if ($storedTypeId > 0 && $storedQuantity > 0) {
                                        $launchpadStock[$storedTypeId] = ($launchpadStock[$storedTypeId] ?? 0) + $storedQuantity;
                                        $itemVolume = $typeVolumes[$storedTypeId] ?? null;
                                        if ($itemVolume !== null && $itemVolume >= 0) $launchpadVolumeTotal += $storedQuantity * $itemVolume;
                                    }
                                }
                            }
                            foreach ($launchpadStock as $storedTypeId => $storedQuantity) {
                                $priceRow = $marketPrices->get($storedTypeId);
                                $unitPrice = $priceRow ? ($priceRow->average_price ?: $priceRow->adjusted_price) : null;
                                if ($unitPrice !== null && (float) $unitPrice > 0) {
                                    $launchpadValueTotal += $storedQuantity * (float) $unitPrice;
                                } else {
                                    $launchpadUnpricedUnits += $storedQuantity;
                                }
                            }
                        @endphp
                        <div class="pi-building-title"><i class="fa fa-rocket"></i> Launchpads · inventory and estimated value</div>
                        <div class="pi-foot" style="padding:8px 0">
                            Inventory last checked: {{ optional($planet->last_update)->format('d-m-Y H:i:s') ?? 'never' }}.
                            Last observed quantity change: {{ optional($planet->contents_updated_at)->format('d-m-Y H:i:s') ?? 'not recorded' }}.
                            ESI caches this endpoint for up to 10 minutes and only recalculates PI data after this colony is viewed in the EVE client.
                        </div>
                        <div class="pi-building">
                            <div>
                                <div class="pi-building-name">All launchpads combined</div>
                                <div class="pi-building-info">{{ number_format(array_sum($launchpadStock)) }} units · {{ count($launchpadStock) }} product types · {{ number_format($launchpadVolumeTotal, 2, ',', '.') }} / {{ number_format(count($launchpads) * 10000, 0, ',', '.') }} m³ used across {{ count($launchpads) }} launchpads</div>
                            </div>
                            <div class="pi-building-right"><strong>{{ number_format($launchpadValueTotal, 0, ',', '.') }} ISK</strong> estimated total</div>
                        </div>
                        @foreach($launchpads as $pin)
                            @php
                                $launchpadContents = [];
                                $thisLaunchpadValue = 0.0;
                                $thisLaunchpadUnpriced = 0;
                                $thisLaunchpadVolume = 0.0;
                                $thisLaunchpadVolumeKnown = true;
                                foreach ((array) data_get($pin, 'contents', []) as $item) {
                                    $itemTypeId = (int) data_get($item, 'type_id', 0);
                                    $itemQuantity = (int) data_get($item, 'amount', data_get($item, 'quantity', 0));
                                    if ($itemTypeId <= 0 || $itemQuantity <= 0) continue;
                                    $itemVolume = $typeVolumes[$itemTypeId] ?? null;
                                    if ($itemVolume !== null && $itemVolume >= 0) $thisLaunchpadVolume += $itemQuantity * $itemVolume;
                                    else $thisLaunchpadVolumeKnown = false;
                                    $priceRow = $marketPrices->get($itemTypeId);
                                    $unitPrice = $priceRow ? ($priceRow->average_price ?: $priceRow->adjusted_price) : null;
                                    $lineValue = ($unitPrice !== null && (float) $unitPrice > 0) ? $itemQuantity * (float) $unitPrice : null;
                                    if ($lineValue !== null) $thisLaunchpadValue += $lineValue;
                                    else $thisLaunchpadUnpriced += $itemQuantity;
                                    $launchpadContents[] = ['type_id' => $itemTypeId, 'quantity' => $itemQuantity, 'unit_price' => $unitPrice, 'value' => $lineValue];
                                }
                            @endphp
                            @php
                                $launchpadNoteKey = $planet->character_id . ':' . $planet->planet_id . ':' . (int) data_get($pin, 'pin_id', 0);
                                $launchpadNote = $launchpadNotes->get($launchpadNoteKey);
                            @endphp
                            <div class="pi-building" style="align-items:flex-start">
                                <div style="min-width:55%;flex:1">
                                    <div class="pi-building-name" style="display:flex;align-items:center;gap:9px">
                                        <img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ $pin['_type_id'] }}/icon?size=64" alt="" onerror="this.hidden=true">
                                        <span>{{ $pin['_display_name'] }}</span>
                                        @if($launchpadNote && $launchpadNote->label)<span class="pi-pill">{{ $launchpadNote->label }}</span>@endif
                                        @if($launchpadNote && $launchpadNote->role !== 'unassigned')<span class="pi-pill {{ $launchpadNote->role === 'input' ? 'warn' : ($launchpadNote->role === 'output' ? 'ok' : '') }}">{{ ucfirst($launchpadNote->role) }}</span>@endif
                                    </div>
                                    @if($launchpadNote && $launchpadNote->materials)
                                        <div class="pi-building-info"><strong>Materials:</strong> {{ $launchpadNote->materials }}</div>
                                    @endif
                                    @if($launchpadNote && $launchpadNote->description)
                                        <div class="pi-building-info">{{ $launchpadNote->description }}</div>
                                    @endif
                                    @forelse($launchpadContents as $storedItem)
                                        <div class="pi-building-info">
                                            {{ $typeNames[$storedItem['type_id']] ?? 'Unknown item' }}: <strong>{{ number_format($storedItem['quantity']) }}</strong> units
                                            @if($storedItem['unit_price'] !== null && (float) $storedItem['unit_price'] > 0)
                                                · {{ number_format($storedItem['unit_price'], 2, ',', '.') }} ISK/unit · <strong>{{ number_format($storedItem['value'], 0, ',', '.') }} ISK</strong>
                                            @else
                                                · price unavailable
                                            @endif
                                        </div>
                                    @empty
                                        <div class="pi-building-info">No item quantities reported for this Launchpad by ESI</div>
                                    @endforelse
                                </div>
                                <div class="pi-building-right"><strong>{{ number_format($thisLaunchpadVolume, 2, ',', '.') }} / 10.000 m³</strong><div>{{ $thisLaunchpadVolumeKnown ? number_format(min(100, $thisLaunchpadVolume / 100), 1, ',', '.') . '% used' : 'Some item volumes unavailable' }}</div><strong>{{ number_format($thisLaunchpadValue, 0, ',', '.') }} ISK</strong> estimated value</div>
                                <div style="width:100%;margin-top:8px;padding-top:8px;border-top:1px solid #263740">
                                    <details>
                                        <summary style="cursor:pointer;color:#8fbac4;font-size:11px">Edit launchpad purpose / description</summary>
                                        <form method="POST" action="{{ route('seatpi::planets.launchpads.save', ['planetId' => $planet->planet_id, 'pinId' => data_get($pin, 'pin_id')]) }}" style="margin-top:8px">
                                            @csrf
                                            <input type="hidden" name="character_id" value="{{ $planet->character_id }}">
                                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:7px">
                                                <input class="form-control input-sm" name="label" maxlength="100" placeholder="Name, e.g. Input - Noble Metals" value="{{ old('label', $launchpadNote->label ?? '') }}">
                                                <select class="form-control input-sm" name="role">
                                                    @foreach(['unassigned' => 'Unassigned', 'input' => 'Incoming materials', 'output' => 'Output', 'storage' => 'Storage / buffer'] as $roleValue => $roleLabel)
                                                        <option value="{{ $roleValue }}" @selected(old('role', $launchpadNote->role ?? 'unassigned') === $roleValue)>{{ $roleLabel }}</option>
                                                    @endforeach
                                                </select>
                                                <input class="form-control input-sm" name="materials" maxlength="2000" placeholder="Materials handled, e.g. Noble Metals, Reactive Metals" value="{{ old('materials', $launchpadNote->materials ?? '') }}">
                                            </div>
                                            <textarea class="form-control input-sm" name="description" rows="2" maxlength="2000" placeholder="Description / instructions">{{ old('description', $launchpadNote->description ?? '') }}</textarea>
                                            <button class="btn btn-xs btn-primary" type="submit" style="margin-top:6px"><i class="fa fa-save"></i> Save launchpad details</button>
                                        </form>
                                    </details>
                                </div>
                            </div>
                        @endforeach
                        <div class="pi-foot">Launchpad value uses the latest available average market price, falling back to adjusted price. Unpriced items are excluded. If ESI reports no contents, the displayed stock and value are zero rather than an inferred amount.</div>
                    @endif

                    @if(count($otherPins))
                        <div class="pi-building-title">Other Structures</div>
                        @foreach($otherPins as $pin)
                            <div class="pi-building">
                                <div class="pi-building-name" style="display:flex;align-items:center;gap:9px"><img class="pi-eve-icon sm" loading="lazy" src="https://images.evetech.net/types/{{ $pin['_type_id'] }}/icon?size=64" alt="" onerror="this.hidden=true"><span>{{ $pin['_display_name'] }}</span></div>
                                <div class="pi-building-right">{{ $pin['_display_name'] }}</div>
                            </div>
                        @endforeach
                    @endif
                    </div>
                </details>
            @endforeach
            </div>
        </details>
    @empty
        <div class="pi-empty"><i class="fa fa-globe fa-2x"></i><h4>No planets found</h4><p>Authorize your PI characters in SeAT and then run <code>seat:pi:sync</code> </p></div>
    @endforelse

    <div class="pi-foot">
        Inventory value includes only quantities reported by ESI in the planet layout; ongoing production and unreported inventory are not included. Prices are updated using <code>seat:pi:prices</code>. Last sync: {{ now()->format('d-m-Y H:i') }}.
    </div>
    <div class="text-center" style="padding-top:14px">{{ $planets->links() }}</div>
</div>
@stop
