@extends('layout')
@php($bn = $locale === 'bn')
@php($languagePath = '/guided-search')
@php($index = $bn ? 1 : 0)
@section('title', $bn ? 'সহায়তা নিয়ে সেবা খুঁজুন' : 'Guided search')
@push('scripts')
<script src="/guided-search.js" defer></script>
@endpush
@section('body')
<div class="guided-page">
    <a class="back-link" href="/{{ $locale }}">@include('components.icon', ['name' => 'back']) {{ $bn ? 'সেবার তালিকায় ফিরুন' : 'Back to the directory' }}</a>
    <div class="results-intro guided-intro">
        <ol class="guide-steps" role="list" aria-label="{{ $bn ? 'অনুসন্ধানের ধাপ' : 'Search steps' }}">
            <li @if(!$proposal) aria-current="step" @endif>@include('components.icon', ['name' => $proposal ? 'check' : 'conversation']) {{ $bn ? 'সেবার কথা বলুন' : 'Describe your needs' }}</li>
            <li @if($proposal) aria-current="step" @endif>{{ $bn ? 'তথ্য মিলিয়ে নিন' : 'Review your choices' }}</li>
        </ol>
        <h1>{{ $proposal ? ($bn ? 'অনুসন্ধানের তথ্য মিলিয়ে নিন' : 'Review your search') : ($bn ? 'কী সেবা খুঁজছেন?' : 'What service are you looking for?') }}</h1>
        @if($proposal)
        <p>{{ $bn ? 'সেবার ধরন, এলাকা ও আবশ্যক সুবিধা দেখে প্রয়োজনে বদলে নিন।' : 'Check the service category and area, then choose any access features you must have.' }}</p>
        @else
        <p>{{ $bn ? 'নিজের ভাষায় বলুন কী সেবা চান।' : 'Describe what you need in your own words.' }}</p>
        @endif
    </div>

    @if(!$proposal)
    <form class="guided-form staff-form" method="post" action="/{{ $locale }}/guided-search">
        @csrf
        @if($invalidDescription)
        <p class="errors" role="alert">{{ $bn ? 'কী সেবা খুঁজছেন তা ৪০০ অক্ষরের মধ্যে লিখুন।' : 'Describe the service you need in 400 characters or fewer.' }}</p>
        @endif
        <label for="description">{{ $bn ? 'আপনার কী প্রয়োজন?' : 'What do you need?' }}</label>
        <p class="field-hint" id="description-hint">{{ $bn ? 'যেমন, আমি আমার ৬ বছরের অন্ধ মেয়েকে স্কুলে ভর্তি করাতে চাই। ব্যক্তির নাম বা সঠিক ঠিকানা দেওয়ার দরকার নেই।' : 'For example, I’m looking for a school for my six-year-old who is blind. You can leave out names and exact addresses.' }}</p>
        <textarea id="description" name="description" rows="3" maxlength="400" required aria-describedby="description-hint" @if($invalidDescription) aria-invalid="true" @endif></textarea>
        <div class="guided-actions">
            <button>{{ $bn ? 'এগিয়ে যান' : 'Continue' }} @include('components.icon', ['name' => 'arrow'])</button>
            <button type="button" class="secondary" id="speak" hidden aria-describedby="speech-privacy"
                data-language="{{ $bn ? 'bn-BD' : 'en-US' }}"
                data-start="{{ $bn ? 'কথা বলুন' : 'Speak' }}"
                data-stop="{{ $bn ? 'মাইক্রোফোন বন্ধ করুন' : 'Stop listening' }}"
                data-wait="{{ $bn ? 'মাইক্রোফোন চালু হচ্ছে…' : 'Starting the microphone…' }}"
                data-listening="{{ $bn ? 'শোনা হচ্ছে…' : 'Listening…' }}"
                data-processing="{{ $bn ? 'কথা লেখায় রূপান্তর হচ্ছে…' : 'Transcribing…' }}"
                data-complete="{{ $bn ? 'লেখাটি দেখে প্রয়োজনে সম্পাদনা করুন।' : 'Review or edit the transcript before continuing.' }}"
                data-denied="{{ $bn ? 'মাইক্রোফোনের অনুমতি পাওয়া যায়নি। লিখে অনুসন্ধান চালাতে পারেন।' : 'Microphone access was denied. You can continue by typing.' }}"
                data-failed="{{ $bn ? 'কথা থেকে লেখা পাওয়া যায়নি। আবার চেষ্টা করুন বা লিখুন।' : 'Speech could not be transcribed. Try again or type your request.' }}">
                @include('components.icon', ['name' => 'microphone']) <span>{{ $bn ? 'কথা বলুন' : 'Speak' }}</span>
            </button>
        </div>
        <p id="speech-privacy" class="field-hint voice-message" hidden>{{ $bn ? 'কথা থেকে লেখা তৈরির জন্য ব্রাউজার তার সেবা প্রদানকারীর কাছে অডিও পাঠাতে পারে।' : 'Your browser may send audio to its speech recognition provider.' }}</p>
        <p class="field-hint voice-status" id="speech-status" role="status"></p>
    </form>
    @else
    @php($selectedFeatures = is_array(old('required')) ? old('required') : [])
    <form class="guided-form staff-form" method="post" action="/{{ $locale }}/search">
        @csrf
        <input type="hidden" name="guided" value="1">
        @if($errors->any())
        <div class="errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <div class="guide-fields">
            <div>
                <label for="guided-category">{{ $proposal['category'] ? ($bn ? 'সেবার ধরন' : 'Service category') : ($bn ? 'কোন ধরনের সেবা খুঁজছেন?' : 'What kind of service do you need?') }}</label>
                <select id="guided-category" name="category" required>
                    <option value="">{{ $bn ? 'সেবার ধরন বেছে নিন' : 'Choose a service category' }}</option>
                    @foreach($terms['categories'] as $key => $labels)
                    <option value="{{ $key }}" @selected($key === $proposal['category'])>{{ $labels[$index] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="guided-area">{{ $proposal['area'] ? ($bn ? 'এলাকা' : 'Area') : ($bn ? 'কোন এলাকায় সেবা খুঁজছেন?' : 'Which area are you looking in?') }}</label>
                <select id="guided-area" name="area">
                    <option value="">{{ $bn ? 'সব এলাকা' : 'All areas' }}</option>
                    @foreach($areas as $area)
                    <option value="{{ $area }}" @selected($area === $proposal['area'])>{{ $area }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <label for="guided-age">{{ $bn ? 'যিনি সেবা নেবেন তাঁর বয়স (ঐচ্ছিক)' : 'Age of the person using the service (optional)' }}</label>
        <input id="guided-age" name="age" inputmode="numeric" pattern="[0-9০-৯]{1,3}" maxlength="3" value="{{ $proposal['age'] }}" aria-describedby="guided-age-hint" @if($errors->has('age')) aria-invalid="true" @endif>
        <p class="field-hint age-note" id="guided-age-hint">{{ $bn ? 'পূর্ণ বছরে লিখুন, ০ থেকে ১২০।' : 'Enter whole years, from 0 to 120.' }}</p>

        <details class="advanced-filter" id="guided-subcategories" @if($proposal['category'] === 'entertainment') open @endif>
            <summary>{{ $bn ? 'বিনোদনের ধরন' : 'Entertainment subcategory' }}</summary>
            <label for="guided-subcategory">{{ $bn ? 'বিনোদনের ধরন (ঐচ্ছিক)' : 'Entertainment subcategory (optional)' }}</label>
            <select id="guided-subcategory" name="subcategory">
                <option value="">{{ $bn ? 'সব ধরনের বিনোদন' : 'All entertainment' }}</option>
                @foreach($terms['entertainment'] as $key => $labels)
                <option value="{{ $key }}" @selected($key === $proposal['subcategory'])>{{ $labels[$index] }}</option>
                @endforeach
            </select>
        </details>

        <fieldset class="choice-group guided-choices">
            <legend>{{ $bn ? 'কোন সুবিধাগুলো অবশ্যই থাকতে হবে?' : 'Which access features are essential?' }}</legend>
            <p class="field-hint">{{ $bn ? 'যেগুলো বেছে নেবেন, শুধু সেগুলো নিশ্চিত করা সেবা দেখানো হবে। চাইলে কিছু না বেছেও এগোতে পারেন।' : 'Select any features you must have. You can leave every box unchecked.' }}</p>
            <div class="guide-feature-grid">
                @foreach(array_unique([...$proposal['features'], ...array_keys($terms['features'])]) as $key)
                <label class="choice">
                    <input type="checkbox" name="required[]" value="{{ $key }}" @checked(in_array($key, $selectedFeatures, true))>
                    <span>{{ $terms['features'][$key][$index] }}
                        @if(in_array($key, $proposal['features'], true))<small class="suggested">{{ $bn ? 'প্রস্তাবিত' : 'Suggested' }}</small>@endif
                    </span>
                </label>
                @endforeach
            </div>
        </fieldset>

        <div class="guided-actions">
            <button>{{ $bn ? 'সেবা দেখুন' : 'Show services' }} @include('components.icon', ['name' => 'arrow'])</button>
            <a href="/{{ $locale }}/guided-search">{{ $bn ? 'নতুন করে খুঁজুন' : 'Start over' }}</a>
        </div>
    </form>
    @endif
</div>
@endsection
