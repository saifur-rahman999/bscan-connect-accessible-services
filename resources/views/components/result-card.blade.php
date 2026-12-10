@php
$required = $filters['required'] ?? [];
$available = isset($confirmed[$item->id]) ? $confirmed[$item->id]->pluck('feature')->all() : [];
$shownFeatures = $required ?: array_slice(array_values(array_intersect(array_keys($terms['features']), $available)), 0, 3);
@endphp
<article class="result-card">
    @if(isset($terms['categories'][$item->category]))
    <p class="category-label category-tag" data-category="{{ $item->category }}">
        @include('components.icon', ['name' => $item->category])
        {{ $terms['categories'][$item->category][$bn ? 1 : 0] }}
    </p>
    @endif
    <h3><a class="result-title" href="/{{ $locale }}/services/{{ $item->id }}">
        {{ $bn ? ($item->title_bn ?? $item->title) : $item->title }}
        <span class="card-arrow">@include('components.icon', ['name' => 'arrow'])</span>
    </a></h3>
    <p class="provider-name">{{ $bn ? ($item->provider_bn ?? $item->provider) : $item->provider }}</p>
    <p class="branch-line">@include('components.icon', ['name' => 'pin'])
        <span>{{ $bn ? ($item->branch_bn ?? $item->branch) : $item->branch }} · {{ $item->area }}</span>
    </p>
    @if(filled($filters['age'] ?? null))<p class="age-note">@include('components.age-limits')</p>@endif
    @if($shownFeatures)
    <p class="feature-caption">{{ $required
        ? ($bn ? 'নিশ্চিত আবশ্যক সুবিধা' : 'Confirmed required features')
        : ($bn ? 'নিশ্চিত প্রবেশগম্যতার সুবিধা' : 'Confirmed access features') }}</p>
    <ul class="feature-pills" role="list">
        @foreach($shownFeatures as $feature)
        <li>@include('components.icon', ['name' => 'check']) {{ $terms['features'][$feature][$bn ? 1 : 0] }}</li>
        @endforeach
    </ul>
    @endif
    @include('rating')
</article>
