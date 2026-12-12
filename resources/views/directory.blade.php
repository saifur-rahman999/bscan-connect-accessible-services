@extends('layout')
@php
$bn = $locale === 'bn';
$hasFilters = (bool) array_filter($filters, fn ($value) => filled($value));
$activeCount = array_sum(array_map(fn ($value) => is_array($value) ? count($value) : (int) filled($value), $filters));
$formCategory = old('category', $filters['category'] ?? '');
$formSubcategory = old('subcategory', $filters['subcategory'] ?? '');
$formTopic = old('topic', $filters['topic'] ?? '');
$formArea = old('area', $filters['area'] ?? '');
@endphp
@section('title', $bn ? 'সেবা খুঁজুন' : 'Find services')
@push('scripts')
<script src="/directory.js" defer></script>
@if(!$hasFilters)<script src="/guided-search.js" defer></script>@endif
<script src="/area-select.js" defer></script>
@endpush
@section('body')
@if(session('account_deleted'))<p class="notice" role="status">{{ trans('accounts.deleted', [], $locale) }}</p>@endif
@if(!$hasFilters)
<section class="hero" aria-labelledby="directory-title">
    <div class="hero-content">
        <p class="location-tag">@include('components.icon', ['name' => 'pin']) {{ $bn ? 'ঢাকা ও আশপাশ' : 'Dhaka and nearby areas' }}</p>
        <h1 id="directory-title">{{ $bn ? 'আপনার প্রয়োজনের সেবা খুঁজুন' : 'Find services that meet your needs' }}</h1>
        <p class="hero-description">{{ $bn ? 'আপনার উপযোগী সেবা খুঁজুন এবং যাওয়ার আগে সেবাস্থলের প্রবেশগম্যতা দেখে নিন।' : 'Find services for people with disabilities and check what’s accessible before you visit.' }}</p>
        <form class="hero-search" data-search-progress method="post" action="/{{ $locale }}/guided-search">
            @csrf
            <label for="description">{{ $bn ? 'কী সেবা চান, নিজের ভাষায় বলুন' : 'Describe the service you need' }}</label>
            <div class="search-row">
                <div class="search-control">@include('components.icon', ['name' => 'search'])
                    <input id="description" type="search" name="description" maxlength="400" required
                        placeholder="{{ $bn ? 'যেমন, ফিজিওথেরাপি' : 'For example, physiotherapy' }}">
                    <button type="button" class="text-button clear-query" data-clear-query aria-label="{{ $bn ? 'অনুসন্ধানের লেখা মুছুন' : 'Clear search text' }}" hidden>×</button>
                    @include('components.voice-control', ['compactVoice' => true])
                </div>
                <button type="submit">{{ $bn ? 'খুঁজুন' : 'Search' }} @include('components.icon', ['name' => 'arrow'])</button>
            </div>
            @include('components.voice-feedback')
            @include('components.search-progress')
        </form>
        <form class="quick-search" method="post" action="/{{ $locale }}/guided-search" aria-label="{{ $bn ? 'অনুসন্ধানের উদাহরণ' : 'Suggested searches' }}">
            @csrf
            @foreach([['Physiotherapy', 'ফিজিওথেরাপি'], ['Computer training', 'কম্পিউটার প্রশিক্ষণ'], ['School admission', 'স্কুলে ভর্তি'], ['Legal aid', 'আইনি সহায়তা']] as $example)
                <button name="description" value="{{ $example[$bn ? 1 : 0] }}">{{ $example[$bn ? 1 : 0] }}</button>
            @endforeach
        </form>
    </div>
    <figure class="hero-media">
        <img src="/images/dhaka-community.webp" alt="" width="1200" height="800" fetchpriority="high">
    </figure>
</section>
@else
<section class="results-intro results-masthead" aria-labelledby="directory-title">
    <div>
        <p class="location-tag">@include('components.icon', ['name' => 'pin']) {{ filled($filters['area'] ?? null) ? $areas->label($filters['area'], $locale) : ($bn ? 'ঢাকা ও আশপাশ' : 'Dhaka and nearby areas') }}</p>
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
        <button type="submit" value="{{ $key }}" name="category" data-category="{{ $key }}" class="category-card" aria-label="{{ $names[$bn ? 1 : 0] }}" aria-describedby="category-count-{{ $key }}" @if(($filters['category'] ?? null) === $key) aria-current="true" @endif>
            <span class="category-icon">@include('components.icon', ['name' => $key])</span>
            <span class="category-name">{{ $names[$bn ? 1 : 0] }}</span>
            <span class="category-count" id="category-count-{{ $key }}">{{ $bn ? \App\Support\SearchText::banglaDigits($categoryCounts[$key] ?? 0).'টি সেবা' : (int) ($categoryCounts[$key] ?? 0).' '.((int) ($categoryCounts[$key] ?? 0) === 1 ? 'service' : 'services') }}</span>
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
    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif

<div class="directory-section" id="services">
<button class="secondary mobile-filter-toggle" type="button" id="open-filters" aria-haspopup="dialog" aria-controls="mobile-filters" hidden>
    @include('components.icon', ['name' => 'filter']) {{ $bn ? 'ফিল্টার' : 'Filters' }} @if($activeCount) ({{ $activeCount }}) @endif
</button>
<dialog id="mobile-filters" class="filter-dialog" aria-labelledby="mobile-filter-title">
    <div class="filter-dialog-header">
        <h2 id="mobile-filter-title">{{ $bn ? 'ফিল্টার' : 'Filters' }}</h2>
        <button id="close-filters" type="button" class="secondary">{{ $bn ? 'বন্ধ করুন' : 'Close' }}</button>
    </div>
</dialog>
<div class="directory-grid">
    <aside class="filters-panel" aria-label="{{ $bn ? 'অনুসন্ধানের ফিল্টার' : 'Search filters' }}">
        <details id="filters" open>
            <summary><span class="panel-icon">@include('components.icon', ['name' => 'filter'])</span> {{ $bn ? 'সেবা বাছাই করুন' : 'Filter services' }} <span class="filter-toggle-indicator" aria-hidden="true"></span></summary>
            <div class="filters-body">
                <form class="filter-reset" method="post" action="/{{ $locale }}/clear">
                    @csrf
                    <button class="text-button">{{ $bn ? 'ফিল্টার মুছুন' : 'Reset filters' }}</button>
                </form>
                <form id="directory-search" data-search-progress method="post" action="/{{ $locale }}/search">
                    @csrf
                    @if($sort)<input type="hidden" name="sort" value="{{ $sort }}">@endif
                    <label for="query">{{ $bn ? 'সেবা বা প্রতিষ্ঠানের নাম' : 'Service or organization name' }}</label>
                    <input id="query" type="search" name="query" maxlength="160" value="{{ is_scalar(old('query')) ? old('query') : ($filters['query'] ?? '') }}" aria-describedby="query-hint">
                    <p class="field-hint name-search-hint" id="query-hint">{{ $bn ? 'কোনো সেবা বা প্রতিষ্ঠানের নাম জানা থাকলে এখানে লিখুন।' : 'Use this field if you know the service or provider name.' }}</p>
                    <label for="service-category">{{ $bn ? 'সেবার ধরন' : 'Service category' }}</label>
                    <select id="service-category" name="category">
                        <option value="">{{ $bn ? 'সব ধরনের সেবা' : 'All categories' }}</option>
                        @foreach($terms['categories'] as $key => $names)
                            @if($key === 'entertainment')
                            <optgroup label="{{ $names[$bn ? 1 : 0] }}">
                                <option value="entertainment" @selected($formCategory === 'entertainment' && blank($formSubcategory))>{{ $bn ? 'সব ধরনের বিনোদন' : 'All entertainment' }}</option>
                                @foreach($terms['entertainment'] as $subcategory => $labels)
                                <option value="entertainment:{{ $subcategory }}" @selected($formSubcategory === $subcategory)>{{ $labels[$bn ? 1 : 0] }}</option>
                                @endforeach
                            </optgroup>
                            @else
                            <option value="{{ $key }}" @selected($formCategory === $key)>{{ $names[$bn ? 1 : 0] }}</option>
                            @endif
                        @endforeach
                    </select>
                    @include('components.area-select', ['areaId' => 'service-area', 'areaLabel' => $bn ? 'এলাকা' : 'Area', 'selectedArea' => is_string($formArea) ? $formArea : ''])
                    <details class="advanced-filter training-topic" @if(filled($formTopic)) open @endif>
                    <summary>{{ $bn ? 'প্রশিক্ষণের বিষয়' : 'Training topic' }}</summary>
                    <label for="directory-topic">{{ $bn ? 'প্রশিক্ষণের বিষয়' : 'Training topic' }}</label>
                    <select id="directory-topic" name="topic">
                        <option value="">{{ $bn ? 'সব প্রশিক্ষণ' : 'All training topics' }}</option>
                        @foreach($topics as $key => $topic)
                        <option value="{{ $key }}" @selected($key === $formTopic)>{{ $topic['labels'][$bn ? 1 : 0] }}</option>
                        @endforeach
                    </select>
                    </details>
                    @include('components.access-checklist', ['idPrefix' => 'directory', 'currentFilters' => $filters, 'recommendations' => $suggested])
                    <label class="choice"><input type="checkbox" name="verified" value="1" @checked(old('use_access_checklist') ? (bool) old('verified') : !empty($filters['verified']))>{{ $bn ? 'বি-স্ক্যান যাচাইকৃত তালিকা' : 'Verified by B-SCAN' }}</label>
                    @include('components.advanced-filters', ['idPrefix' => 'directory', 'currentFilters' => $filters])
                    <button class="apply-filters">{{ $bn ? 'সেবা খুঁজুন' : 'Find services' }} @include('components.icon', ['name' => 'arrow'])</button>
                    @include('components.search-progress')
                </form>
            </div>
        </details>
    </aside>

    <section class="results" aria-labelledby="results-heading">
        <div class="results-header">
            <h2 id="results-heading">{{ $bn ? 'সেবাসমূহ' : 'Services' }}</h2>
            <p class="result-count">{{ $bn ? 'মোট '.\App\Support\SearchText::banglaDigits($results->total()).'টি সেবা' : $results->total().' '.($results->total() === 1 ? 'service found' : 'services found') }}</p>
            <div class="results-toolbar">
                <form action="/{{ $locale }}#services" method="get" class="sort-form">
                    <label for="sort-results">{{ $bn ? 'সাজানোর ক্রম' : 'Sort by' }}</label>
                    <select name="sort" id="sort-results">
                        <option value="">{{ $bn ? 'সবচেয়ে ভালো মিল' : 'Best match' }}</option>
                        <option value="rating" @selected($sort === 'rating')>{{ $bn ? 'সর্বোচ্চ প্রবেশগম্যতা রেটিং' : 'Highest accessibility rating' }}</option>
                        <option value="verified" @selected($sort === 'verified')>{{ $bn ? 'সম্প্রতি যাচাইকৃত' : 'Most recently verified' }}</option>
                        <option value="title" @selected($sort === 'title')>{{ $bn ? 'নাম অনুযায়ী' : 'Service name' }}</option>
                    </select>
                    <button class="secondary">{{ $bn ? 'সাজান' : 'Sort' }}</button>
                </form>
                <button type="button" class="secondary" data-result-view hidden data-list-label="{{ $bn ? 'তালিকা দেখুন' : 'List view' }}" data-grid-label="{{ $bn ? 'গ্রিড দেখুন' : 'Grid view' }}">{{ $bn ? 'তালিকা দেখুন' : 'List view' }}</button>
            </div>
        </div>
        @if($hasFilters)@include('components.applied-filters')@endif
        <div class="results-list" id="directory-results">
            @forelse($results as $item)
            @include('components.result-card', ['directoryCard' => true])
            @empty
            <div class="empty-state">
                <span class="category-icon">@include('components.icon', ['name' => 'search'])</span>
                <h3>{{ $bn ? 'মিল আছে এমন সেবা পাওয়া যায়নি' : 'No matching services found' }}</h3>
                <p>{{ $bn ? 'এই পছন্দ অনুযায়ী কোনো প্রকাশিত সেবা পাওয়া যায়নি।' : 'No published services match these choices.' }}</p>
                @if(filled($filters['topic'] ?? null))
                <p>{{ $bn ? 'অন্য এলাকায় খুঁজুন অথবা ফিল্টার থেকে সব প্রশিক্ষণ বেছে নিন।' : 'Try another area or choose All training topics in the filters.' }}</p>
                @elseif($hasFilters)<p>{{ $bn ? 'আবশ্যক সুবিধা রেখে এলাকা বা সেবার ধরন বদলে আবার খুঁজুন।' : 'Try changing the area or category while keeping the access features you need.' }}</p>@endif
                <div class="empty-actions">
                    <a href="/{{ $locale }}/guided-search">{{ $bn ? 'অনুসন্ধান বদলান' : 'Edit your search' }}</a>
                    <a href="/{{ $locale }}/home">{{ $bn ? 'সব সেবা দেখুন' : 'Browse all services' }}</a>
                </div>
            </div>
            @endforelse
        </div>
        @include('components.pagination', ['entries' => $results])
    </section>
</div>
</div>
@endsection
