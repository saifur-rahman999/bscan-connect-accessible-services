@php
$reportItems = isset($entry) ? [$entry] : $reports;
$reportTypes = \App\Support\Catalogue::terms()['report_types'];
@endphp
@if(isset($entry))<a href="{{ $accountBase }}/reports">{{ $copy['back_reports'] }}</a>@endif
@forelse($reportItems as $report)
@php
$reportText = $report->report;
$category = null;
foreach ($reportTypes as $labels) {
    $prefix = '['.$labels[0]."]\n";
    if (str_starts_with($reportText, $prefix)) {
        $category = $labels[$bn ? 1 : 0];
        $reportText = substr($reportText, strlen($prefix));
        break;
    }
}
@endphp
<article class="content-panel account-record">
    <h2>
        @if(isset($entry)){{ trans('accounts.report_number', ['id' => $report->id], $locale) }}
        @else<a href="{{ $accountBase }}/reports/{{ $report->id }}">{{ trans('accounts.report_number', ['id' => $report->id], $locale) }}</a>@endif
    </h2>
    <p>{{ $localizedTitle($report) ?? $copy['unpublished'] }}</p>
    @if($category)<p>{{ $category }}</p>@endif
    <p><span class="account-status" data-status="{{ $report->closed_at ? 'published' : 'pending' }}">{{ $copy[$report->closed_at ? 'closed' : 'open'] }}</span>
        {{ $copy['submitted'] }} {{ $formatDate($report->created_at) }}
    </p>
    @if(isset($entry))
        <p>{{ $copy['updated'] }} {{ $formatDate(max($report->updated_at, $report->closed_at ?? $report->updated_at)) }}</p>
        <p class="account-record-copy">{{ $reportText }}</p>
        @if($report->title)<a href="/{{ $locale }}/services/{{ $report->offering_id }}">{{ $copy['view_service'] }}</a>@endif
    @endif
</article>
@empty
<div class="content-panel account-empty"><div><p>{{ $copy['no_reports'] }}</p><a href="/{{ $locale }}#services">{{ $copy['explore'] }}</a></div></div>
@endforelse
@if(!isset($entry)) @include('accounts.page-links', ['entries' => $reports, 'label' => $copy['reports']]) @endif
