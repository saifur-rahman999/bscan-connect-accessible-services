@php
$language = $bn ? 1 : 0;
$selectedFeatures = [...($currentFilters['required'] ?? []), ...($currentFilters['preferred'] ?? [])];
$requireAll = !empty($currentFilters['required']) || empty($currentFilters['preferred']);
if (old('use_access_checklist')) {
    $selectedFeatures = is_array(old('access_features')) ? old('access_features') : [];
    $requireAll = (bool) old('require_all_access');
}
@endphp
<fieldset class="access-checklist" aria-describedby="{{ $idPrefix }}-access-hint">
    <legend>{{ $bn ? 'প্রবেশগম্যতার সুবিধা' : 'Accessibility features' }}</legend>
    <p class="field-hint" id="{{ $idPrefix }}-access-hint">{{ $bn ? 'যে সুবিধাগুলো দরকার, সেগুলো বেছে নিন।' : 'Check the features you need.' }}</p>
    <input type="hidden" name="use_access_checklist" value="1">
    <div class="access-choices">
        @foreach(array_unique([...$recommendations, ...array_keys($terms['features'])]) as $key)
        <div class="access-choice">
            <label class="choice" for="{{ $idPrefix }}-{{ $key }}">
                <input id="{{ $idPrefix }}-{{ $key }}" type="checkbox" name="access_features[]" value="{{ $key }}" @checked(in_array($key, $selectedFeatures, true))>
                <span>{{ $terms['features'][$key][$language] }}</span>
            </label>
            @if(in_array($key, $recommendations, true))<small class="suggested">{{ $bn ? 'প্রস্তাবিত' : 'Suggested' }}</small>@endif
        </div>
        @endforeach
    </div>
    <label class="choice access-mode">
        <input type="checkbox" name="require_all_access" value="1" @checked($requireAll) aria-describedby="{{ $idPrefix }}-match-hint">
        <span>{{ $bn ? 'বেছে নেওয়া সব সুবিধা থাকতে হবে' : 'Require all selected features' }}</span>
    </label>
    <p class="field-hint" id="{{ $idPrefix }}-match-hint">{{ $bn ? 'টিক সরালে সব সেবা দেখা যাবে এবং বেশি সুবিধা মেলে এমন সেবা আগে আসবে।' : 'Uncheck to rank matching services higher and keep other results visible.' }}</p>
</fieldset>
