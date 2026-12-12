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
    'conditional' => ['By arrangement', 'আগে থেকে ব্যবস্থা করতে হবে'],
    'na' => ['Not applicable', 'প্রযোজ্য নয়'],
    'unrecorded' => ['Not recorded', 'তথ্য নথিভুক্ত নেই'],
];
$recordedFeatures = collect($features)->keyBy('feature');
$stateCounts = array_fill_keys(array_keys($states), 0);
foreach (array_keys($terms['features']) as $feature) {
    $stateCounts[$recordedFeatures->get($feature)?->state ?? 'unrecorded']++;
}
$requiredConfirmed = count(array_filter($requiredFeatures, fn ($key) => $recordedFeatures->get($key)?->state === 'available'));
$resultsUrl = '/'.$locale.($context ? '?'.http_build_query($context) : '').'#services';
$contact = trim($item->contact ?? '');
$contactLink = match (true) {
    $item->is_example => null,
    filter_var($contact, FILTER_VALIDATE_EMAIL) !== false => 'mailto:'.$contact,
    strlen(preg_replace('/[^0-9]/', '', $contact)) >= 7 && preg_match('/^\+?[0-9][0-9 ().-]+$/', $contact) === 1 => 'tel:'.preg_replace('/[^+0-9]/', '', $contact),
    filter_var($contact, FILTER_VALIDATE_URL) !== false && in_array(parse_url($contact, PHP_URL_SCHEME), ['https', 'http'], true) => $contact,
    default => null,
};
@endphp
@section('title', $serviceTitle)
@section('body')
<nav class="breadcrumbs" aria-label="{{ $bn ? 'এই পাতার অবস্থান' : 'Breadcrumb' }}">
    <a href="{{ $resultsUrl }}">{{ $bn ? 'সেবা' : 'Services' }}</a><span aria-hidden="true">/</span>
    <span aria-current="page">{{ $serviceTitle }}</span>
</nav>
<a class="back-link" href="{{ $resultsUrl }}">@include('components.icon', ['name' => 'back']) {{ $bn ? 'সেবার ফলাফলে ফিরুন' : 'Back to results' }}</a>

<section class="service-hero" aria-labelledby="service-title">
    <div>
        <p class="category-label category-tag" data-category="{{ $item->category }}">@include('components.icon', ['name' => $item->category]) {{ $terms['categories'][$item->category][$bn ? 1 : 0] }}</p>
        <h1 id="service-title">{{ $serviceTitle }}</h1>
        <div class="service-links">
            <a href="/{{ $locale }}/directory/organization/{{ $item->organization_id }}">@include('components.icon', ['name' => 'building']) {{ $bn ? ($item->provider_bn ?? $item->provider) : $item->provider }}</a>
            <a href="/{{ $locale }}/directory/place/{{ $item->place_id }}">@include('components.icon', ['name' => 'pin']) {{ $bn ? ($item->branch_bn ?? $item->branch) : $item->branch }}</a>
        </div>
        <div class="service-actions">
            <span class="service-area">@include('components.icon', ['name' => 'pin']) {{ $areaLabel }}</span>
            <button type="button" class="secondary" hidden data-share-service="/{{ $locale }}/services/{{ $item->id }}"
                data-copied="{{ $bn ? 'সেবার লিংক কপি হয়েছে।' : 'Service link copied.' }}"
                data-copy-failed="{{ $bn ? 'লিংক কপি হয়নি। নিচের লিংকটি কপি করতে পারেন।' : 'Could not copy the link. You can copy it below.' }}">{{ $bn ? 'সেবার লিংক শেয়ার করুন' : 'Share service' }}</button>
            <p role="status" class="action-status" data-share-status></p>
            @if($member)
                @php $saveCopy = trans('accounts', [], $locale); @endphp
                <form id="save-service" method="post" action="/{{ $locale }}/services/{{ $item->id }}/{{ $memberSaved ? 'unsave' : 'save' }}">
                    @csrf
                    <button class="secondary">{{ $saveCopy[$memberSaved ? 'unsave' : 'save'] }}</button>
                </form>
                @if(session()->has('saved_service'))
                    <p role="status">{{ $saveCopy[session('saved_service') ? 'save_notice' : 'unsave_notice'] }}</p>
                @endif
            @else
                @include('components.save-service')
            @endif
        </div>
    </div>
    <div class="service-assessment">
        <h2>@include('components.icon', ['name' => 'shield']) {{ $bn ? 'সেবাস্থলের প্রবেশগম্যতা রেটিং' : 'Location Accessibility Rating' }}</h2>
        @include('rating')
        <p class="field-hint">{{ $bn ? 'এই রেটিং সেবাস্থলের জন্য। নির্দিষ্ট সেবার সুবিধাগুলো নিচে আলাদাভাবে দেখুন।' : 'This rating describes the location. Check the service-specific features below before you visit.' }}</p>
        <a class="rating-method-link" href="/{{ $locale }}/information/ratings">{{ $bn ? 'রেটিং কীভাবে দেওয়া হয়' : 'How ratings work' }}</a>
    </div>
</section>

<section class="content-panel access-summary" aria-labelledby="access-summary-title">
    <h2 id="access-summary-title">{{ $bn ? 'এক নজরে প্রবেশগম্যতা' : 'Accessibility at a glance' }}</h2>
    @if($recordedFeatures->isEmpty())
    <p>{{ $bn ? 'এই সেবার প্রবেশগম্যতার তথ্য এখনো প্রকাশিত হয়নি।' : 'Accessibility information has not yet been published for this service.' }}</p>
    @else
    <ul class="status-summary" role="list">
        @foreach($stateCounts as $state => $count)
        @if($count > 0)<li class="finding-status" data-state="{{ $state }}"><strong>{{ $count }}</strong> {{ $states[$state][$bn ? 1 : 0] }}</li>@endif
        @endforeach
    </ul>
    @endif
    @if($requiredFeatures)
    <div class="requirements-summary">
        <h3>{{ $bn ? 'আপনার আবশ্যক সুবিধা' : 'Your required features' }}</h3>
        <p>{{ $bn ? count($requiredFeatures).'টির মধ্যে '.$requiredConfirmed.'টি নিশ্চিত' : $requiredConfirmed.' of '.count($requiredFeatures).' requirements confirmed' }}</p>
        <ul class="status-summary" role="list">
            @foreach($requiredFeatures as $key)
            @php
            $state = $recordedFeatures->get($key)?->state ?? 'unrecorded';
            @endphp
            <li class="finding-status" data-state="{{ $state }}">{{ $terms['features'][$key][$bn ? 1 : 0] }} · {{ $states[$state][$bn ? 1 : 0] }}</li>
            @endforeach
        </ul>
    </div>
    @endif
    <a href="#access-features">{{ $bn ? 'সব সুবিধার তথ্য দেখুন' : 'Review all access features' }}</a>
</section>

<nav class="service-nav" aria-label="{{ $bn ? 'এই পাতার অংশ' : 'On this page' }}">
    <a href="#service-overview">{{ $bn ? 'সেবার বিবরণ' : 'Service details' }}</a>
    <a href="#access-features">{{ $bn ? 'প্রবেশগম্যতার সুবিধা' : 'Access features' }}</a>
    <a href="#visit">{{ $bn ? 'যাওয়ার আগে' : 'Plan your visit' }}</a>
    <a href="#report-change">{{ $bn ? 'ভুল তথ্য জানান' : 'Report an issue' }}</a>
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

        @if($community)
            @include('accounts.community')
        @endif
        <section id="report-change" tabindex="-1" aria-label="{{ $bn ? 'ভুল তথ্য জানান' : 'Report an issue' }}">
            @if(session('corrected'))<p class="notice" role="status">{{ $bn ? 'আপনার প্রতিবেদন জমা হয়েছে।' : 'Your report was received.' }}</p>@endif
            <details class="content-panel correction-panel" @if($errors->any()) open @endif>
                <summary>{{ $bn ? 'তথ্য সংশোধনের অনুরোধ করুন' : 'Report a change' }}</summary>
                <p>{{ $bn ? 'সেবা ও প্রবেশগম্যতার তথ্য হালনাগাদ রাখতে আমাদের সাহায্য করুন।' : 'Help us keep service and accessibility information accurate.' }}</p>
                @if($errors->any())<p class="errors" role="alert">{{ $bn ? 'চিহ্নিত তথ্য ঠিক করে আবার পাঠান।' : 'Check the marked fields and submit again.' }}</p>@endif
                <form class="correction staff-form" action="/{{ $locale }}/services/{{ $item->id }}/correction" method="post" data-report-form>
                    @csrf
                    <label for="report-type">{{ $bn ? 'সমস্যার ধরন (ঐচ্ছিক)' : 'What would you like to report? (optional)' }}</label>
                    <select id="report-type" name="report_type" @error('report_type') aria-invalid="true" aria-describedby="report-type-error" @enderror>
                        <option value="">{{ $bn ? 'সমস্যার ধরন বেছে নিন' : 'Select a reason' }}</option>
                        @foreach($terms['report_types'] as $key => $labels)
                        <option value="{{ $key }}" @selected(old('report_type') === $key)>{{ $labels[$bn ? 1 : 0] }}</option>
                        @endforeach
                    </select>
                    @error('report_type')<p class="field-error" id="report-type-error">{{ $message }}</p>@enderror
                    <label for="report">{{ $bn ? 'কী পরিবর্তন হয়েছে?' : 'What changed?' }}</label>
                    <p class="field-hint" id="report-hint">{{ $bn ? 'যেমন, প্রবেশগম্য প্রবেশপথটি ভবনের পূর্ব পাশে সরানো হয়েছে।' : 'For example, the accessible entrance moved to the east side of the building.' }}</p>
                    <textarea id="report" name="report" maxlength="2000" required aria-describedby="report-hint{{ $errors->has('report') ? ' report-error' : '' }}" @error('report') aria-invalid="true" @enderror>{{ old('report') }}</textarea>
                    @error('report')<p class="field-error" id="report-error">{{ $message }}</p>@enderror
                    <label for="reply_contact">{{ $bn ? 'উত্তরের জন্য যোগাযোগ (ঐচ্ছিক)' : 'Reply contact (optional)' }}</label>
                    <p class="field-hint" id="reply-hint">{{ $bn ? 'প্রতিবেদনটি বুঝতে আরও তথ্য লাগলে কর্মীরা এই ঠিকানায় যোগাযোগ করতে পারেন।' : 'Staff may use this to follow up if they need more information.' }}</p>
                    <input id="reply_contact" name="reply_contact" maxlength="200" aria-describedby="reply-hint{{ $errors->has('reply_contact') ? ' reply-error' : '' }}" @error('reply_contact') aria-invalid="true" @enderror value="{{ old('reply_contact') }}">
                    @error('reply_contact')<p class="field-error" id="reply-error">{{ $message }}</p>@enderror
                    <button>{{ $bn ? 'প্রতিবেদন পাঠান' : 'Send report' }}</button>
                </form>
            </details>
        </section>
    </div>

    <aside class="visit-panel" id="visit" tabindex="-1" aria-labelledby="visit-heading">
        <h2 id="visit-heading">{{ $bn ? 'যাওয়ার আগে' : 'Plan your visit' }}</h2>
        @if($item->is_example)
        <p class="visit-note">{{ $bn ? 'এটি একটি উদাহরণ। ঠিকানা ও যোগাযোগের তথ্য কাল্পনিক।' : 'This is an example listing with a fictional address and contact details.' }}</p>
        @endif
        <div class="visit-item">@include('components.icon', ['name' => 'pin'])
            <div><strong>{{ $item->is_example ? ($bn ? 'কাল্পনিক ঠিকানা' : 'Fictional address') : ($bn ? 'ঠিকানা' : 'Address') }}</strong>
                <address>{{ $address }}@if(!$item->is_example), {{ $item->area }}@endif</address>
                @if($landmark)<p>{{ $bn ? 'পরিচিত স্থান' : 'Landmark' }} · {{ $landmark }}</p>@endif
                @if($entrance)<p>{{ $bn ? 'প্রবেশপথ' : 'Entrance' }} · {{ $entrance }}</p>@endif
            </div>
        </div>
        <div class="visit-item">@include('components.icon', ['name' => 'clock'])
            <div><strong>{{ $bn ? 'খোলার সময়' : 'Opening hours' }}</strong><p>{{ filled($item->hours) ? $item->hours : ($bn ? 'সময় প্রকাশিত হয়নি।' : 'Hours have not been published.') }}</p></div>
        </div>
        <div class="visit-item">@include('components.icon', ['name' => 'mail'])
            <div><strong>{{ $bn ? 'যোগাযোগ' : 'Contact' }}</strong>
                <p>
                    @if($contactLink)
                    <a href="{{ $contactLink }}">{{ $contact }}</a>
                    @else
                    {{ $contact !== '' ? $contact : ($bn ? 'যোগাযোগের তথ্য প্রকাশিত হয়নি।' : 'No contact information has been published.') }}
                    @endif
                </p>
            </div>
        </div>
        @if($item->booking)<div class="visit-item">@include('components.icon', ['name' => 'info'])
            <div><strong>{{ $bn ? 'আগে থেকে যোগাযোগ বা বুকিং' : 'Booking' }}</strong><p>{{ $item->booking }}</p></div>
        </div>@endif
        <button type="button" class="secondary copy-address" hidden data-copy-address
            data-copied="{{ $bn ? 'ঠিকানা কপি হয়েছে।' : 'Address copied.' }}"
            data-copy-failed="{{ $bn ? 'ঠিকানা কপি করা যায়নি। ঠিকানাটি নির্বাচন করে কপি করুন।' : 'Could not copy the address. You can select and copy the address text.' }}">{{ $bn ? 'ঠিকানা কপি করুন' : 'Copy address' }}</button>
        <p role="status" class="action-status" data-address-status></p>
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
@if($related->isNotEmpty())
<section class="related-services" aria-labelledby="related-title">
    <h2 id="related-title">{{ $bn ? 'একই ধরনের আরও সেবা' : 'Related services' }}</h2>
    <div class="results-list">
        @foreach($related as $alternative)
            @include('components.result-card', ['item' => $alternative, 'areas' => $areas])
        @endforeach
    </div>
</section>
@endif
@endsection
