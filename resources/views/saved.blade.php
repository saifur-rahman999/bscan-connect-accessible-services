@extends('layout')
@php
$bn = $locale === 'bn';
$languagePath = '/saved';
$title = $bn ? 'সংরক্ষিত সেবা' : 'Saved services';
@endphp
@section('title', $title)
@section('body')
<section class="content-panel information-page" data-saved-page data-endpoint="/{{ $locale }}/saved" data-token="{{ csrf_token() }}"
    data-loading="{{ $bn ? 'সংরক্ষিত সেবাগুলো দেখা হচ্ছে…' : 'Loading saved services…' }}"
    data-empty="{{ $bn ? 'এই ব্রাউজারে কোনো সেবা সংরক্ষিত নেই।' : 'You have no saved services in this browser.' }}"
    data-unavailable="{{ $bn ? 'আগে সংরক্ষিত কয়েকটি সেবা এখন প্রকাশিত নেই।' : 'Some saved services are no longer published.' }}"
    data-failed="{{ $bn ? 'সংরক্ষিত সেবা দেখা যায়নি। আবার চেষ্টা করুন।' : 'Could not load saved services. Try again.' }}"
    data-storage-error="{{ $bn ? 'ব্রাউজারে সংরক্ষিত তালিকা বদলানো যায়নি।' : 'The saved list could not be updated in this browser.' }}"
    data-remove="{{ $bn ? 'সংরক্ষণ থেকে সরান' : 'Remove saved service' }}">
    <h1>{{ $title }}</h1>
    <p>{{ $bn ? 'এই তালিকা শুধু এই ব্রাউজারে থাকে।' : 'This list is stored in this browser.' }}</p>
    <p role="status" data-saved-status></p>
    <ul data-saved-entries class="saved-entries" role="list"></ul>
    <button class="secondary" type="button" hidden data-clear-saved>{{ $bn ? 'সব সংরক্ষিত সেবা সরান' : 'Remove all saved services' }}</button>
    <button class="secondary" type="button" hidden data-retry-saved>{{ $bn ? 'আবার চেষ্টা করুন' : 'Try again' }}</button>
    <p><a href="/{{ $locale }}#services">{{ $bn ? 'সেবার তালিকায় ফিরুন' : 'Explore services' }}</a></p>
    <noscript><p>{{ $bn ? 'এই তালিকা দেখতে জাভাস্ক্রিপ্ট চালু করুন।' : 'Enable JavaScript to view this device’s saved list.' }}</p></noscript>
</section>
@endsection
