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
        <p class="hero-description">{{ $bn ? 'প্রবেশগম্যতার তথ্য দেখে আপনার উপযোগী সেবা ও সেবাস্থল বেছে নিন।' : 'Explore services for people with disabilities and check the accessibility of each location before you visit.' }}</p>
        <div class="hero-search">
            <label for="query">{{ $bn ? 'সেবা বা প্রতিষ্ঠানের নাম' : 'Service or organization name' }}</label>
            <div class="search-row">
                <div class="search-control">@include('components.icon', ['name' => 'search'])
                    <input id="query" type="search" form="directory-search" name="query" maxlength="160" value="{{ old('query', '') }}" placeholder="{{ $bn ? 'যেমন, প্রশিক্ষণ বা কোনো প্রতিষ্ঠানের নাম' : 'Try a course, clinic or organization' }}">
                </div>
                <button type="submit" form="directory-search">{{ $bn ? 'খুঁজুন' : 'Search' }} @include('components.icon', ['name' => 'arrow'])</button>
            </div>
            <a class="guided-link" href="/{{ $locale }}/guided-search">{{ $bn ? 'কী সেবা চান, নিজের ভাষায় বলুন' : 'Describe what you need' }}</a>
        </div>
    </div>
    <figure class="hero-media">
        <img src="/images/dhaka-community.webp" alt="" width="1200" height="800" fetchpriority="high">
    </figure>
</section>
@else
<section class="results-intro" aria-labelledby="directory-title">
    <p class="location-tag">@include('components.icon', ['name' => 'pin']) {{ filled($filters['area'] ?? null) ? $filters['area'] : ($bn ? 'ঢাকা ও আশপাশ' : 'Dhaka and nearby areas') }}</p>
    <h1 id="directory-title">{{ $bn ? 'সেবা অনুসন্ধানের ফল' : 'Service search results' }}</h1>
    @if(filled($filters['query'] ?? null))<p>{{ $bn ? 'খোঁজা হয়েছে' : 'Search term' }} <strong>{{ $filters['query'] }}</strong></p>@endif
    @if(filled($filters['age'] ?? null))<p>{{ $bn ? 'বয়স অনুযায়ী অনুসন্ধান' : 'Age searched' }} <strong>{{ $filters['age'] }}</strong></p>@endif
    <a class="guided-link" href="/{{ $locale }}/guided-search">{{ $bn ? 'কী সেবা চান, নিজের ভাষায় বলুন' : 'Describe what you need' }}</a>
</section>
@endif

<section class="categories-section" id="categories" aria-labelledby="category-heading">
    <h2 id="category-heading">{{ $bn ? 'ধরন অনুযায়ী সেবা দেখুন' : 'Browse by service category' }}</h2>
    <form class="category-grid" action="/{{ $locale }}/category" method="post">
        @csrf
        @foreach($terms['categories'] as $key => $names)
        <button type="submit" value="{{ $key }}" name="category" class="category-card" @if(($filters['category'] ?? null) === $key) aria-current="true" @endif>
            <span class="category-icon">@include('components.icon', ['name' => $key])</span>
            <span>{{ $names[$bn ? 1 : 0] }}</span>
        </button>
        @endforeach
    </form>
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
            <summary>@include('components.icon', ['name' => 'filter']) {{ $bn ? 'সেবা বাছাই করুন' : 'Filter services' }}</summary>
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
                        <option value="{{ $key }}" @selected(($filters['category'] ?? '') === $key)>{{ $names[$bn ? 1 : 0] }}</option>
                        @endforeach
                    </select>
                    <label for="service-area">{{ $bn ? 'এলাকা' : 'Area' }}</label>
                    <select id="service-area" name="area">
                        <option value="">{{ $bn ? 'সব এলাকা' : 'All areas' }}</option>
                        @foreach($areas as $area)<option @selected(($filters['area'] ?? '') === $area)>{{ $area }}</option>@endforeach
                    </select>
                    <fieldset class="choice-group">
                        <legend>{{ $bn ? 'আবশ্যক সুবিধা' : 'Required access features' }}</legend>
                        @foreach($terms['features'] as $key => $names)
                        <label class="choice"><input name="required[]" type="checkbox" value="{{ $key }}" @checked(in_array($key, $filters['required'] ?? [], true))>{{ $names[$bn ? 1 : 0] }}</label>
                        @endforeach
                    </fieldset>
                    <details class="advanced-filter" @if(!empty($filters['needs']) || !empty($filters['preferred']) || !empty($filters['min_score']) || !empty($filters['subcategory']) || filled($filters['age'] ?? null) || ($filters['category'] ?? null) === 'entertainment') open @endif>
                        <summary>{{ $bn ? 'আরও ফিল্টার' : 'More filters' }}</summary>
                        <label for="directory-age">{{ $bn ? 'যিনি সেবা নেবেন তাঁর বয়স (ঐচ্ছিক)' : 'Age of the person using the service (optional)' }}</label>
                        @php($ageInput = old('age', $filters['age'] ?? ''))
                        <input id="directory-age" name="age" inputmode="numeric" pattern="[0-9০-৯]{1,3}" maxlength="3" value="{{ is_scalar($ageInput) ? $ageInput : '' }}">
                        <label for="subcategory">{{ $bn ? 'বিনোদনের ধরন' : 'Entertainment subcategory' }}</label>
                        <select id="subcategory" name="subcategory">
                            <option value="">{{ $bn ? 'সব' : 'All' }}</option>
                            @foreach($terms['entertainment'] as $key => $names)
                            <option value="{{ $key }}" @selected(($filters['subcategory'] ?? '') === $key)>{{ $names[$bn ? 1 : 0] }}</option>
                            @endforeach
                        </select>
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
                        @if($suggested)
                        <p class="feature-caption">{{ $bn ? 'আপনার জন্য প্রস্তাবিত সুবিধা' : 'Suggested features' }}</p>
                        <ul>@foreach($suggested as $name)<li>{{ $terms['features'][$name][$bn ? 1 : 0] }}</li>@endforeach</ul>
                        @endif
                        <fieldset class="choice-group">
                            <legend>{{ $bn ? 'পছন্দের সুবিধা' : 'Preferred access features' }}</legend>
                            @foreach($terms['features'] as $key => $names)
                            <label class="choice"><input name="preferred[]" type="checkbox" value="{{ $key }}" @checked(in_array($key, $filters['preferred'] ?? [], true))>{{ $names[$bn ? 1 : 0] }}</label>
                            @endforeach
                        </fieldset>
                    </details>
                    <button class="apply-filters">{{ $bn ? 'সেবা খুঁজুন' : 'Find services' }} @include('components.icon', ['name' => 'arrow'])</button>
                </form>
                @if($hasFilters)
                <form class="clear-form" method="post" action="/{{ $locale }}/clear">@csrf
                    <button class="text-button">{{ $bn ? 'পছন্দ মুছুন' : 'Clear choices' }}</button>
                </form>
                @endif
            </div>
        </details>
    </aside>

    <section class="results" aria-labelledby="results-heading">
        <div class="results-header">
            <h2 id="results-heading">{{ $bn ? 'সেবাসমূহ' : 'Services' }}</h2>
            @if($results->isNotEmpty())
            <p>{{ $bn ? 'মোট '.$results->total().'টি সেবা' : $results->total().' '.($results->total() === 1 ? 'service' : 'services') }}</p>
            @endif
        </div>
        <div class="results-list">
            @forelse($results as $item)
            @include('components.result-card')
            @empty
            <div class="empty-state">
                <span class="category-icon">@include('components.icon', ['name' => 'search'])</span>
                <p>{{ $bn ? 'এই পছন্দ অনুযায়ী কোনো প্রকাশিত সেবা পাওয়া যায়নি।' : 'No published services match these choices.' }}</p>
                @if($hasFilters)<p>{{ $bn ? 'আবশ্যক সুবিধা রেখে এলাকা বা সেবার ধরন বদলে আবার খুঁজুন।' : 'Try changing the area or category while keeping the access features you need.' }}</p>@endif
            </div>
            @endforelse
        </div>
        @include('components.pagination', ['entries' => $results])
    </section>
</div>
@endsection
