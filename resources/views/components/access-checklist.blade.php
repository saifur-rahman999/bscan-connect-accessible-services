@php
$language = $bn ? 1 : 0;
$selectedFeatures = [...($currentFilters['required'] ?? []), ...($currentFilters['preferred'] ?? [])];
$requireAll = !empty($currentFilters['required']) || empty($currentFilters['preferred']);
if (old('use_access_checklist')) {
    $selectedFeatures = is_array(old('access_features')) ? old('access_features') : [];
    $requireAll = old('access_mode', old('require_all_access') ? 'required' : 'preferred') === 'required';
}
$explicit = $explicit ?? [];
$fromRequirement = $currentFilters['required'] ?? [];
@endphp
<fieldset class="access-checklist" id="{{ $idPrefix }}-access" aria-describedby="{{ $idPrefix }}-access-hint" data-feature-list
    data-suggestions-message="{{ $bn ? 'প্রবেশগম্যতার সুবিধার পরামর্শ বদলানো হয়েছে।' : 'Accessibility feature suggestions updated.' }}">
    <legend>{{ $bn ? 'প্রবেশগম্যতার সুবিধা' : 'Accessibility features' }}</legend>
    <p class="field-hint" id="{{ $idPrefix }}-access-hint">{{ $bn ? 'যে সুবিধাগুলো দরকার, সেগুলো বেছে নিন।' : 'Check the features you need.' }}</p>
    @if(in_array('step-free', $fromRequirement, true) && $idPrefix === 'guided')
    <p class="field-hint">{{ $bn ? 'ধাপবিহীন পথে র‍্যাম্প, সমতল প্রবেশপথ বা লিফট থাকতে পারে। র‍্যাম্পই দরকার হলে সেবার বিবরণ দেখুন।' : 'Step-free access can be provided by a ramp, a level entrance, or a lift. If you specifically need a ramp, check the service details.' }}</p>
    @endif
    <p class="visually-hidden" role="status" data-suggestion-status></p>
    <input type="hidden" name="use_access_checklist" value="1">
    <div class="access-choices">
        @foreach($terms['features'] as $key => $labels)
        @php($suggestingNeeds = array_keys(array_filter($terms['access_needs'], fn ($need) => in_array($key, $need['features'], true))))
        <div class="access-option">
            <label class="choice access-choice" for="{{ $idPrefix }}-{{ $key }}">
                <input id="{{ $idPrefix }}-{{ $key }}" type="checkbox" name="access_features[]" value="{{ $key }}"
                    @if(in_array($key, [...$explicit, ...$recommendations], true)) aria-describedby="{{ $idPrefix }}-{{ $key }}-suggestion" @endif
                    @checked(in_array($key, $selectedFeatures, true))>
                <span>{{ $labels[$language] }}</span>
            </label>
            @if(in_array($key, $explicit, true))
            <small class="suggested" id="{{ $idPrefix }}-{{ $key }}-suggestion">@if(in_array($key, $fromRequirement, true))
                {{ $bn ? 'অনুসন্ধানে আবশ্যক বলেছেন' : 'Required in your search' }}
            @else
                {{ $bn ? 'অনুসন্ধানে উল্লেখ করেছেন' : 'Mentioned in your search' }}
            @endif</small>
            @else
            <small class="suggested" id="{{ $idPrefix }}-{{ $key }}-suggestion" data-suggest-needs="{{ implode(' ', $suggestingNeeds) }}" data-education-vision="{{ in_array($key, ['braille', 'learning-materials'], true) ? 'true' : 'false' }}" @if(!in_array($key, $recommendations, true)) hidden @endif>{{ $bn ? 'প্রস্তাবিত' : 'Suggested' }}</small>
            @endif
        </div>
        @endforeach
    </div>
</fieldset>
<fieldset class="match-options">
    <legend>{{ $bn ? 'কীভাবে সেবা খুঁজতে চান?' : 'How should we match services?' }}</legend>
    <label class="choice">
        <input type="radio" name="access_mode" value="required" @checked($requireAll)>
        <span>{{ $bn ? 'বেছে নেওয়া সব সুবিধা থাকতে হবে' : 'Require all selected features' }}
            <small class="field-hint">{{ $bn ? 'বেছে নেওয়া সব সুবিধা নিশ্চিত হলে তবেই সেবাটি দেখাবে।' : 'Show only services with every selected feature confirmed.' }}</small></span>
    </label>
    <label class="choice">
        <input type="radio" name="access_mode" value="preferred" @checked(!$requireAll)>
        <span>{{ $bn ? 'বেশি সুবিধা মেলে এমন সেবা আগে দেখান' : 'Show best matches first' }}
            <small class="field-hint">{{ $bn ? 'বেশি সুবিধা মেলে এমন সেবা আগে থাকবে। অন্য সেবাগুলোও দেখা যাবে।' : 'Rank services by matching features and keep other results visible.' }}</small></span>
    </label>
</fieldset>
