@php
$language = $bn ? 1 : 0;
$choices = [];
if (filled($filters['query'] ?? null)) {
    $choices[] = ['query', '', ($bn ? 'খোঁজা হয়েছে ' : 'Search term ').'“'.$filters['query'].'”'];
}
foreach (['category' => 'categories', 'subcategory' => 'entertainment'] as $filter => $taxonomy) {
    if (isset($terms[$taxonomy][$filters[$filter] ?? ''])) {
        $choices[] = [$filter, '', $terms[$taxonomy][$filters[$filter]][$language]];
    }
}
if (filled($filters['area'] ?? null)) {
    $choices[] = ['area', '', ($bn ? 'এলাকা ' : 'Area ').$areas->label($filters['area'], $locale)];
}
if (isset($topics[$filters['topic'] ?? ''])) {
    $choices[] = ['topic', '', $topics[$filters['topic']]['labels'][$language]];
}
if (filled($filters['age'] ?? null)) {
    $choices[] = ['age', '', ($bn ? 'বয়স ' : 'Age ').$filters['age']];
}
if (filled($filters['min_score'] ?? null)) {
    $choices[] = ['min_score', '', ($bn ? 'সেবাস্থলের সর্বনিম্ন প্রবেশগম্যতা রেটিং ' : 'Minimum location accessibility rating ').($filters['min_score'] / 2).' / 5'];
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
        $choices[] = [$filter, $feature, $label.$terms['features'][$feature][$language]];
    }
}
foreach ($filters['needs'] ?? [] as $need) {
    $choices[] = ['needs', $need, ($bn ? 'প্রয়োজন · ' : 'Access need · ').$terms['access_needs'][$need]['label'][$language]];
}
if (!empty($filters['verified'])) {
    $choices[] = ['verified', '', $bn ? 'বি-স্ক্যান যাচাইকৃত' : 'Verified by B-SCAN'];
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
    <ul role="list">
        @foreach($choices as [$key, $value, $label])
        <li>
            <form method="post" action="/{{ $locale }}/clear">
                @csrf
                <input type="hidden" name="feature" value="{{ $value }}">
                <button class="filter-chip" name="remove" value="{{ $key }}" aria-label="{{ $bn ? 'ফিল্টার সরান · ' : 'Remove filter · ' }}{{ $label }}">{{ $label }} <span aria-hidden="true">×</span></button>
            </form>
        </li>
        @endforeach
    </ul>
</section>
