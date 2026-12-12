<section class="content-panel">
    <p>{{ $copy['preferences_help'] }}</p>
    <p class="field-hint">{{ $copy['preferences_private'] }}</p>
    <form class="staff-form account-form" method="post" action="{{ $accountBase }}/preferences">
        @csrf
        @include('components.area-select', ['areaId' => 'preferred-area', 'areaLabel' => $copy['preferred_area'], 'selectedArea' => old('area', $member->preferred_area)])
        @foreach([
            'mobility_group' => ['step-free', 'accessible-lift', 'toilet'],
            'communication_group' => ['text-contact', 'interpretation'],
            'navigation_group' => ['tactile'],
            'sensory_group' => ['quiet'],
            'learning_group' => ['braille', 'learning-materials'],
        ] as $section => $keys)
            <fieldset class="account-feature-choices">
                <legend>{{ $copy[$section] }}</legend>
                @foreach(array_intersect($keys, array_keys($terms['features'])) as $key)
                    <label><input type="checkbox" name="features[]" value="{{ $key }}" @checked(in_array($key, $featurePrefs, true))> {{ $terms['features'][$key][$bn ? 1 : 0] }}</label>
                @endforeach
            </fieldset>
        @endforeach
        <div class="account-links">
            <button>{{ $copy['save_preferences'] }}</button>
            <button type="submit" class="secondary" name="clear" value="1">{{ $copy['clear_preferences'] }}</button>
            <a href="{{ $accountBase }}">{{ $copy['cancel'] }}</a>
        </div>
    </form>
</section>
<section class="content-panel">
    <h2>{{ $copy['display_title'] }}</h2><p>{{ $copy['display_explanation'] }}</p>
</section>
