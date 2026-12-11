@php
$areaLanguage = $bn ? 1 : 0;
$selectedArea = $areas->canonical(is_string($selectedArea) ? $selectedArea : '');
@endphp
<div class="area-picker" data-area-picker
    data-results="{{ $bn ? ':countটি এলাকা মিলেছে।' : ':count matching areas.' }}"
    data-empty="{{ $bn ? 'কোনো এলাকা মেলেনি।' : 'No matching areas.' }}">
    <label id="{{ $areaId }}-label" for="{{ $areaId }}">{{ $areaLabel }}</label>
    <details class="area-dropdown" hidden>
        <summary aria-labelledby="{{ $areaId }}-label {{ $areaId }}-value">
            <span id="{{ $areaId }}-value" data-area-value></span>
            <span aria-hidden="true" class="area-chevron"></span>
        </summary>
        <div class="area-menu">
            <label for="{{ $areaId }}-search">{{ $bn ? 'এলাকা খুঁজুন' : 'Search areas' }}</label>
            <input type="search" id="{{ $areaId }}-search" aria-controls="{{ $areaId }}" autocomplete="off" maxlength="160">
            <p class="field-hint area-status" role="status"></p>
            <div class="area-list"></div>
            <button type="button" class="area-confirm">{{ $bn ? 'এলাকা বেছে নিন' : 'Choose area' }}</button>
        </div>
    </details>
    <select id="{{ $areaId }}" name="area">
        <option value="">{{ $bn ? 'সব এলাকা' : 'All areas' }}</option>
        @foreach($areas->groups as $group)
        <optgroup label="{{ $group['labels'][$areaLanguage] }}">
            @foreach($group['areas'] as $names)
            <option value="{{ $names[1] }}" @selected($selectedArea === $names[1]) data-names="{{ implode(' | ', $names) }}">{{ $names[$areaLanguage] }}</option>
            @endforeach
        </optgroup>
        @endforeach
    </select>
</div>
