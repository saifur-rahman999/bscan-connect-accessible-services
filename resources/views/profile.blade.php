@extends('layout')
@php($bn = $locale === 'bn')
@section('title', $title)
@section('body')
<a class="back-link" href="/{{ $locale }}#services">@include('components.icon', ['name' => 'back']) {{ $bn ? 'সব সেবা' : 'Back to services' }}</a>
<section class="results-intro profile-intro" aria-labelledby="profile-title">
    <h1 id="profile-title">{{ $title }}</h1>
</section>
<section id="services" aria-labelledby="profile-services">
    <h2 id="profile-services">{{ $bn ? 'প্রকাশিত সেবা' : 'Published services' }}</h2>
    <div class="results-list profile-results">
        @foreach($list as $item)
            @include('components.result-card')
        @endforeach
    </div>
    @include('components.pagination', ['entries' => $list])
</section>
@endsection
