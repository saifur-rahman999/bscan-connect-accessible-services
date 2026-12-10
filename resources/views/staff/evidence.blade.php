@extends('staff.layout')
@section('title','Provider form intake')
@section('staff')
<p>Import a Google Forms CSV into the private review queue. Imported answers require a reviewer to confirm the relevant place and permission.</p>
<form class="staff-form" action="/staff/evidence" method="post" enctype="multipart/form-data">@csrf
<label for="csv">Google Forms CSV (up to 500 rows)</label><input type="file" id="csv" name="csv" accept=".csv,text/csv" required><button>Stage responses</button></form>
@if($record)
<h2>Response {{ $record->id }}</h2>
<h3>Form summary</h3>
<dl>
@if($summary['place'])<dt>Reported place or branch</dt><dd lang="bn">{{ $summary['place'] }}</dd>@endif
@if($summary['district'])<dt>Reported district</dt><dd lang="bn">{{ $summary['district'] }}</dd>@endif
@if($summary['address'])<dt>Reported address</dt><dd lang="bn">{{ $summary['address'] }}</dd>@endif
@if($summary['category'])<dt>Primary service</dt><dd>{{ $terms['categories'][$summary['category']][0] }}</dd>@endif
@if($summary['entertainment'])<dt>Entertainment subcategory</dt><dd>{{ $terms['entertainment'][$summary['entertainment']][0] }}</dd>@endif
<dt>Reported publication permission</dt><dd>{{ ucfirst($summary['publication']) }}</dd>
<dt>Reported permission to follow up</dt><dd>{{ ucfirst($summary['follow_up']) }}</dd>
</dl>
@if($summary['conflicts'])
<p>Repeated questions contain conflicting answers. Check the source before relying on a suggestion.</p>
@endif
<h3>Accessibility suggestions for review</h3>
<p>These apply only to the primary service named on the form. Staff must verify each finding before it can appear in search.</p>
<ul>@foreach($summary['suggestions'] as $feature=>$state)<li>{{ $terms['features'][$feature][0] }} · {{ ucfirst($state) }}</li>@endforeach</ul>
<details><summary>View private response and all answered questions</summary>
<dl>@foreach($privateAnswers as $answer)
@if(filled($answer['answer']))<dt lang="bn">{{ $answer['question'] }}</dt><dd>{{ $answer['answer'] }}</dd>@endif
@endforeach</dl></details>
<form class="staff-form" method="post" action="/staff/evidence/{{ $record->id }}">@csrf
<label for="place">Place</label><select name="place_id" id="place" required><option value="">Choose a place</option>@foreach($places as $place)<option value="{{ $place->id }}" @selected($place->id===$record->place_id)>{{ $place->name }} ({{ $place->area }})</option>@endforeach</select>
<label for="publication">Publication permission</label><select name="publication" id="publication">@foreach(['pending','allowed','declined'] as $status)<option @selected($status===$record->publication)>{{ $status }}</option>@endforeach</select>
<button>Save review</button></form>
@endif
<h2>Review queue</h2><ul>@foreach($rows as $row)<li><a href="?response={{ $row->id }}">Response {{ $row->id }}</a> · {{ $row->publication }}</li>@endforeach</ul>
@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">Previous responses</a>@endif
@if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">Next responses</a>@endif
@endsection
