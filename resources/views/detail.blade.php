@extends('layout')
@php
$bn = $locale === 'bn';
$serviceTitle = $bn ? ($item->title_bn ?? $item->title) : $item->title;
$activities = $bn ? ($item->activities_bn ?? $item->activities) : $item->activities;
$preparation = $bn ? ($item->preparation_bn ?? $item->preparation) : $item->preparation;
$address = $bn ? ($item->address_bn ?? $item->address) : $item->address;
$landmark = $bn ? ($item->landmark_bn ?? $item->landmark) : $item->landmark;
$entrance = $bn ? ($item->entrance_bn ?? $item->entrance) : $item->entrance;
$destination = rawurlencode($item->is_example ? $item->area.', Bangladesh' : ($item->map_query ?? ($item->address.', '.$item->area.', Bangladesh')));
$states = [
    'available' => ['Available', 'আছে'],
    'unavailable' => ['Unavailable', 'নেই'],
    'unknown' => ['Unknown', 'অজানা'],
    'conditional' => ['By arrangement', 'শর্তসাপেক্ষ'],
    'na' => ['Not applicable', 'প্রযোজ্য নয়'],
    'unrecorded' => ['Not recorded', 'তথ্য নথিভুক্ত নেই'],
];
$recordedFeatures = collect($features)->keyBy('feature');
@endphp
@section('title', $serviceTitle)
@section('body')
<a class="back-link" href="/{{ $locale }}#services">@include('components.icon', ['name' => 'back']) {{ $bn ? 'সব সেবা' : 'Back to services' }}</a>

<section class="service-hero" aria-labelledby="service-title">
    <div>
        <p class="category-label category-tag" data-category="{{ $item->category }}">@include('components.icon', ['name' => $item->category]) {{ $terms['categories'][$item->category][$bn ? 1 : 0] }}</p>
        <h1 id="service-title">{{ $serviceTitle }}</h1>
        <div class="service-links">
            <a href="/{{ $locale }}/directory/organization/{{ $item->organization_id }}">@include('components.icon', ['name' => 'building']) {{ $bn ? ($item->provider_bn ?? $item->provider) : $item->provider }}</a>
            <a href="/{{ $locale }}/directory/place/{{ $item->place_id }}">@include('components.icon', ['name' => 'pin']) {{ $bn ? ($item->branch_bn ?? $item->branch) : $item->branch }}</a>
        </div>
    </div>
    <div class="service-assessment">
        <h2>@include('components.icon', ['name' => 'shield']) {{ $bn ? 'সেবাস্থলের প্রবেশগম্যতা রেটিং' : 'Location Accessibility Rating' }}</h2>
        @include('rating')
    </div>
</section>

<nav class="service-nav" aria-label="{{ $bn ? 'এই পাতার অংশ' : 'On this page' }}">
    <a href="#service-overview">{{ $bn ? 'সেবার বিবরণ' : 'Service details' }}</a>
    <a href="#access-features">{{ $bn ? 'প্রবেশগম্যতার সুবিধা' : 'Access features' }}</a>
    <a href="#visit">{{ $bn ? 'যাওয়ার আগে' : 'Plan your visit' }}</a>
</nav>

<div class="service-grid">
    <div class="service-content">
        <section class="content-panel" id="service-overview" tabindex="-1" aria-labelledby="about-service">
            <h2 id="about-service">{{ $bn ? 'সেবা সম্পর্কে' : 'About this service' }}</h2>
            <p>{{ $bn ? ($item->details_bn ?? $item->details) : $item->details }}</p>
            @if($activities)
                <h3 id="service-activities" class="service-subheading">{{ $bn ? 'সেবায় যা থাকে' : 'What the service includes' }}</h3>
                <p>{{ $activities }}</p>
            @endif
            @if($preparation)
                <h3 id="service-preparation" class="service-subheading">{{ $bn ? 'যাওয়ার আগে প্রস্তুতি' : 'How to prepare' }}</h3>
                <p>{{ $preparation }}</p>
            @endif
            <dl class="service-facts">
                <div><dt>{{ $bn ? 'ফি' : 'Fee' }}</dt><dd>{{ $item->fee ?? ($bn ? 'অজানা' : 'Unknown') }}</dd></div>
                @if($item->booking)<div><dt>{{ $bn ? 'কীভাবে সেবা নেবেন' : 'Booking' }}</dt><dd>{{ $item->booking }}</dd></div>@endif
                @if($item->eligibility)<div><dt>{{ $bn ? 'যোগ্যতা' : 'Eligibility' }}</dt><dd>{{ $item->eligibility }}</dd></div>@endif
                @if($item->min_age !== null || $item->max_age !== null)
                    <div><dt>{{ $bn ? 'বয়সের সীমা' : 'Age limits' }}</dt><dd>@include('components.age-limits')</dd></div>
                @endif
            </dl>
        </section>

        <section class="content-panel access-panel" id="access-features" tabindex="-1" aria-labelledby="access-heading">
            <h2 id="access-heading">{{ $bn ? 'এই সেবার প্রবেশগম্যতার তথ্য' : 'Access features for this service' }}</h2>
            <ul class="feature-findings" role="list">
                @foreach($terms['features'] as $key => $labels)
                @php
                $finding = $recordedFeatures->get($key);
                $state = $finding?->state ?? 'unrecorded';
                @endphp
                <li>
                    <div><strong>{{ $labels[$bn ? 1 : 0] }}</strong>
                    @if($finding?->note)<p>{{ $finding->note }}</p>@endif</div>
                    <span class="finding-status" data-state="{{ $state }}">
                        @include('components.icon', ['name' => $state === 'available' ? 'check' : 'info'])
                        {{ $states[$state][$bn ? 1 : 0] }}
                    </span>
                </li>
                @endforeach
            </ul>
        </section>

        @if(session('corrected'))<p class="notice" role="status">{{ $bn ? 'আপনার প্রতিবেদন জমা হয়েছে।' : 'Your report was received.' }}</p>@endif
        <details class="content-panel correction-panel" @if($errors->any()) open @endif>
            <summary>{{ $bn ? 'তথ্য সংশোধনের অনুরোধ করুন' : 'Report a change' }}</summary>
            @if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li lang="en">{{ $error }}</li>@endforeach</ul></div>@endif
            <form class="correction staff-form" action="/{{ $locale }}/services/{{ $item->id }}/correction" method="post">
                @csrf
                <label for="report">{{ $bn ? 'কী পরিবর্তন হয়েছে?' : 'What changed?' }}</label>
                <textarea id="report" name="report" maxlength="2000" required>{{ old('report') }}</textarea>
                <label for="reply_contact">{{ $bn ? 'উত্তরের জন্য যোগাযোগ (ঐচ্ছিক)' : 'Reply contact (optional)' }}</label>
                <input id="reply_contact" name="reply_contact" maxlength="200" value="{{ old('reply_contact') }}">
                <button>{{ $bn ? 'প্রতিবেদন পাঠান' : 'Send report' }}</button>
            </form>
        </details>
    </div>

    <aside class="visit-panel" id="visit" tabindex="-1" aria-labelledby="visit-heading">
        <h2 id="visit-heading">{{ $bn ? 'যাওয়ার আগে' : 'Plan your visit' }}</h2>
        <div class="visit-item">@include('components.icon', ['name' => 'pin'])
            <div><strong>{{ $item->is_example ? ($bn ? 'কাল্পনিক ঠিকানা' : 'Fictional address') : ($bn ? 'ঠিকানা' : 'Address') }}</strong>
                <address>{{ $address }}@if(!$item->is_example), {{ $item->area }}@endif</address>
                @if($landmark)<p>{{ $bn ? 'পরিচিত স্থান' : 'Landmark' }} · {{ $landmark }}</p>@endif
                @if($entrance)<p>{{ $bn ? 'প্রবেশপথ' : 'Entrance' }} · {{ $entrance }}</p>@endif
            </div>
        </div>
        <div class="visit-item">@include('components.icon', ['name' => 'clock'])
            <div><strong>{{ $bn ? 'খোলার সময়' : 'Opening hours' }}</strong><p>{{ $item->hours }}</p></div>
        </div>
        <div class="visit-item">@include('components.icon', ['name' => 'mail'])
            <div><strong>{{ $bn ? 'যোগাযোগ' : 'Contact' }}</strong><p>{{ $item->contact }}</p></div>
        </div>
        @if(!$item->is_example)
            <a class="button-link primary" rel="noreferrer" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $destination }}">
                @include('components.icon', ['name' => 'pin']) {{ $bn ? 'গুগল ম্যাপে দিকনির্দেশ দেখুন' : 'Get directions in Google Maps' }}
            </a>
        @endif
        <a class="{{ $item->is_example ? 'button-link secondary' : 'map-text-link' }}" href="https://www.google.com/maps/search/?api=1&amp;query={{ $destination }}">
            {{ $item->is_example ? ($bn ? 'গুগল ম্যাপে এলাকা দেখুন' : 'Find this area on Google Maps') : ($bn ? 'গুগল ম্যাপে ঠিকানা দেখুন' : 'Find this address on Google Maps') }}
            @include('components.icon', ['name' => 'external'])
        </a>
        @if(!$item->is_example && $item->map_embed)
            @if($showMap)
            <iframe class="map" referrerpolicy="no-referrer" title="{{ $bn ? 'এই সেবাস্থলের মানচিত্র' : 'Map for this service location' }}" src="{{ $item->map_embed }}"></iframe>
            <a class="map-text-link" href="/{{ $locale }}/services/{{ $item->id }}">{{ $bn ? 'মানচিত্র বন্ধ করুন' : 'Hide map' }}</a>
            @else
            <a class="map-text-link" href="?map=1">{{ $bn ? 'গুগল মানচিত্র দেখান' : 'Show Google map' }}</a>
            @endif
        @endif
    </aside>
</div>
@endsection
