@php
    $inline = $inline ?? false;
    $selectedCode = old('location', $lastLocation);
    $selectedPlace = is_string($selectedCode) ? ($locations['places'][$selectedCode] ?? null) : null;
@endphp
@if($inline)
<div class="town-picker-inline" data-location-picker data-boundaries="{{ asset('data/cagayan-boundaries.json') }}">
@else
<details class="location-picker" data-location-picker data-boundaries="{{ asset('data/cagayan-boundaries.json') }}" @if(!$selectedPlace || $errors->has('location')) open @endif>
    <summary>
        <span><span class="field-label">Forecast location</span>
        <strong id="location-summary">{{ $selectedPlace ? $selectedPlace['name'].' · '.$selectedPlace['province'] : 'Choose a town in Cagayan' }}</strong></span>
        <span class="location-edit" aria-hidden="true"><span>Change</span><span>Close</span></span>
    </summary>
@endif
    <div class="location-controls">
        <div class="field">
            <label for="location">City or municipality</label>
            <select id="location" name="location" required @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                <option value="">Select a town in Cagayan</option>
                @foreach($locations['places'] as $code => $place)
                    <option value="{{ $code }}" @selected($selectedCode === $code)>{{ $place['name'] }}</option>
                @endforeach
            </select>
            @error('location')<p id="location-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="town-tools">
            <button type="button" class="town-tool" data-locate hidden><span aria-hidden="true">⌖</span> Use my location</button>
            <button type="button" class="town-tool" data-search-toggle aria-expanded="false" aria-controls="town-filter" hidden>Search towns</button>
        </div>
        <div id="town-filter" class="field" data-location-search hidden>
            <label for="town-search">Filter towns by name</label>
            <input id="town-search" type="search" placeholder="e.g. Tuao" autocomplete="off">
        </div>
        <p class="location-status" role="status" id="location-status"></p>
    </div>
@if($inline)</div>@else</details>@endif
