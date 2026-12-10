@extends('staff.layout')
@section('title','Provider form intake')
@section('staff')
<p>Import a Google Forms CSV into the private review queue. Imported answers require a reviewer to confirm the relevant place and permission.</p>
<form class="staff-form" action="/staff/evidence" method="post" enctype="multipart/form-data">@csrf
<label for="csv">Google Forms CSV (up to 500 rows)</label><input type="file" id="csv" name="csv" accept=".csv,text/csv" required><button>Stage responses</button></form>
@if($record)
<h2>Response {{ $record->id }}</h2>
<dl>@foreach($privateAnswers as $question=>$answer)<dt>{{ $question }}</dt><dd>{{ $answer }}</dd>@endforeach</dl>
<form class="staff-form" method="post" action="/staff/evidence/{{ $record->id }}">@csrf
<label for="place">Place</label><select name="place_id" id="place" required><option value="">Choose a place</option>@foreach($places as $place)<option value="{{ $place->id }}" @selected($place->id===$record->place_id)>{{ $place->name }} ({{ $place->area }})</option>@endforeach</select>
<label for="publication">Publication permission</label><select name="publication" id="publication">@foreach(['pending','allowed','declined'] as $status)<option @selected($status===$record->publication)>{{ $status }}</option>@endforeach</select>
<button>Save review</button></form>
@endif
<h2>Review queue</h2><ul>@foreach($rows as $row)<li><a href="?response={{ $row->id }}">Response {{ $row->id }}</a> · {{ $row->publication }}</li>@endforeach</ul>
@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">Previous responses</a>@endif
@if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Next responses</a>@endif
@endsection
