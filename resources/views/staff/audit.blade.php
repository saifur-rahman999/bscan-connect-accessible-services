@extends('staff.layout')
@section('title','Accessibility assessments')
@section('staff')
<form class="staff-form" method="get" action="/staff/audit"><label for="place-picker">Place</label>
<select id="place-picker" name="place" required><option value="">Choose a place</option>@foreach($places as $place)<option value="{{ $place->id }}" @selected($placeId===$place->id)>{{ $place->name }} ({{ $place->area }})</option>@endforeach</select><button>Open place</button></form>
@if($placeId)
<h2>Approve an assessment revision</h2>
<p>Record every finding that this revision should publish. Blank answers clear the corresponding finding.</p>
<form class="staff-form" method="post" action="/staff/audit">@csrf
<input type="hidden" name="place" value="{{ $placeId }}"><input type="hidden" name="previous" value="{{ $previous }}">
<label for="method">Assessment method</label><select id="method" name="method"><option value="form" @selected(old('method')==='form')>Form review</option><option value="visit" @selected(old('method')==='visit')>On-site audit</option></select>
<label for="assessed">Assessment date</label><input id="assessed" type="date" name="assessed" value="{{ old('assessed') }}" required>
<label for="expires">Valid through</label><input id="expires" type="date" name="expires" value="{{ old('expires') }}" required>
<label for="half_stars">Rating</label><select id="half_stars" name="half_stars"><option value="">Unrated</option>@foreach(range(6,10) as $score)<option value="{{ $score }}" @selected((string)old('half_stars')===(string)$score)>{{ $score/2 }} out of 5</option>@endforeach</select>
<label for="rubric_version">B-SCAN rubric version</label><input name="rubric_version" id="rubric_version" value="{{ old('rubric_version') }}" required>
<label for="evidence_id">Reviewed form response (optional)</label><select name="evidence_id" id="evidence_id"><option value="">Evidence recorded separately</option>
@foreach($sources as $source)<option value="{{ $source->id }}" @selected((string)old('evidence_id')===(string)$source->id)>Response {{ $source->id }} · {{ $source->reviewed_at }}</option>@endforeach</select>
<label for="rationale">Private evidence and rating rationale</label><textarea name="rationale" id="rationale" required>{{ old('rationale') }}</textarea>
@foreach($offerings as $offering)
<fieldset><legend>{{ $offering->title }}</legend>
@foreach($features as $key=>$label)
@php($field='findings['.$offering->id.']['.$key.']')
@php($old='findings.'.$offering->id.'.'.$key.'.')
<label for="f-{{ $offering->id }}-{{ $key }}">{{ $label[0] }}</label>
<select name="{{ $field }}[state]" id="f-{{ $offering->id }}-{{ $key }}"><option value="">Unrecorded</option>@foreach(['available','unavailable','conditional','unknown','na'] as $state)<option @selected(old($old.'state')===$state) value="{{ $state }}">{{ $state==='na'?'Not applicable':ucfirst($state) }}</option>@endforeach</select>
<label for="n-{{ $offering->id }}-{{ $key }}">Public note for {{ $label[0] }}</label><input name="{{ $field }}[note]" id="n-{{ $offering->id }}-{{ $key }}" value="{{ old($old.'note') }}">
@endforeach</fieldset>
@endforeach
<button>Approve and publish</button></form>
@if($previous)<form method="post" action="/staff/audit/{{ $placeId }}/suspend">@csrf<button class="secondary">Suspend current assessment</button></form>@endif
<h2>Assessment history</h2><ul>@foreach($history as $assessment)<li>{{ $assessment->assessed }} · {{ $assessment->method==='visit'?'On-site audit':'Form review' }} · {{ $assessment->half_stars===null?'Unrated':$assessment->half_stars/2 }} · {{ $assessment->reviewer }} @if($assessment->id===$previous)(Approved)@endif</li>@endforeach</ul>
@endif
@endsection
