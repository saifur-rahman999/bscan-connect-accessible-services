@extends('layout')
@php($bn=$locale==='bn')
@section('title',$bn?'সেবা খুঁজুন':'Find services')
@section('body')
<h1>{{ $bn?'আপনার প্রয়োজনের সেবা খুঁজুন':'Find services that meet your needs' }}</h1>
<p>{{ $bn?'ঢাকা ও আশপাশের এলাকায় সেবা এবং প্রবেশগম্যতা দেখুন।':'Explore services and accessibility in Dhaka and nearby areas.' }}</p>
@if($errors->any())<div role="alert" class="errors"><h2>{{ $bn?'অনুসন্ধানের তথ্য যাচাই করুন':'Check your search choices' }}</h2><ul>@foreach($errors->all() as $error)<li lang="en">{{ $error }}</li>@endforeach</ul></div>@endif
<div class="grid"><aside><form method="post" action="/{{ $locale }}/search">@csrf
<label for="query">{{ $bn?'সেবা বা প্রতিষ্ঠানের নাম':'Service or organization name' }}</label><input id="query" type="search" name="query" maxlength="160" value="{{ old('query',$filters['query']??'') }}">
<label>{{ $bn?'সেবার ধরন':'Service category' }}<select name="category"><option value="">{{ $bn?'সব':'All' }}</option>@foreach($terms['categories'] as $key=>$names)<option value="{{ $key }}" @selected(($filters['category']??'')===$key)>{{ $names[$bn?1:0] }}</option>@endforeach</select></label>
<label>{{ $bn?'বিনোদনের ধরন':'Entertainment subcategory' }}<select name="subcategory"><option value="">{{ $bn?'সব':'All' }}</option>@foreach($terms['entertainment'] as $key=>$names)<option value="{{ $key }}" @selected(($filters['subcategory']??'')===$key)>{{ $names[$bn?1:0] }}</option>@endforeach</select></label>
<label>{{ $bn?'এলাকা':'Area' }}<select name="area"><option value="">{{ $bn?'সব':'All' }}</option>@foreach($areas as $area)<option @selected(($filters['area']??'')===$area)>{{ $area }}</option>@endforeach</select></label>
<label for="min-score">{{ $bn?'সর্বনিম্ন রেটিং':'Minimum rating' }}</label>
<select name="min_score" id="min-score"><option value="">{{ $bn?'যেকোনো':'Any' }}</option>@foreach(range(6,10) as $score)<option value="{{ $score }}" @selected((string)($filters['min_score']??'')===(string)$score)>{{ $score/2 }} / 5</option>@endforeach</select>
<details @if(!empty($filters['needs'])) open @endif>
<summary>{{ $bn?'প্রয়োজনের ধরন (ঐচ্ছিক)':'Access needs (optional)' }}</summary>
<fieldset><legend>{{ $bn?'যে বিষয়ে সহায়তা প্রয়োজন':'Areas where you need support' }}</legend>
@foreach($terms['access_needs'] as $need=>$itemNeed)<label class="choice"><input type="checkbox" name="needs[]" value="{{ $need }}" @checked(in_array($need,$filters['needs']??[]))>{{ $itemNeed['label'][$bn?1:0] }}</label>@endforeach
</fieldset>
<p>{{ $bn?'পছন্দ প্রয়োগ করলে সম্ভাব্য সুবিধার পরামর্শ দেখাবে।':'Apply your choices to see suggested features. Select the features you want to filter by.' }}</p></details>
@if($suggested)<p>{{ $bn?'আপনার জন্য প্রস্তাবিত সুবিধা':'Suggested features' }}</p><ul>@foreach($suggested as $name)<li>{{ $terms['features'][$name][$bn?1:0] }}</li>@endforeach</ul>@endif
<fieldset><legend>{{ $bn?'আবশ্যক সুবিধা':'Required access features' }}</legend>@foreach($terms['features'] as $key=>$names)<label class="choice"><input name="required[]" type="checkbox" value="{{ $key }}" @checked(in_array($key,$filters['required']??[]))>{{ $names[$bn?1:0] }}</label>@endforeach</fieldset>
<details><summary>{{ $bn?'পছন্দের সুবিধা':'Preferred access features' }}</summary>
<fieldset><legend>{{ $bn?'থাকলে ভালো':'Good to have' }}</legend>@foreach($terms['features'] as $key=>$names)<label class="choice"><input name="preferred[]" type="checkbox" value="{{ $key }}" @checked(in_array($key,$filters['preferred']??[]))>{{ $names[$bn?1:0] }}</label>@endforeach</fieldset></details>
<button>{{ $bn?'সেবা খুঁজুন':'Find services' }}</button></form><form method="post" action="/{{ $locale }}/clear">@csrf<button class="secondary">{{ $bn?'পছন্দ মুছুন':'Clear choices' }}</button></form></aside>
<section><h2>{{ $bn?'সেবাসমূহ':'Services' }}</h2>@forelse($results as $item)<article><small>{{ $terms['categories'][$item->category][$bn?1:0] }}</small><h3><a href="/{{ $locale }}/services/{{ $item->id }}">{{ $bn?($item->title_bn??$item->title):$item->title }}</a></h3><p>{{ $bn?($item->provider_bn??$item->provider):$item->provider }} · {{ $bn?($item->branch_bn??$item->branch):$item->branch }} · {{ $item->area }}</p>@if(!empty($filters['required']))<p>{{ $bn?'নিশ্চিত আবশ্যক সুবিধা':'Confirmed required features' }}</p><ul>@foreach($filters['required'] as $feature)<li>{{ $terms['features'][$feature][$bn?1:0] }}</li>@endforeach</ul>@endif
@include('rating')</article>@empty<p>{{ $bn?'এই পছন্দ অনুযায়ী কোনো প্রকাশিত সেবা পাওয়া যায়নি।':'No published services match these choices.' }}</p>@endforelse
@if($results->previousPageUrl())<a href="{{ $results->previousPageUrl() }}">{{ $bn?'আগের পাতা':'Previous page' }}</a>@endif
@if($results->nextPageUrl())<a href="{{ $results->nextPageUrl() }}">{{ $bn?'পরের পাতা':'Next page' }}</a>@endif</section></div>@endsection
