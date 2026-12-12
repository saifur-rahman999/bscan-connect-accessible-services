@php
$ageInput = old('age', $currentFilters['age'] ?? '');
$needs = old('needs', $currentFilters['needs'] ?? []);
$needs = is_array($needs) ? $needs : [];
$score = old('min_score', $currentFilters['min_score'] ?? '');
$score = is_scalar($score) ? (string) $score : '';
@endphp
<details class="advanced-filter" @if($needs || filled($score) || filled($ageInput) || $errors->has('age')) open @endif>
    <summary>{{ $bn ? 'অতিরিক্ত পছন্দ (ঐচ্ছিক)' : 'More filters' }}</summary>
    <div class="advanced-fields">
        <div>
            <label for="{{ $idPrefix }}-age">{{ $bn ? 'যিনি সেবা নেবেন তাঁর বয়স (ঐচ্ছিক)' : 'Age of the person using the service (optional)' }}</label>
            <input id="{{ $idPrefix }}-age" name="age" inputmode="numeric" pattern="[0-9০-৯]{1,3}" maxlength="3" value="{{ is_scalar($ageInput) ? $ageInput : '' }}" aria-describedby="{{ $idPrefix }}-age-hint{{ $errors->has('age') ? ' '.$idPrefix.'-age-error' : '' }}" @if($errors->has('age')) aria-invalid="true" @endif>
            <p class="field-hint" id="{{ $idPrefix }}-age-hint">{{ $bn ? 'পূর্ণ বছরে ০ থেকে ১২০ লিখুন। বয়সের সীমা থাকলে উপযুক্ত সেবা খুঁজতে এটি কাজে লাগে।' : 'Enter whole years, from 0 to 120. This helps match services that list age limits.' }}</p>
            @error('age')<p class="field-error" id="{{ $idPrefix }}-age-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="{{ $idPrefix }}-min-score">{{ $bn ? 'সেবাস্থলের সর্বনিম্ন প্রবেশগম্যতা রেটিং' : 'Minimum location accessibility rating' }}</label>
            <select name="min_score" id="{{ $idPrefix }}-min-score" aria-describedby="{{ $idPrefix }}-score-hint">
                <option value="">{{ $bn ? 'সব রেটিং, রেটিংহীনসহ' : 'Any rating, including unrated' }}</option>
                @foreach(range(6, 10) as $level)
                <option value="{{ $level }}" @selected((string) $score === (string) $level)>{{ $level / 2 }} / 5</option>
                @endforeach
            </select>
            <p class="field-hint" id="{{ $idPrefix }}-score-hint">{{ $bn ? 'এই রেটিং সেবাস্থলের জন্য। বেছে নিলে রেটিংহীন স্থান ফলাফলে থাকবে না।' : 'This rating applies to the location. Selecting a minimum excludes unrated locations.' }}</p>
        </div>
        <fieldset class="choice-group needs-group">
            <legend>{{ $bn ? 'কী ধরনের প্রবেশগম্যতার সহায়তা দরকার?' : 'What kind of accessibility support do you need?' }}</legend>
            <p class="field-hint">{{ $bn ? 'প্রযোজ্য বিষয় বেছে নিলে সুবিধার পরামর্শ দেখাবে। আপনার নির্বাচিত সুবিধাগুলো নিজে বদলাতে পারবেন।' : 'Select any that apply to see suggested features. Only the features you select affect matching.' }}</p>
            @foreach($terms['access_needs'] as $need => $itemNeed)
                <label class="choice"><input type="checkbox" name="needs[]" value="{{ $need }}" @checked(in_array($need, $needs, true))>{{ $itemNeed['label'][$bn ? 1 : 0] }}</label>
            @endforeach
            <a href="#{{ $idPrefix }}-access">{{ $bn ? 'প্রবেশগম্যতার সুবিধা দেখুন' : 'Go to accessibility features' }}</a>
        </fieldset>
    </div>
</details>
