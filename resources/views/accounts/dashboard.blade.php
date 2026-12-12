@extends('layout')
@php
$copy = trans('accounts', [], $locale);
$bn = $locale === 'bn';
$featurePrefs = $member->access_features ?: [];
$accountBase = '/'.$locale.'/account';
$title = isset($confirmDeletion) ? $copy['delete_title'] : ($accountPage === 'overview' ? $copy['account'] : $copy[$accountPage]);
$localizedTitle = fn ($entry) => $bn ? ($entry->title_bn ?? $entry->title) : $entry->title;
$formatDate = fn ($date) => \Illuminate\Support\Carbon::parse($date)->locale($locale)->translatedFormat('j M Y');
@endphp
@section('title', $title)
@if($accountPage === 'access_preferences')
@push('scripts')
<script src="/area-select.js" defer></script>
@endpush
@endif
@section('body')
<div class="account-workspace">
    <aside class="account-sidebar content-panel">
        <p class="account-sidebar-title">{{ $copy['account'] }}</p>
        @include('accounts.navigation', ['activeAccountPage' => $accountPage, 'navigationLabel' => $copy['sections']])
    </aside>
    <div class="account-content">
        @if($accountPage === 'overview')
            <div class="account-welcome">
                <h1>{{ trans('accounts.welcome', ['name' => $member->name], $locale) }}</h1>
                <a class="secondary button-link" href="/{{ $locale }}#services">{{ $copy['explore'] }} @include('components.icon', ['name' => 'arrow'])</a>
            </div>
        @else
            <h1>{{ $title }}</h1>
        @endif
        @if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
        @if(session()->has('saved_service'))<p role="status" class="notice">{{ $copy[session('saved_service') ? 'save_notice' : 'unsave_notice'] }}</p>@endif
        @include('accounts.errors')
        @switch($accountPage)
        @case('overview')
            @unless($member->hasVerifiedEmail()) @include('accounts.verification') @endunless
            <section aria-labelledby="activity-title">
                <h2 id="activity-title">{{ $copy['activity'] }}</h2>
                <ul class="account-summary" role="list">
                    @foreach(['saved' => ['saved-services', 'bookmark'], 'reviews' => ['reviews', 'star'], 'reports' => ['reports', 'list']] as $key => [$path, $icon])
                    <li><a href="{{ $accountBase }}/{{ $path }}">
                        <span class="account-summary-icon">@include('components.icon', ['name' => $icon])</span>
                        <span><strong>{{ $counts[$key] }}</strong> {{ $copy[$key] }}</span>
                    </a></li>
                    @endforeach
                </ul>
            </section>
            @include('accounts.recommendations')
            <section>
                <div class="account-section-heading"><h2>{{ $copy['recent_saved'] }}</h2><a href="{{ $accountBase }}/saved-services">{{ $copy['view_saved'] }}</a></div>
                @include('accounts.saved')
            </section>
            @break
        @case('saved')
            @include('accounts.saved')
            @break
        @case('recommendations')
            @include('accounts.recommendations')
            @break
        @case('access_preferences')
            @include('accounts.preferences-form')
            @break
        @case('reviews')
            @include('accounts.reviews-list')
            @break
        @case('reports')
            @include('accounts.reports-list')
            @break
        @case('settings')
            @include(isset($confirmDeletion) ? 'accounts.delete' : 'accounts.settings')
            @break
        @endswitch
    </div>
</div>
@endsection
