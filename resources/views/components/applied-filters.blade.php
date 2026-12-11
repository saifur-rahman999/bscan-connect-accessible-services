@php
$language = $bn ? 1 : 0;
$choices = [];
if (filled($filters['query'] ?? null)) {
    $choices[] = ($bn ? 'খোঁজা হয়েছে ' : 'Search term ').'“'.$filters['query'].'”';
}
foreach (['category' => 'categories', 'subcategory' => 'entertainment'] as $filter => $taxonomy) {
    if (isset($terms[$taxonomy][$filters[$filter] ?? ''])) {
        $choices[] = $terms[$taxonomy][$filters[$filter]][$language];
    }
}
if (filled($filters['area'] ?? null)) {
    $choices[] = ($bn ? 'এলাকা ' : 'Area ').$areas->label($filters['area'], $locale);
}
if (isset($topics[$filters['topic'] ?? ''])) {
    $choices[] = $topics[$filters['topic']]['labels'][$language];
}
if (filled($filters['age'] ?? null)) {
    $choices[] = ($bn ? 'বয়স ' : 'Age ').$filters['age'];
}
if (filled($filters['min_score'] ?? null)) {
    $choices[] = ($bn ? 'সর্বনিম্ন প্রবেশগম্যতা রেটিং ' : 'Minimum accessibility rating ').($filters['min_score'] / 2).' / 5';
}
$accessChoices = [
    'required' => $bn ? 'আবশ্যক · ' : 'Required · ',
    'preferred' => $bn ? 'পছন্দের · ' : 'Preferred · ',
];
foreach ($accessChoices as $filter => $label) {
    foreach ($filters[$filter] ?? [] as $feature) {
        if ($filter === 'preferred' && in_array($feature, $filters['required'] ?? [], true)) {
            continue;
        }
        $choices[] = $label.$terms['features'][$feature][$language];
    }
}
foreach ($filters['needs'] ?? [] as $need) {
    $choices[] = ($bn ? 'প্রয়োজন · ' : 'Access need · ').$terms['access_needs'][$need]['label'][$language];
}
@endphp
<section class="applied-filters" aria-labelledby="applied-heading">
    <div class="applied-heading">
        <h3 id="applied-heading">{{ $bn ? 'বেছে নেওয়া ফিল্টার' : 'Applied filters' }}</h3>
        <form method="post" action="/{{ $locale }}/clear">
            @csrf
            <button class="text-button">{{ $bn ? 'সব মুছুন' : 'Clear all' }}</button>
        </form>
    </div>
    <ul role="list">@foreach($choices as $choice)<li>{{ $choice }}</li>@endforeach</ul>
</section>
