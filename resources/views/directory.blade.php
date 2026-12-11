@extends('layout')
@php($bn = $locale === 'bn')
@php($hasFilters = (bool) array_filter($filters))
@section('title', $bn ? 'সেবা খুঁজুন' : 'Find services')
@push('scripts')
<script src="/directory.js" defer></script>
@endpush
@section('body')
@if(!$hasFilters)
<section class="hero" aria-labelledby="directory-title">
    <div class="hero-content">
        <p class="location-tag">@include('components.icon', ['name' => 'pin']) {{ $bn ? 'ঢাকা ও আশপাশ' : 'Dhaka and nearby areas' }}</p>
        <h1 id="directory-title">{{ $bn ? 'আপনার প্রয়োজনের সেবা খুঁজুন' : 'Find services that meet your needs' }}</h1>
        <p class="hero-description">{{ $bn ? 'আপনার উপযোগী সেবা খুঁজুন এবং যাওয়ার আগে সেবাস্থলের প্রবেশগম্যতা দেখে নিন।' : 'Find services for people with disabilities and check what’s accessible before you visit.' }}</p>
        <div class="hero-search">
            <label for="query">{{ $bn ? 'সেবা বা প্রতিষ্ঠানের নাম' : 'Service or organization name' }}</label>
            <div class="search-row">
                <div class="search-control">@include('components.icon', ['name' => 'search'])
                    <input id="query" type="search" form="directory-search" name="query" maxlength="160" value="{{ old('query', '') }}" placeholder="{{ $bn ? 'যেমন, প্রশিক্ষণ বা কোনো প্রতিষ্ঠানের নাম' : 'Try a course, clinic or organization' }}">
                </div>
                <button type="submit" form="directory-search">{{ $bn ? 'খুঁজুন' : 'Search' }} @include('components.icon', ['name' => 'arrow'])</button>
            </div>
            <a class="guided-link hero-guide" href="/{{ $locale }}/guided-search">
                <span class="guide-icon">@include('components.icon', ['name' => 'conversation'])</span>
                <span>{{ $bn ? 'কী সেবা চান, নিজের ভাষায় বলুন' : 'Describe what you need' }}</span>
                @include('components.icon', ['name' => 'arrow'])
            </a>
        </div>
    </div>
    <figure class="hero-media">
        <img src="/images/dhaka-community.webp" alt="" width="1200" height="800" fetchpriority="high">
    </figure>
</section>
@else
<section class="results-intro results-masthead" aria-labelledby="directory-title">
    <div>
        <p class="location-tag">@include('components.icon', ['name' => 'pin']) {{ filled($filters['area'] ?? null) ? $filters['area'] : ($bn ? 'ঢাকা ও আশপাশ' : 'Dhaka and nearby areas') }}</p>
        <h1 id="directory-title">{{ $bn ? 'সেবা অনুসন্ধানের ফল' : 'Service search results' }}</h1>
    </div>
    <a class="button-link secondary" href="/{{ $locale }}/guided-search">@include('components.icon', ['name' => 'conversation']) {{ $bn ? 'কী সেবা চান, নিজের ভাষায় বলুন' : 'Describe what you need' }}</a>
</section>
@endif

<section class="categories-section {{ $hasFilters ? 'categories-compact' : '' }}" id="categories" aria-labelledby="category-heading">
    <h2 id="category-heading">{{ $bn ? 'ধরন অনুযায়ী সেবা দেখুন' : 'Browse by service category' }}</h2>
    <form class="category-grid" action="/{{ $locale }}/category" method="post">
        @csrf
        @foreach($terms['categories'] as $key => $names)
        <button type="submit" value="{{ $key }}" name="category" data-category="{{ $key }}" class="category-card" @if(($filters['category'] ?? null) === $key) aria-current="true" @endif>
            <span class="category-icon">@include('components.icon', ['name' => $key])</span>
            <span>{{ $names[$bn ? 1 : 0] }}</span>
        </button>
        @endforeach
    </form>
    @if(($filters['category'] ?? null) === 'entertainment' || filled($filters['subcategory'] ?? null))
        <form class="entertainment-nav" method="post" action="/{{ $locale }}/category" aria-label="{{ $bn ? 'বিনোদনের ধরন' : 'Entertainment subcategories' }}">
            @csrf
            <input type="hidden" name="category" value="entertainment">
            <button name="subcategory" value="" @if(blank($filters['subcategory'] ?? null)) aria-current="true" @endif>{{ $bn ? 'সব ধরনের বিনোদন' : 'All entertainment' }}</button>
            @foreach($terms['entertainment'] as $key => $labels)
            <button name="subcategory" value="{{ $key }}" @if(($filters['subcategory'] ?? null) === $key) aria-current="true" @endif>{{ $labels[$bn ? 1 : 0] }}</button>
            @endforeach
        </form>
    @endif
</section>

@if($errors->any())
<div role="alert" class="errors">
    <h2>{{ $bn ? 'অনুসন্ধানের তথ্য যাচাই করুন' : 'Check your search choices' }}</h2>
    <ul>@foreach($errors->all() as $error)<li lang="en">{{ $error }}</li>@endforeach</ul>
</div>
@endif

<div class="directory-grid" id="services">
    <aside class="filters-panel" aria-label="{{ $bn ? 'অনুসন্ধানের ফিল্টার' : 'Search filters' }}">
        <details id="filters" open>
            <summary><span class="panel-icon">@include('components.icon', ['name' => 'filter'])</span> {{ $bn ? 'সেবা বাছাই করুন' : 'Filter services' }} <span class="filter-toggle-indicator" aria-hidden="true"></span></summary>
            <div class="filters-body">
                <form id="directory-search" method="post" action="/{{ $locale }}/search">
                    @csrf
                    @if($hasFilters)
                    <label for="query">{{ $bn ? 'সেবা বা প্রতিষ্ঠানের নাম' : 'Service or organization name' }}</label>
                    <input id="query" type="search" name="query" maxlength="160" value="{{ old('query', $filters['query'] ?? '') }}">
                    @endif
                    <label for="service-category">{{ $bn ? 'সেবার ধরন' : 'Service category' }}</label>
                    <select id="service-category" name="category">
                        <option value="">{{ $bn ? 'সব ধরনের সেবা' : 'All categories' }}</option>
                        @foreach($terms['categories'] as $key => $names)
                            @if($key === 'entertainment')
                            <optgroup label="{{ $names[$bn ? 1 : 0] }}">
                                <option value="entertainment" @selected(($filters['category'] ?? '') === 'entertainment' && blank($filters['subcategory'] ?? null))>{{ $bn ? 'সব ধরনের বিনোদন' : 'All entertainment' }}</option>
                                @foreach($terms['entertainment'] as $subcategory => $labels)
                                <option value="entertainment:{{ $subcategory }}" @selected(($filters['subcategory'] ?? '') === $subcategory)>{{ $labels[$bn ? 1 : 0] }}</option>
                                @endforeach
                            </optgroup>
                            @else
                            <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $names[$bn ? 1 : 0] }}</option>
                            @endif
                        @endforeach
                    </select>
                    <label for="service-area">{{ $bn ? 'এলাকা' : 'Area' }}</label>
                    <select id="service-area" name="area">
                        <option value="">{{ $bn ? 'সব এলাকা' : 'All areas' }}</option>
                        @foreach($areas as $area)<option @selected(($filters['area'] ?? '') === $area)>{{ $area }}</option>@endforeach
                    </select>
                    @if(filled($filters['topic'] ?? null))
                    <label for="directory-topic">{{ $bn ? 'প্রশিক্ষণের বিষয়' : 'Training topic' }}</label>
                    <select id="directory-topic" name="topic">
                        <option value="">{{ $bn ? 'সব প্রশিক্ষণ' : 'All training topics' }}</option>
                        @foreach($topics as $key => $topic)
                        <option value="{{ $key }}" @selected($key === $filters['topic'])>{{ $topic['labels'][$bn ? 1 : 0] }}</option>
                        @endforeach
                    </select>
                    @endif
                    @include('components.access-priorities', ['idPrefix' => 'directory', 'currentFilters' => $filters, 'recommendations' => $suggested])
                    <details class="advanced-filter" @if(!empty($filters['needs']) || !empty($filters['min_score']) || filled($filters['age'] ?? null)) open @endif>
                        <summary>{{ $bn ? 'আরও ফিল্টার' : 'More filters' }}</summary>
                        <label for="directory-age">{{ $bn ? 'যিনি সেবা নেবেন তাঁর বয়স (ঐচ্ছিক)' : 'Age of the person using the service (optional)' }}</label>
                        @php($ageInput = old('age', $filters['age'] ?? ''))
                        <input id="directory-age" name="age" inputmode="numeric" pattern="[0-9০-৯]{1,3}" maxlength="3" value="{{ is_scalar($ageInput) ? $ageInput : '' }}">
                        <label for="min-score">{{ $bn ? 'সর্বনিম্ন রেটিং' : 'Minimum rating' }}</label>
                        <select name="min_score" id="min-score">
                            <option value="">{{ $bn ? 'যেকোনো' : 'Any' }}</option>
                            @foreach(range(6, 10) as $score)
                            <option value="{{ $score }}" @selected((string) ($filters['min_score'] ?? '') === (string) $score)>{{ $score / 2 }} / 5</option>
                            @endforeach
                        </select>
                        <fieldset class="choice-group">
                            <legend>{{ $bn ? 'প্রয়োজনের ধরন (ঐচ্ছিক)' : 'Access needs (optional)' }}</legend>
                            @foreach($terms['access_needs'] as $need => $itemNeed)
                            <label class="choice"><input type="checkbox" name="needs[]" value="{{ $need }}" @checked(in_array($need, $filters['needs'] ?? [], true))>{{ $itemNeed['label'][$bn ? 1 : 0] }}</label>
                            @endforeach
                            <p class="field-hint">{{ $bn ? 'অনুসন্ধান করলে সম্ভাব্য সুবিধার পরামর্শ দেখাবে।' : 'Search to see feature suggestions, then choose what you need.' }}</p>
                        </fieldset>
                    </details>
                    <button class="apply-filters">{{ $bn ? 'সেবা খুঁজুন' : 'Find services' }} @include('components.icon', ['name' => 'arrow'])</button>
                </form>
            </div>
        </details>
    </aside>

    <section class="results" aria-labelledby="results-heading">
        <div class="results-header">
            <h2 id="results-heading">{{ $bn ? 'সেবাসমূহ' : 'Services' }}</h2>
            <p class="result-count">{{ $bn ? 'মোট '.$results->total().'টি সেবা' : $results->total().' '.($results->total() === 1 ? 'service' : 'services') }}</p>
        </div>
        @if($hasFilters)@include('components.applied-filters')@endif
        <div class="results-list">
            @forelse($results as $item)
            @include('components.result-card')
            @empty
            <div class="empty-state">
                <span class="category-icon">@include('components.icon', ['name' => 'search'])</span>
                <p>{{ $bn ? 'এই পছন্দ অনুযায়ী কোনো প্রকাশিত সেবা পাওয়া যায়নি।' : 'No published services match these choices.' }}</p>
                @if(filled($filters['topic'] ?? null))
                <p>{{ $bn ? 'অন্য এলাকায় খুঁজুন অথবা ফিল্টার থেকে সব প্রশিক্ষণ বেছে নিন।' : 'Try another area or choose All training topics in the filters.' }}</p>
                @elseif($hasFilters)<p>{{ $bn ? 'আবশ্যক সুবিধা রেখে এলাকা বা সেবার ধরন বদলে আবার খুঁজুন।' : 'Try changing the area or category while keeping the access features you need.' }}</p>@endif
            </div>
            @endforelse
        </div>
        @include('components.pagination', ['entries' => $results])
    </section>
</div>
@endsection
