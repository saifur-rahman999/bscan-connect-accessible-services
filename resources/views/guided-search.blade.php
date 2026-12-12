@extends('layout')
@php($bn = $locale === 'bn')
@php($languagePath = '/guided-search')
@php($index = $bn ? 1 : 0)
@section('title', $bn ? 'সহায়তা নিয়ে সেবা খুঁজুন' : 'Guided search')
@push('scripts')
<script src="/guided-search.js" defer></script>
<script src="/area-select.js" defer></script>
@endpush
@section('body')
<div class="guided-page">
    <a class="back-link" href="/{{ $locale }}#services">@include('components.icon', ['name' => 'back']) {{ $bn ? 'সেবার তালিকায় ফিরুন' : 'Back to the directory' }}</a>
    <div class="results-intro guided-intro">
        <ol class="guide-steps" role="list" aria-label="{{ $bn ? 'অনুসন্ধানের ধাপ' : 'Search steps' }}">
            <li @if(!$proposal) aria-current="step" @endif>@include('components.icon', ['name' => $proposal ? 'check' : 'conversation']) {{ $bn ? 'সেবার কথা বলুন' : 'Describe your needs' }}</li>
            <li @if($proposal) aria-current="step" @endif>{{ $bn ? 'তথ্য মিলিয়ে নিন' : 'Review your choices' }}</li>
        </ol>
        <h1>{{ $proposal ? ($bn ? 'অনুসন্ধানের তথ্য মিলিয়ে নিন' : 'Review your search') : ($bn ? 'কী সেবা খুঁজছেন?' : 'What service are you looking for?') }}</h1>
        @if($proposal)
        <p>{{ $bn ? 'সেবার ধরন, এলাকা ও আবশ্যক সুবিধা দেখে প্রয়োজনে বদলে নিন।' : 'Check the service category and area, then review the access features before searching.' }}</p>
        @else
        <p>{{ $bn ? 'নিজের ভাষায় বলুন কী সেবা চান।' : 'Describe what you need in your own words.' }}</p>
        @endif
    </div>

    @if($expiredDraft)
    <p class="notice" role="status">{{ $bn ? 'আগের অনুসন্ধানের সময় শেষ হয়েছে। নতুন করে কী সেবা চান লিখুন।' : 'Your previous search draft expired. Enter a new request to continue.' }}</p>
    @endif
    @if(!$proposal)
    <form class="guided-form staff-form" data-search-progress method="post" action="/{{ $locale }}/guided-search">
        @csrf
        @if($invalidDescription)
        <p class="errors" id="description-error" role="alert">{{ $bn ? 'কী সেবা খুঁজছেন তা ৪০০ অক্ষরের মধ্যে লিখুন।' : 'Describe the service you need in 400 characters or fewer.' }}</p>
        @endif
        <label for="description">{{ $bn ? 'আপনার কী প্রয়োজন?' : 'What do you need?' }}</label>
        <p class="field-hint" id="description-hint">{{ $bn ? 'যেমন, আমি আমার ৬ বছরের অন্ধ মেয়েকে স্কুলে ভর্তি করাতে চাই। ব্যক্তির নাম বা সঠিক ঠিকানা দেওয়ার দরকার নেই।' : 'For example, I’m looking for a school for my six-year-old who is blind. You can leave out names and exact addresses.' }}</p>
        <textarea id="description" name="description" rows="3" maxlength="400" required aria-describedby="description-hint{{ $invalidDescription ? ' description-error' : '' }}" @if($invalidDescription) aria-invalid="true" @endif>{{ $description }}</textarea>
        <div class="guided-actions">
            <button>{{ $bn ? 'এগিয়ে যান' : 'Continue' }} @include('components.icon', ['name' => 'arrow'])</button>
            @include('components.voice-control', ['compactVoice' => false])
        </div>
        @include('components.voice-feedback')
        @include('components.search-progress')
    </form>
    @else
    @if($description !== '')
    <section class="query-review" aria-labelledby="query-review-heading">
        <h2 id="query-review-heading">{{ $bn ? 'আপনার অনুসন্ধান' : 'Your search' }}</h2>
        <p dir="auto">{{ $description }}</p>
        <a href="/{{ $locale }}/guided-search?edit=1">{{ $bn ? 'অনুসন্ধান পরিবর্তন করুন' : 'Edit my search' }}</a>
    </section>
    @endif
    <form class="guided-form staff-form" data-search-progress method="post" action="/{{ $locale }}/search">
        @csrf
        <input type="hidden" name="guided" value="1">
        @if($errors->any())
        <div class="errors" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        @if(!$proposal['category'])
        <p class="notice">{{ $bn ? 'আপনার লেখা থেকে একটি সেবার ধরন শনাক্ত করা যায়নি। তালিকা থেকে বেছে নিন অথবা অন্যভাবে লিখুন।' : 'We could not identify one service category from your request. Select one below or try describing it another way.' }}
        @if(count($proposal['categories'] ?? []) > 1)
            {{ $bn ? 'সম্ভাব্য ধরন' : 'Possible categories' }} · {{ implode(', ', array_map(fn ($key) => $terms['categories'][$key][$index], $proposal['categories'])) }}
        @endif
        </p>
        @endif
        <h2>{{ $bn ? 'সেবার ধরন ও এলাকা মিলিয়ে নিন' : 'Check the service and area' }}</h2>
        <p class="field-hint">{{ $bn ? 'শনাক্ত তথ্য বদলাতে পারেন। এলাকার নাম জানা না থাকলে সব এলাকায় খুঁজুন।' : 'You can change any recognized information. Choose All areas if you do not need a specific location.' }}</p>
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
                @include('components.area-select', ['areaId' => 'guided-area', 'areaLabel' => $proposal['area'] ? ($bn ? 'এলাকা' : 'Area') : ($bn ? 'কোন এলাকায় সেবা খুঁজছেন?' : 'Which area are you looking in?'), 'selectedArea' => $proposal['area'] ?? ''])
            </div>
        </div>
        <details class="advanced-filter" id="guided-topic-field" @if($proposal['category'] === 'training') open @endif>
            <summary>{{ $bn ? 'প্রশিক্ষণের বিষয়' : 'Training topic' }}</summary>
            <label for="guided-topic">{{ $bn ? 'প্রশিক্ষণের বিষয়' : 'Training topic' }}</label>
            <select id="guided-topic" name="topic">
                <option value="">{{ $bn ? 'সব প্রশিক্ষণ' : 'All training topics' }}</option>
                @foreach($topics as $key => $topic)
                <option value="{{ $key }}" @selected($key === $proposal['topic'])>{{ $topic['labels'][$index] }}</option>
                @endforeach
            </select>
        </details>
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

        @include('components.access-checklist', ['idPrefix' => 'guided', 'currentFilters' => ['required' => $proposal['requiredFeatures'] ?? []], 'recommendations' => $proposal['features'], 'explicit' => $proposal['explicitFeatures'] ?? []])
        @include('components.advanced-filters', ['idPrefix' => 'guided', 'currentFilters' => ['age' => $proposal['age'], 'needs' => $proposal['needs'] ?? []]])

        <div class="guided-actions">
            <button>{{ $bn ? 'মিল আছে এমন সেবা দেখুন' : 'View matching services' }} @include('components.icon', ['name' => 'arrow'])</button>
            <a href="/{{ $locale }}/guided-search?start=1">{{ $bn ? 'নতুন করে খুঁজুন' : 'Start over' }}</a>
        </div>
        @include('components.search-progress')
    </form>
    @endif
</div>
@endsection
