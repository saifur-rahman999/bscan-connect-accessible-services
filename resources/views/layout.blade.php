@php
$bn = $locale === 'bn';
$public = !request()->is('staff', 'staff/*');
$alternatePath = isset($detailId) ? '/services/'.$detailId : ($languagePath ?? '');
@endphp
<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#2381c1">
    <title>@yield('title') · B-SCAN Connect</title>
    <link rel="stylesheet" href="/directory.css">
    @stack('scripts')
</head>
<body>
<a class="skip" href="#main">{{ $bn ? 'মূল অংশে যান' : 'Skip to content' }}</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/{{ $locale }}/home" lang="en">
            <img class="brand-symbol" src="/images/bscan-logo.webp" width="168" height="217" alt="">
            <span>B-SCAN<span class="brand-connect"> Connect</span></span>
        </a>
        @if($public)
        <nav class="site-nav" aria-label="{{ $bn ? 'প্রধান নেভিগেশন' : 'Main navigation' }}">
            <a href="/{{ $locale }}#services">{{ $bn ? 'সেবা খুঁজুন' : 'Explore services' }}</a>
            <a href="/{{ $locale }}#categories">{{ $bn ? 'সেবার ধরন' : 'Service categories' }}</a>
        </nav>
        @endif
        <a class="language-link" lang="{{ $bn ? 'en' : 'bn' }}" href="/{{ $bn ? 'en' : 'bn' }}{{ $alternatePath }}">
            @include('components.icon', ['name' => 'globe']) {{ $bn ? 'English' : 'বাংলা' }}
        </a>
    </div>
</header>
<main id="main" tabindex="-1" class="container main-content">@yield('body')</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <span lang="en" class="footer-brand">B-SCAN Connect</span>
        @if($public)
        <a href="/{{ $locale }}#services">{{ $bn ? 'সেবা খুঁজুন' : 'Explore services' }}</a>
        <a href="/staff/login">{{ $bn ? 'কর্মীদের প্রবেশ' : 'Staff sign-in' }}</a>
        @endif
    </div>
</footer>
</body>
</html>
