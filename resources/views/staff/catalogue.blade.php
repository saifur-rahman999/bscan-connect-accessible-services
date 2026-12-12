@extends('staff.layout')
@section('title',ucfirst($table))
@section('staff')
<h2>{{ $record?'Edit record '.$record->id:'Add record' }}</h2>
<form class="staff-form" method="post" action="/staff/catalogue/{{ $table }}">@csrf
@if($record)<input type="hidden" name="id" value="{{ $record->id }}">@endif
@foreach($fields as $field)
@php($value=old($field,$record?->{$field}))
<label for="{{ $field }}">{{ ucfirst(str_replace('_',' ',$field)) }}</label>
@if($field==='map_embed')<p id="map-hint">Use the URL from the Google Maps Share or Embed option.</p>@endif
@if(in_array($field,['consent','active'],true))
<select id="{{ $field }}" name="{{ $field }}"><option value="0">No</option><option value="1" @selected((string)$value==='1')>Yes</option></select>
@elseif(in_array($field,['category','subcategory'],true))
<select id="{{ $field }}" name="{{ $field }}"><option value="">Choose an option</option>@foreach($terms[$field==='category'?'categories':'entertainment'] as $key=>$label)<option value="{{ $key }}" @selected($value===$key)>{{ $label[0] }}</option>@endforeach</select>
@elseif(in_array($field,['details','details_bn','activities','activities_bn','preparation','preparation_bn','eligibility','booking'],true))
<textarea id="{{ $field }}" name="{{ $field }}">{{ $value }}</textarea>
@elseif(in_array($field,['min_age','max_age'],true))
@if($field==='min_age')<p id="age-hint">Enter the provider's published age limits in years. Leave a limit blank if it is unspecified.</p>@endif
<input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="120" value="{{ $value }}" aria-describedby="age-hint">
@else
<input @if($field==='map_embed') aria-describedby="map-hint" @endif id="{{ $field }}" name="{{ $field }}" value="{{ $value }}" type="{{ str_ends_with($field,'_id')?'number':'text' }}">
@endif
@endforeach
<button>Save record</button></form>
@if($record)<p><a href="/staff/catalogue/{{ $table }}">Add a new record</a></p>@endif
<h2>Existing records</h2>
<ul>@foreach($rows as $row)<li><a href="?edit={{ $row->id }}">{{ $row->id }} · {{ $row->name ?? $row->title ?? ('Place '.$row->place_id.' / Service '.$row->service_id) }}</a>
@if(isset($row->archived_at)) (Archived) @elseif($table!=='offerings')
<form class="inline" method="post" action="/staff/catalogue/{{ $table }}/{{ $row->id }}/archive">@csrf<button class="secondary">Archive record {{ $row->id }}</button></form>@endif</li>@endforeach</ul>
@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">Previous records</a>@endif
@if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Next records</a>@endif
@endsection
