@extends('seat-pi::layout')

@section('pi-content')
<style>
.pi-systems{color:#dce5eb;background:#0b1116;border:1px solid #263640;border-radius:10px;padding:16px}
.pi-systems .panel{background:#121d24;border:1px solid #2b3c46;border-radius:7px;color:#dce5eb}
.pi-systems .panel-heading{background:#17232b;border-color:#2b3c46;color:#f2f6f8}
.pi-systems label{color:#a8b8c1}
.pi-systems .form-control{background:#0b1319;color:#e4edf2;border-color:#3b505c}
.pi-systems .help-block,.pi-systems .text-muted{color:#91a1ab}
.pi-system-card{border:1px solid #2b3c46;border-radius:7px;margin-bottom:12px;background:#10181e}
.pi-system-head{padding:12px 14px;background:#17232b;border-bottom:1px solid #2b3c46;display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap}
.pi-system-body{padding:12px 14px}
.pi-planet-row{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:9px 0;border-bottom:1px solid #263640}
.pi-planet-row:last-child{border-bottom:0}
.pi-muted{font-size:12px;color:#91a1ab}
.pi-empty{padding:20px;text-align:center;color:#91a1ab}
</style>

<div class="pi-systems">
    <div class="clearfix" style="margin-bottom:15px">
        <div class="pull-left">
            <h3 style="margin-top:0;color:#f4f7f9"><i class="fa fa-sitemap"></i> Eigen systemen en planeten</h3>
            <p class="pi-muted">Voeg een zonnestelsel toe op naam. De plugin zoekt het systeem automatisch op via ESI en importeert de planeten. Je kunt ook handmatig planeten toevoegen.</p>
        </div>
        <span class="label label-info">{{ $systems->count() }} systemen</span>
    </div>

    @can('seat-pi.manage')
    <div class="panel">
        <div class="panel-heading"><strong><i class="fa fa-plus-circle"></i> Sterrensysteem toevoegen</strong></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('seatpi::systems.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="system_name">Naam systeem *</label>
                            <input class="form-control" id="system_name" name="system_name" required maxlength="255" value="{{ old('system_name') }}" placeholder="Bijv. Jita">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="solar_system_id">Solar System ID (optioneel, voor handmatige invoer)</label>
                            <input class="form-control" id="solar_system_id" name="solar_system_id" type="number" min="1" value="{{ old('solar_system_id') }}" placeholder="Optioneel">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="region_name">Regio</label>
                            <input class="form-control" id="region_name" name="region_name" maxlength="255" value="{{ old('region_name') }}" placeholder="Optioneel">
                        </div>
                    </div>
                    <div class="col-md-2" style="padding-top:25px">
                        <button class="btn btn-primary btn-block" type="submit"><i class="fa fa-plus"></i> Toevoegen</button>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:0">
                    <label for="system_notes">Notities</label>
                    <textarea class="form-control" id="system_notes" name="notes" rows="2" maxlength="5000" placeholder="Optionele opmerkingen">{{ old('notes') }}</textarea>
                </div>
            </form>
        </div>
    </div>
    @endcan

    @forelse($systems as $system)
        @php($systemPlanets = $planets->get($system->id, collect()))
        <div class="pi-system-card">
            <div class="pi-system-head">
                <div>
                    <strong style="font-size:16px;color:#fff">{{ $system->system_name }}</strong>
                    <div class="pi-muted">
                        @if($system->region_name){{ $system->region_name }} · @endif
                        @if($system->solar_system_id)ID {{ $system->solar_system_id }} · @endif
                        {{ $systemPlanets->count() }} planeten
                    </div>
                </div>
                @can('seat-pi.manage')
                <div class="btn-group">
                    @if($system->solar_system_id)
                    <form method="POST" action="{{ route('seatpi::systems.sync', $system->id) }}" style="display:inline-block;margin-right:6px">
                        @csrf
                        <button class="btn btn-xs btn-info" type="submit"><i class="fa fa-refresh"></i> ESI planeten synchroniseren</button>
                    </form>
                    @endif
                <form method="POST" action="{{ route('seatpi::systems.destroy', $system->id) }}" onsubmit="return confirm('Dit systeem en alle gekoppelde planeten verwijderen?')">
                    @csrf
                    <button class="btn btn-xs btn-danger" type="submit"><i class="fa fa-trash"></i> Systeem verwijderen</button>
                </form>
                </div>
                @endcan
            </div>
            <div class="pi-system-body">
                @if($system->notes)<p class="pi-muted">{{ $system->notes }}</p>@endif

                @forelse($systemPlanets as $planet)
                    <div class="pi-planet-row">
                        <div>
                            <strong>{{ $planet->planet_name }}</strong>
                            <div class="pi-muted">
                                @if($planet->planet_number)Planeet {{ $planet->planet_number }} · @endif
                                {{ $planet->planet_type ?: 'Type niet opgegeven' }}
                                @if($planet->notes) · {{ $planet->notes }} @endif
                            </div>
                        </div>
                        @can('seat-pi.manage')
                        <form method="POST" action="{{ route('seatpi::systems.planets.destroy', $planet->id) }}" onsubmit="return confirm('Deze planeet verwijderen?')">
                            @csrf
                            <button class="btn btn-xs btn-default" type="submit"><i class="fa fa-times"></i> Verwijderen</button>
                        </form>
                        @endcan
                    </div>
                @empty
                    <p class="pi-empty">Nog geen planeten aan dit systeem toegevoegd.</p>
                @endforelse

                @can('seat-pi.manage')
                <form method="POST" action="{{ route('seatpi::systems.planets.store') }}" style="margin-top:13px;padding-top:12px;border-top:1px solid #263640">
                    @csrf
                    <input type="hidden" name="system_id" value="{{ $system->id }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Planeetna(a)m *</label>
                                <input class="form-control" name="planet_name" required maxlength="255" placeholder="Bijv. Jita IV - Moon 4">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Planeettype</label>
                                <select class="form-control" name="planet_type">
                                    <option value="">Selecteer type</option>
                                    @foreach(['Barren','Gas','Ice','Lava','Oceanic','Plasma','Storm','Temperate','Shattered'] as $type)
                                        <option value="{{ $type }}">{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Planeetnummer</label>
                                <input class="form-control" name="planet_number" type="number" min="1" max="999" placeholder="Optioneel">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Notities</label>
                                <input class="form-control" name="notes" maxlength="5000" placeholder="Optioneel">
                            </div>
                        </div>
                        <div class="col-md-1" style="padding-top:25px">
                            <button class="btn btn-success btn-block" type="submit" title="Planeet toevoegen"><i class="fa fa-plus"></i></button>
                        </div>
                    </div>
                </form>
                @endcan
            </div>
        </div>
    @empty
        <div class="pi-empty">Er zijn nog geen eigen systemen toegevoegd. Gebruik het formulier hierboven om te beginnen.</div>
    @endforelse
</div>
@stop
