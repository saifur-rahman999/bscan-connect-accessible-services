@php
$cardFilters = $criteria ?? $filters ?? [];
$branchId = ($cardIdPrefix ?? 'result').'-branch-'.$item->id;
$required = $cardFilters['required'] ?? [];
$available = isset($confirmed[$item->id]) ? $confirmed[$item->id]->pluck('feature')->all() : [];
$matchedPreferences = array_values(array_diff(array_intersect($cardFilters['preferred'] ?? [], $available), $required));
$shownFeatures = array_values(array_unique([
    ...$required, ...$matchedPreferences,
    ...(!$required ? array_slice(array_values(array_intersect(array_keys($terms['features']), $available)), 0, 3) : []),
]));
@endphp
<article class="result-card" data-category="{{ $item->category }}">
    <div class="result-card-body">
    @if(isset($terms['categories'][$item->category]))
    <div class="card-category-row">
        <p class="category-label category-tag">
            @include('components.icon', ['name' => $item->category]) {{ $terms['categories'][$item->category][$bn ? 1 : 0] }}
        </p>
        @if($item->subcategory && isset($terms['entertainment'][$item->subcategory]))
        <p class="card-subcategory">{{ $terms['entertainment'][$item->subcategory][$bn ? 1 : 0] }}</p>
        @endif
    </div>
    @endif
    <h3><a class="result-title" href="/{{ $locale }}/services/{{ $item->id }}" aria-describedby="{{ $branchId }}">
        {{ $bn ? ($item->title_bn ?? $item->title) : $item->title }}
        <span class="card-arrow">@include('components.icon', ['name' => 'arrow'])</span>
    </a></h3>
    <p class="provider-name">{{ $bn ? ($item->provider_bn ?? $item->provider) : $item->provider }}</p>
    <p class="branch-line" id="{{ $branchId }}">@include('components.icon', ['name' => 'pin'])
        <span>{{ $bn ? ($item->branch_bn ?? $item->branch) : $item->branch }} · {{ isset($areas) ? $areas->label($item->area, $locale) : $item->area }}</span>
    </p>
    @if(filled($cardFilters['age'] ?? null))<p class="age-note">@include('components.age-limits')</p>@endif
    @if($shownFeatures)
    <div class="card-access">
    <p class="feature-caption">{{ $required && !$matchedPreferences
        ? ($bn ? 'নিশ্চিত আবশ্যক সুবিধা' : 'Confirmed required features')
        : ($bn ? 'নিশ্চিত প্রবেশগম্যতার সুবিধা' : 'Confirmed access features') }}</p>
    <ul class="feature-pills" role="list">
        @foreach($shownFeatures as $feature)
        <li>@include('components.icon', ['name' => 'check']) {{ $terms['features'][$feature][$bn ? 1 : 0] }}</li>
        @endforeach
    </ul>
    </div>
    @elseif(isset($confirmed))
    <p class="card-access-empty">{{ $bn ? 'নিশ্চিত সুবিধার তথ্য প্রকাশিত হয়নি' : 'Confirmed access features have yet to be published' }}</p>
    @endif
    </div>
    <div class="card-assessment">
        <p class="rating-label">{{ $bn ? 'প্রবেশগম্যতা রেটিং' : 'Location Accessibility Rating' }}</p>
        @include('rating')
        @if(($directoryCard ?? false) && $member)
            @include('accounts.save-action', ['returnSource' => 'directory'])
        @endif
    </div>
</article>
