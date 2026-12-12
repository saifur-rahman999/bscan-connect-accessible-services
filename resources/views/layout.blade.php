@php
$bn = $locale === 'bn';
$public = !request()->is('staff', 'staff/*');
$memberAccount = auth('member')->check();
$staffAccount = auth('web')->check();
$accountNav = trans('accounts', [], $locale);
$alternatePath = isset($detailId) ? '/services/'.$detailId : ($languagePath ?? '');
$languageQuery = request()->only('page', 'sort', 'map', 'edit', 'saved_page', 'report_page', 'review_page', 'community_page');
if (request()->is('*/reset-password/*') && is_string(request('email'))) {
    $languageQuery['email'] = request('email');
}
$languageSuffix = $languageQuery ? '?'.http_build_query($languageQuery) : '';
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#0B304B">
    <title>@yield('title') · B-SCAN Connect</title>
    <link rel="stylesheet" href="/directory.css">
    @if($public)<script src="/public-interface.js" defer></script>@endif
    <script src="/accounts.js" defer></script>
    @stack('scripts')
</head>
<body @if($memberAccount) data-private-account @endif>
<a class="skip" href="#main">{{ $bn ? 'মূল অংশে যান' : 'Skip to content' }}</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/{{ $locale }}/home" lang="en">
            <img class="brand-symbol" src="/images/bscan-logo.webp" width="168" height="217" alt="">
            <span>B-SCAN <span class="brand-connect">Connect</span></span>
        </a>
        @if($public)
        <button id="navigation-toggle" class="secondary mobile-nav-toggle" type="button" aria-controls="public-navigation" aria-expanded="false" hidden>{{ $bn ? 'মেনু' : 'Menu' }}</button>
        <nav class="site-nav" id="public-navigation" aria-label="{{ $bn ? 'প্রধান নেভিগেশন' : 'Main navigation' }}">
            <a href="/{{ $locale }}#services" @if(isset($results)) aria-current="page" @endif>{{ $bn ? 'সেবা খুঁজুন' : 'Explore services' }}</a>
            <a href="/{{ $locale }}#categories">{{ $bn ? 'সেবার ধরন' : 'Service categories' }}</a>
        </nav>
        @include('components.preferences')
        <div class="account-nav">
            @if($memberAccount)
                <details class="account-disclosure" data-account-disclosure>
                    <summary class="secondary button-link">@include('components.icon', ['name' => 'user']) {{ $accountNav['account'] }} @include('components.icon', ['name' => 'chevron'])</summary>
                    @include('accounts.navigation', ['activeAccountPage' => $accountPage ?? null])
                </details>
            @elseif($staffAccount)
                <a class="secondary button-link" href="/staff">{{ $accountNav['staff_dashboard'] }}</a>
            @else
                <a class="secondary button-link" href="/{{ $locale }}/sign-in">{{ $accountNav['sign_in'] }}</a>
                <a class="primary button-link" href="/{{ $locale }}/sign-up">{{ $accountNav['sign_up'] }}</a>
            @endif
        </div>
        @endif
        <a class="language-link" data-language-link lang="{{ $bn ? 'en' : 'bn' }}" href="/{{ $bn ? 'en' : 'bn' }}{{ $alternatePath }}{{ $languageSuffix }}">
            @include('components.icon', ['name' => 'globe']) {{ $bn ? 'English' : 'বাংলা' }}
        </a>
    </div>
</header>
<main id="main" tabindex="-1" class="container main-content">@yield('body')</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <span lang="en" class="footer-brand">B-SCAN Connect</span>
        @if($public)
        <nav aria-label="{{ $bn ? 'পাতার নিচের লিংক' : 'Footer links' }}">
            <a href="/{{ $locale }}#services">{{ $bn ? 'সেবা খুঁজুন' : 'Explore services' }}</a>
            <a href="/{{ $locale }}/saved">{{ $bn ? 'সংরক্ষিত সেবা' : 'Saved services' }}</a>
            <a href="/{{ $locale }}/information/ratings">{{ $bn ? 'রেটিং কীভাবে দেওয়া হয়' : 'How ratings work' }}</a>
            <a href="/{{ $locale }}/information/accessibility">{{ $bn ? 'ওয়েবসাইটের প্রবেশগম্যতা' : 'Website accessibility' }}</a>
            <a href="/{{ $locale }}/information/privacy">{{ $bn ? 'তথ্য ও গোপনীয়তা' : 'Data and privacy' }}</a>
        </nav>
        @endif
    </div>
</footer>
</body>
</html>
