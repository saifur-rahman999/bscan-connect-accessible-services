@extends('layout')
@php($bn=$locale==='bn')
@section('title',$item->title)
@section('body')
<a href="/{{ $locale }}">{{ $bn?'সেবাসমূহ':'Services' }}</a><h1>{{ $bn?($item->title_bn??$item->title):$item->title }}</h1><p><a href="/{{ $locale }}/directory/organization/{{ $item->organization_id }}">{{ $bn?($item->provider_bn??$item->provider):$item->provider }}</a> · <a href="/{{ $locale }}/directory/place/{{ $item->place_id }}">{{ $bn?($item->branch_bn??$item->branch):$item->branch }}</a></p><p>{{ $bn?($item->details_bn??$item->details):$item->details }}</p><p>{{ $item->hours }} · {{ $item->contact }}</p>
<dl><dt>{{ $bn?'ফি':'Fee' }}</dt><dd>{{ $item->fee??($bn?'অজানা':'Unknown') }}</dd>
@if($item->booking)<dt>{{ $bn?'কীভাবে সেবা নেবেন':'Booking' }}</dt><dd>{{ $item->booking }}</dd>@endif
@if($item->eligibility)<dt>{{ $bn?'যোগ্যতা':'Eligibility' }}</dt><dd>{{ $item->eligibility }}</dd>@endif</dl>
<h2>{{ $bn?'প্রবেশগম্যতা':'Accessibility' }}</h2>@include('rating')
<ul>@foreach($features as $f)<li>{{ $terms['features'][$f->feature][$bn?1:0] }} — {{ $bn?(['available'=>'আছে','unavailable'=>'নেই','unknown'=>'অজানা','conditional'=>'শর্তসাপেক্ষ','na'=>'প্রযোজ্য নয়'][$f->state]):$f->state }} {{ $f->note }}</li>@endforeach</ul>
<h2>{{ $bn?'ঠিকানা':'Location' }}</h2><address>{{ $item->address }}, {{ $item->area }}</address><p><a href="https://www.google.com/maps/search/?api=1&amp;query={{ rawurlencode($item->map_query??($item->address.', '.$item->area.', Bangladesh')) }}">{{ $bn?'গুগল ম্যাপে ঠিকানা দেখুন':'Find this address on Google Maps' }}</a></p>
<p><a rel="noreferrer" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ rawurlencode($item->map_query??($item->address.', '.$item->area.', Bangladesh')) }}">{{ $bn?'গুগল ম্যাপে দিকনির্দেশ দেখুন':'Get directions in Google Maps' }}</a></p>
@if($item->map_embed)
    @if($showMap)
    <iframe class="map" referrerpolicy="no-referrer" title="{{ $bn?'এই সেবাস্থলের মানচিত্র':'Map for this service location' }}" src="{{ $item->map_embed }}"></iframe>
    <p><a href="/{{ $locale }}/services/{{ $item->id }}">{{ $bn?'মানচিত্র বন্ধ করুন':'Hide map' }}</a></p>
    @else
    <p><a href="?map=1">{{ $bn?'গুগল মানচিত্র দেখান':'Show Google map' }}</a></p>
    @endif
@endif
@if($item->landmark)<p>{{ $bn?'পরিচিত স্থান':'Landmark' }} · {{ $item->landmark }}</p>@endif
@if($item->entrance)<p>{{ $bn?'প্রবেশপথ':'Entrance' }} · {{ $item->entrance }}</p>@endif
@if(session('corrected'))<p role="status">{{ $bn?'আপনার প্রতিবেদন জমা হয়েছে।':'Your report was received.' }}</p>@endif
<details @if($errors->any()) open @endif><summary>{{ $bn?'তথ্য সংশোধনের অনুরোধ করুন':'Report a change' }}</summary>
@if($errors->any())<div role="alert"><ul>@foreach($errors->all() as $error)<li lang="en">{{ $error }}</li>@endforeach</ul></div>@endif
<form class="correction staff-form" action="/{{ $locale }}/services/{{ $item->id }}/correction" method="post">@csrf
<label for="report">{{ $bn?'কী পরিবর্তন হয়েছে?':'What changed?' }}</label><textarea id="report" name="report" maxlength="2000" required>{{ old('report') }}</textarea>
<label for="reply_contact">{{ $bn?'উত্তরের জন্য যোগাযোগ (ঐচ্ছিক)':'Reply contact (optional)' }}</label><input id="reply_contact" name="reply_contact" maxlength="200" value="{{ old('reply_contact') }}">
<button>{{ $bn?'প্রতিবেদন পাঠান':'Send report' }}</button></form></details>
@endsection
