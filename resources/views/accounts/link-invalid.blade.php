@extends('layout')
@php
$copy = trans('accounts', [], $locale);
$languagePath = $linkType === 'reset' ? '/forgot-password' : '/account/settings';
@endphp
@section('title', $copy['invalid_link_title'])
@section('body')
<section class="content-panel auth-panel">
    <h1>{{ $copy['invalid_link_title'] }}</h1>
    <p>{{ $copy['invalid_link'] }}</p>
    <a href="/{{ $locale }}{{ $languagePath }}">{{ $copy[$linkType === 'reset' ? 'request_reset' : 'settings'] }}</a>
</section>
@endsection
