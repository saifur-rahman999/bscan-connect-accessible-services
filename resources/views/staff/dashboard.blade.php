@extends('staff.layout')
@section('title','B-SCAN staff dashboard')
@section('staff')
<ul>@foreach($counts as $table=>$count)<li><a href="/staff/catalogue/{{ $table }}">{{ ucfirst($table) }}</a> ({{ $count }})</li>@endforeach</ul>
@if(in_array(auth()->user()->role,['admin','reviewer'],true))<p><a href="/staff/audit">Review accessibility assessments</a> · <a href="/staff/evidence">Provider form intake</a> · <a href="/staff/reviews">Moderate community reviews</a></p>@endif
<h2>Open corrections</h2>
@forelse($corrections as $correction)
<article><h3>Correction {{ $correction->id }} for offering {{ $correction->offering_id }}</h3><p>{{ $correction->report }}</p>
@if($correction->reply_contact)<p>Reply contact {{ Illuminate\Support\Facades\Crypt::decryptString($correction->reply_contact) }}</p>@endif
<form method="post" action="/staff/corrections/{{ $correction->id }}/close">@csrf<button>Close correction {{ $correction->id }}</button></form></article>
@empty<p>No open corrections.</p>@endforelse
@endsection
