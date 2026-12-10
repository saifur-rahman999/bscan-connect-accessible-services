@php($bn=$locale==='bn')
<!doctype html><html lang="{{ $locale }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title>@yield('title') · B-SCAN connect</title><link rel="stylesheet" href="/directory.css"></head><body>
<a class="skip" href="#main">{{ $bn?'মূল অংশে যান':'Skip to content' }}</a>
<header><a class="brand" href="/{{ $locale }}">B-SCAN <span>connect</span></a><a lang="{{ $bn?'en':'bn' }}" href="/{{ $bn?'en':'bn' }}{{ isset($detailId)?'/services/'.$detailId:($languagePath??'') }}">{{ $bn?'English':'বাংলা' }}</a></header>
@if(config('bscan.defense_mode'))
<p class="demo-notice">{{ $bn?'ইন্টার্নশিপ প্রদর্শন। এখানে কেবল কাল্পনিক রেকর্ড আছে।':'Internship defense demonstration. All listings and assessments are fictional.' }}</p>
@endif
<main id="main">@yield('body')</main></body></html>
