@php
$areaLanguage = $bn ? 1 : 0;
$selectedArea = $areas->canonical(is_string($selectedArea) ? $selectedArea : '');
@endphp
<div class="area-picker" data-area-picker
    data-single="{{ $bn ? '১টি এলাকা মিলেছে।' : '1 area found.' }}"
    data-multiple="{{ $bn ? ':countটি এলাকা মিলেছে।' : ':count areas found.' }}"
    data-empty="{{ $bn ? 'কোনো এলাকা মেলেনি।' : 'No matching areas.' }}">
    <div class="area-lookup" hidden>
        <label for="{{ $areaId }}-search">{{ $bn ? 'এলাকার নাম লিখুন' : 'Type an area name' }}</label>
        <input type="search" id="{{ $areaId }}-search" aria-controls="{{ $areaId }}" autocomplete="off" maxlength="160">
        <p class="field-hint area-status" role="status"></p>
    </div>
    <label for="{{ $areaId }}">{{ $areaLabel }}</label>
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
