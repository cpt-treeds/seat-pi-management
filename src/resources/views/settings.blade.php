@extends('seat-pi::layout')

@section('pi-content')
<div class="alert alert-info">
    <i class="fa fa-info-circle"></i>
    Settings configured here override the provider selection in the environment. Leave the Janice API key blank to keep the current key or use <code>SEAT_PI_JANICE_API_KEY</code> from ENV.
</div>

<form method="POST" action="{{ route('seatpi::settings.update') }}">
    @csrf
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title"><i class="fa fa-database"></i> Price Provider Configuration</h3>
        </div>
        <div class="box-body">
            <div class="form-group">
                <label for="price_provider">Price Provider</label>
                <select class="form-control" id="price_provider" name="price_provider" required>
                    @foreach($providers as $key => $label)
                        <option value="{{ $key }}" @selected($provider === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="help-block">Janice provides market-hub buy/sell medians. EVE ESI provides average or adjusted prices. Select a method supported by the chosen provider.</p>
            </div>

            <div class="well" id="janice-settings">
                <h4><i class="fa fa-key"></i> Janice API Configuration</h4>
                <div class="form-group">
                    <label for="janice_api_key">Janice API Key</label>
                    <input type="password" class="form-control" id="janice_api_key" name="janice_api_key" autocomplete="new-password" placeholder="{{ $hasStoredKey ? 'Key saved — enter a new key to replace it' : 'Enter Janice API key' }}">
                    <p class="help-block">
                        @if($hasStoredKey) A key is saved securely in the database.
                        @elseif($hasEnvKey) An ENV API key is configured.
                        @else No API key configured yet. @endif
                        The key is encrypted before it is stored.
                    </p>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="market_hub">Market Hub</label>
                            <select class="form-control" id="market_hub" name="market_hub">
                                @foreach($hubs as $key => $label)
                                    <option value="{{ $key }}" @selected($marketHub === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="help-block">Which trade hub to use for pricing.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="price_method">Price Method</label>
                            <select class="form-control" id="price_method" name="price_method">
                                @foreach($methods as $key => $label)
                                    <option value="{{ $key }}" @selected($priceMethod === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <p class="help-block">How item prices are calculated.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="fallback_provider">Fallback Provider</label>
                <select class="form-control" id="fallback_provider" name="fallback_provider">
                    @foreach($fallbacks as $key => $label)
                        <option value="{{ $key }}" @selected($fallbackProvider === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="help-block">Used when the primary provider has no price for an item. Janice fallback uses the selected hub and method.</p>
            </div>
            @foreach(['price_provider','market_hub','price_method','fallback_provider','janice_api_key'] as $field)
                @error($field)<div class="text-danger">{{ $message }}</div>@enderror
            @endforeach
        </div>
        <div class="box-footer">
            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save settings</button>
        </div>
    </div>
</form>
<script>
(function () {
    var provider = document.getElementById('price_provider');
    var panel = document.getElementById('janice-settings');
    function toggleJanice() {
        panel.style.display = provider.value === 'janice' || document.getElementById('fallback_provider').value === 'janice' ? '' : 'none';
    }
    provider.addEventListener('change', toggleJanice);
    document.getElementById('fallback_provider').addEventListener('change', toggleJanice);
    toggleJanice();
})();
</script>
@stop
