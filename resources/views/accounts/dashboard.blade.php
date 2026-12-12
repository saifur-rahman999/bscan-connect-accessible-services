@extends('layout')
@php
$copy = trans('accounts', [], $locale);
$bn = $locale === 'bn';
$languagePath = '/account';
$featurePrefs = $member->access_features ?: [];
$localizedTitle = fn ($entry) => $bn ? ($entry->title_bn ?? $entry->title) : $entry->title;
@endphp
@section('title', $copy['account'])
@push('scripts')
<script src="/area-select.js" defer></script>
@endpush
@section('body')
<div class="account-dashboard">
    <div>
        <h1>{{ $copy['account'] }}</h1>
        <p class="account-name">{{ $member->name }} <span>· {{ $member->email }}</span></p>
        <nav class="account-links" aria-label="{{ $copy['account'] }}">
            <a href="#saved-services">{{ $copy['saved'] }}</a>
            <a href="#access-preferences-account">{{ $copy['access_preferences'] }}</a>
            <a href="#my-reviews">{{ $copy['reviews'] }}</a>
            <a href="#my-reports">{{ $copy['reports'] }}</a>
            <a href="#settings">{{ $copy['delete_title'] }}</a>
        </nav>
        @if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
        @if(session()->has('saved_service'))<p role="status" class="notice">{{ $copy['unsave_notice'] }}</p>@endif
        @if($errors->any())
        <div role="alert" class="errors"><strong>{{ $copy['fixed_fields'] }}</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
    </div>
    @unless($member->hasVerifiedEmail())
    <section class="content-panel">
        <h2>{{ $copy['verify_email'] }}</h2>
        <p>{{ $copy['verify_help'] }}</p>
        @if(app()->environment('local') && config('mail.default') === 'log')<p>{{ $copy['local_mail'] }}</p>@endif
        <form method="post" action="/{{ $locale }}/account/verify">@csrf<button class="secondary">{{ $copy['resend'] }}</button></form>
    </section>
    @endunless
    <section id="recommendations" class="content-panel">
        <h2>{{ $copy['recommendations'] }}</h2>
        @if($recommendations->isEmpty())
            <p>{{ ($featurePrefs || $member->preferred_area) ? $copy['recommendation_empty'] : $copy['recommendation_start'] }}</p>
            <a href="#access-preferences-account">{{ $copy['access_preferences'] }}</a>
        @else
            <ul class="saved-entries">
                @foreach($recommendations as $entry)
                <li>
                    <a href="/{{ $locale }}/services/{{ $entry->id }}">{{ $localizedTitle($entry) }}</a>
                    <span>{{ $areas->label($entry->area, $locale) }}</span>
                    @if($entry->is_example)<span>{{ $bn ? 'উদাহরণ' : 'Example listing' }}</span>@endif
                    @if($featurePrefs)<span>{{ trans('accounts.matched_features', ['matched' => $entry->matched_features, 'total' => count($featurePrefs)], $locale) }}</span>@endif
                </li>
                @endforeach
            </ul>
        @endif
    </section>
    <section id="access-preferences-account" class="content-panel">
        <h2>{{ $copy['access_preferences'] }}</h2>
        @if(session('preferences_status'))<p role="status" class="notice">{{ session('preferences_status') }}</p>@endif
        <p>{{ $copy['preferences_help'] }}</p>
        <form class="staff-form" method="post" action="/{{ $locale }}/account/preferences">
            @csrf
            @include('components.area-select', ['areaId' => 'preferred-area', 'areaLabel' => $copy['preferred_area'], 'selectedArea' => $member->preferred_area])
            <fieldset class="account-feature-choices">
                <legend>{{ $copy['features'] }}</legend>
                @foreach($terms['features'] as $key => $labels)
                    <label><input type="checkbox" name="features[]" value="{{ $key }}" @checked(in_array($key, $featurePrefs, true))> {{ $labels[$bn ? 1 : 0] }}</label>
                @endforeach
            </fieldset>
            <button>{{ $copy['save_preferences'] }}</button>
        </form>
    </section>
    <section id="saved-services" class="content-panel">
        <h2>{{ $copy['saved'] }}</h2>
        @if($saved->isEmpty())<p>{{ $copy['nothing_saved'] }}</p>@endif
        <ul class="saved-entries">
            @foreach($saved as $entry)
            <li>
                <a href="/{{ $locale }}/services/{{ $entry->id }}">{{ $localizedTitle($entry) }}</a>
                <form method="post" action="/{{ $locale }}/services/{{ $entry->id }}/unsave">@csrf
                    <input type="hidden" name="from" value="account">
                    <button class="secondary" aria-label="{{ $copy['unsave'] }} · {{ $localizedTitle($entry) }}">{{ $copy['unsave'] }}</button>
                </form>
            </li>
            @endforeach
        </ul>
        @include('accounts.page-links', ['entries' => $saved, 'label' => $copy['saved']])
    </section>
    <section id="my-reviews" class="content-panel">
        <h2>{{ $copy['reviews'] }}</h2>
        @if($reviews->isEmpty())<p>{{ $copy['no_reviews'] }}</p>@endif
        <ul class="saved-entries">
            @foreach($reviews as $entry)
            <li>
                @if($entry->title)<a href="/{{ $locale }}/services/{{ $entry->offering_id }}#community-reviews">{{ $localizedTitle($entry) }}</a>
                @else<span>{{ $copy['unpublished'] }}</span>@endif
                <span>{{ $entry->rating }} / 5 · {{ $copy[$entry->status] }}</span>
            </li>
            @endforeach
        </ul>
        @include('accounts.page-links', ['entries' => $reviews, 'label' => $copy['reviews']])
    </section>
    <section id="my-reports" class="content-panel">
        <h2>{{ $copy['reports'] }}</h2>
        @if($reports->isEmpty())<p>{{ $copy['no_reports'] }}</p>@endif
        <ul class="saved-entries">
            @foreach($reports as $entry)
            <li>
                <strong>{{ trans('accounts.report_number', ['id' => $entry->id], $locale) }}</strong>
                @if($entry->title)<a href="/{{ $locale }}/services/{{ $entry->offering_id }}">{{ $localizedTitle($entry) }}</a>
                @else<span>{{ $copy['unpublished'] }}</span>@endif
                <span>{{ $entry->closed_at ? $copy['closed'] : $copy['open'] }}</span>
            </li>
            @endforeach
        </ul>
        @include('accounts.page-links', ['entries' => $reports, 'label' => $copy['reports']])
    </section>
    <section id="settings" class="content-panel">
        <details @if($errors->has('password')) open @endif>
            <summary>{{ $copy['delete_title'] }}</summary>
            <p>{{ $copy['delete_help'] }}</p>
            <form class="staff-form" method="post" action="/{{ $locale }}/account/delete">
                @csrf
                <label for="delete-password">{{ $copy['delete_current'] }}</label>
                <input id="delete-password" type="password" name="password" autocomplete="current-password" @error('password') aria-invalid="true" @enderror required>
                <button class="secondary">{{ $copy['delete_confirm'] }}</button>
            </form>
        </details>
    </section>
</div>
@endsection
