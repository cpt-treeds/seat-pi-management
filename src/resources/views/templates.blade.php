@extends('seat-pi::layout')

@section('pi-content')
<div class="row">
    <div class="col-md-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title"><i class="fa fa-book"></i> Shared PI Template Library</h3>
            </div>
            <div class="box-body">
                <p>Shared planet blueprints for the whole SeAT community. A template can contain structures, extractor settings, routes and a production chain. EVE does not allow SeAT to apply a layout automatically; use the blueprint as an in-game build reference.</p>
                <p><strong>{{ $templates->count() }}</strong> shared template(s).</p>
            </div>
        </div>
    </div>
</div>

@can('seat-pi.manage')
<div class="box box-success">
    <div class="box-header with-border">
        <h3 class="box-title">{{ $editingTemplate ? 'Edit PI template' : 'Save a new PI template' }}</h3>
    </div>
    <form method="POST" action="{{ $editingTemplate ? route('seatpi::templates.update', $editingTemplate->id) : route('seatpi::templates.store') }}">
        @csrf
        <div class="box-body">
            <div class="form-group">
                <label for="name">Template name</label>
                <input class="form-control" id="name" name="name" maxlength="120" required value="{{ old('name', $editingTemplate->name ?? '') }}" placeholder="e.g. P2 Robotics - Barren">
            </div>
            <div class="form-group">
                <label for="planet_type">Planet type</label>
                <select class="form-control" id="planet_type" name="planet_type">
                    <option value="">Any planet type</option>
                    @foreach(['Barren',' temperate','Oceanic','Ice','Gas','Lava','Storm'] as $type)
                        <option value="{{ trim($type) }}" @selected(old('planet_type', $editingTemplate->planet_type ?? '') === trim($type))>{{ trim($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="description">Description / production notes</label>
                <textarea class="form-control" id="description" name="description" rows="3" maxlength="2000" placeholder="Purpose, input materials, output and operating notes...">{{ old('description', $editingTemplate->description ?? '') }}</textarea>
            </div>
            <div class="form-group">
                <label for="layout_json">Blueprint data (JSON)</label>
                <textarea class="form-control" id="layout_json" name="layout_json" rows="12" required style="font-family:monospace">{{ old('layout_json', isset($editingTemplate) ? json_encode($editingTemplate->layout, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : "{\n  \"CmdCtrLv\": 5,\n  \"Cmt\": \"\",\n  \"Diam\": 0,\n  \"L\": [],\n  \"P\": [],\n  \"Pln\": 0,\n  \"R\": []\n}") }}</textarea>
                <p class="help-block">Paste the complete Planetary Interaction blueprint JSON exported by your PI planner. This format is stored without changing its data: <code>CmdCtrLv</code> (command center level), <code>Pln</code> (planet type), <code>Diam</code> (diameter), <code>P</code> (pins/structures and coordinates), <code>L</code> (links) and <code>R</code> (routes). The optional <code>Cmt</code> field stores the blueprint comment. Keep the JSON valid. Users can copy the saved JSON from the shared library.</p>
            </div>
        </div>
        <div class="box-footer">
            <button class="btn btn-success" type="submit"><i class="fa fa-save"></i> {{ $editingTemplate ? 'Update template' : 'Save shared template' }}</button>
            @if($editingTemplate)
                <a class="btn btn-default" href="{{ route('seatpi::templates') }}">Cancel</a>
            @endif
        </div>
    </form>
</div>
@endcan

<div class="box box-default">
    <div class="box-header with-border"><h3 class="box-title">Available blueprints</h3></div>
    <div class="box-body">
        @forelse($templates as $template)
            <div class="panel panel-default">
                <div class="panel-heading">
                    <strong>{{ $template->name }}</strong>
                    <span class="label label-info">{{ $template->planet_type ?: 'Any planet' }}</span>
                    <span class="pull-right text-muted">Updated {{ \Illuminate\Support\Carbon::parse($template->updated_at)->diffForHumans() }}</span>
                </div>
                <div class="panel-body">
                    @if($template->description)<p>{{ $template->description }}</p>@endif
                    <details>
                        <summary>Show blueprint data</summary>
                        <pre style="white-space:pre-wrap;word-break:break-word;margin-top:10px">{{ json_encode(json_decode($template->layout, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </details>
                    <button class="btn btn-xs btn-default" type="button" onclick="navigator.clipboard.writeText(this.parentElement.querySelector('pre').innerText).then(() => this.innerText='Copied')"><i class="fa fa-copy"></i> Copy blueprint JSON</button>
                    @can('seat-pi.manage')
                        <a class="btn btn-xs btn-primary" href="{{ route('seatpi::templates', ['edit' => $template->id]) }}"><i class="fa fa-edit"></i> Edit</a>
                        <form method="POST" action="{{ route('seatpi::templates.destroy', $template->id) }}" style="display:inline" onsubmit="return confirm('Delete this shared PI template?')">
                            @csrf
                            <button class="btn btn-xs btn-danger" type="submit"><i class="fa fa-trash"></i> Delete</button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <p class="text-muted">No PI templates have been saved yet.</p>
        @endforelse
    </div>
</div>
@stop
