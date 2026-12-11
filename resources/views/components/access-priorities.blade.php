@php
$language = $bn ? 1 : 0;
$storedPriorities = old('priority');
$levels = [
    'any' => $bn ? 'যেকোনো' : 'Any',
    'preferred' => $bn ? 'পছন্দের' : 'Preferred',
    'required' => $bn ? 'আবশ্যক' : 'Required',
];
@endphp
<fieldset class="access-priorities" aria-describedby="{{ $idPrefix }}-priority-hint">
    <legend>{{ $bn ? 'প্রবেশগম্যতার সুবিধা' : 'Access priorities' }}</legend>
    <p class="field-hint" id="{{ $idPrefix }}-priority-hint">{{ $bn ? 'আবশ্যক সুবিধা থাকলেই সেবা দেখাবে। পছন্দের সুবিধা থাকলে সেবা আগে দেখাবে।' : 'Required features narrow the results. Preferred features move matching services higher.' }}</p>
    <div class="priority-list">
        @foreach(array_unique([...$recommendations, ...array_keys($terms['features'])]) as $key)
        @php
        $selected = is_array($storedPriorities) ? ($storedPriorities[$key] ?? 'any') : match (true) {
            in_array($key, $currentFilters['required'] ?? [], true) => 'required',
            in_array($key, $currentFilters['preferred'] ?? [], true) => 'preferred',
            default => 'any',
        };
        @endphp
        <div class="priority-row">
            <div class="priority-name">
                <label for="{{ $idPrefix }}-{{ $key }}">{{ $terms['features'][$key][$language] }}</label>
                @if(in_array($key, $recommendations, true))<small class="suggested">{{ $bn ? 'প্রস্তাবিত' : 'Suggested' }}</small>@endif
            </div>
            <select id="{{ $idPrefix }}-{{ $key }}" name="priority[{{ $key }}]">
                @foreach($levels as $value => $label)
                <option value="{{ $value }}" @selected($selected === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @endforeach
    </div>
</fieldset>
