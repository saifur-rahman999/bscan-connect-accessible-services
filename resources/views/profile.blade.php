@extends('layout')
@php($bn=$locale==='bn')
@section('title',$title)
@section('body')
<a href="/{{ $locale }}">{{ $bn?'সব সেবা':'All services' }}</a>
<h1>{{ $title }}</h1>
<h2>{{ $bn?'প্রকাশিত সেবা':'Published services' }}</h2>
@foreach($list as $item)
<article>
<h3><a href="/{{ $locale }}/services/{{ $item->id }}">{{ $bn?($item->title_bn??$item->title):$item->title }}</a></h3>
<p>{{ $bn?($item->branch_bn??$item->branch):$item->branch }} · {{ $item->area }}</p>
@include('rating')
</article>
@endforeach
@if($list->previousPageUrl())<a href="{{ $list->previousPageUrl() }}">{{ $bn?'আগের পাতা':'Previous page' }}</a>@endif
@if($list->nextPageUrl())<a href="{{ $list->nextPageUrl() }}">{{ $bn?'পরের পাতা':'Next page' }}</a>@endif
@endsection
