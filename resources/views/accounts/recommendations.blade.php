<section id="recommendations" aria-label="{{ $copy['recommendations'] }}">
    @if($accountPage === 'overview') <h2>{{ $copy['recommendations'] }}</h2> @endif
    @if($recommendations->isEmpty())
        <div class="content-panel account-empty">
            @include('components.icon', ['name' => 'filter'])
            <div>
                <p>{{ ($featurePrefs || $member->preferred_area) ? $copy['recommendation_empty'] : $copy['recommendation_start'] }}</p>
                <div class="account-links"><a href="{{ $accountBase }}/preferences">{{ $copy['access_preferences'] }}</a><a href="/{{ $locale }}#services">{{ $copy['explore'] }}</a></div>
            </div>
        </div>
    @else
        <div class="account-service-grid">
            @foreach($recommendations as $item)
                <div class="account-service-item">
                    @include('components.result-card', ['cardIdPrefix' => 'recommended', 'criteria' => ['preferred' => $featurePrefs]])
                    <p class="account-match">
                        @if($member->preferred_area) @include('components.icon', ['name' => 'pin']) {{ $copy['area_match'] }} @endif
                        @if($featurePrefs) {{ trans('accounts.matched_features', ['matched' => $item->matched_features, 'total' => count($featurePrefs)], $locale) }} @endif
                    </p>
                    @include('accounts.save-action', ['returnSource' => $accountPage === 'overview' ? 'overview' : 'recommendations'])
                </div>
            @endforeach
        </div>
        <div class="account-links">
            @if($accountPage === 'overview')<a href="{{ $accountBase }}/recommendations">{{ $copy['all_recommendations'] }}</a>@endif
            <a href="{{ $accountBase }}/preferences">{{ $copy['access_preferences'] }}</a>
        </div>
    @endif
</section>
