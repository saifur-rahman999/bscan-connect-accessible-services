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
    <meta name="theme-color" content="#fbfaf5">
    <title>@yield('title') · B-SCAN connect</title>
    <link rel="stylesheet" href="/directory.css">
    @stack('scripts')
</head>
<body>
<a class="skip" href="#main">{{ $bn ? 'মূল অংশে যান' : 'Skip to content' }}</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="/{{ $locale }}" lang="en">
            <span class="brand-symbol">@include('components.icon', ['name' => 'brand'])</span>
            <span>B-SCAN<span class="brand-connect"> connect</span></span>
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
@if(config('bscan.defense_mode'))
<div class="demo-notice"><p class="container">@include('components.icon', ['name' => 'info']) {{ $bn ? 'ইন্টার্নশিপ প্রদর্শন। এখানে কেবল কাল্পনিক রেকর্ড আছে।' : 'Internship defense demonstration. All listings and assessments are fictional.' }}</p></div>
@endif
<main id="main" tabindex="-1" class="container main-content">@yield('body')</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <span lang="en" class="footer-brand">B-SCAN connect</span>
        @if($public)
        <a href="/{{ $locale }}#services">{{ $bn ? 'সেবা খুঁজুন' : 'Explore services' }}</a>
        <a href="/staff/login">{{ $bn ? 'কর্মীদের প্রবেশ' : 'Staff sign-in' }}</a>
        @endif
    </div>
</footer>
</body>
</html>
