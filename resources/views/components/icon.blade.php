@php
$icons = [
    'brand' => '<path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'microphone' => '<rect x="9" y="2" width="6" height="13" rx="3"/><path d="M5 10v2a7 7 0 0 0 14 0v-2m-7 9v3m-3 0h6"/>',
    'conversation' => '<path d="M21 4H3v13h4v4l5-4h9V4Z"/><path d="M7 8h10M7 12h7"/>',
    'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>',
    'back' => '<path d="M20 12H5m6-6-6 6 6 6"/>',
    'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>',
    'education' => '<path d="m2 9 10-5 10 5-10 5-10-5Zm4 2v5c3 3 9 3 12 0v-5m3-1v6"/>',
    'health' => '<path d="M20.8 8.2c0 4.6-8.8 10.8-8.8 10.8S3.2 12.8 3.2 8.2C3.2 4.6 8 3.5 12 7c4-3.5 8.8-2.4 8.8 1.2Z"/><path d="M4 12h4l1.5-2.5 2 5 2-2.5H20"/>',
    'employment' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M3 12a20 20 0 0 0 18 0m-9 1v2"/>',
    'training' => '<rect x="4" y="4" width="16" height="12" rx="1"/><path d="M2 20h20m-13-9 2 2 4-4"/>',
    'entertainment' => '<path d="M3 8h18v10H3V8Zm0 0-1-4 17-2 1 4L3 8Zm4-5 3 4m4-5 3 4"/><path d="m10 10 5 3-5 3v-6Z"/>',
    'sports' => '<path d="M8 21h8m-4-4v4M8 4h8v7c0 3-4 5-4 5s-4-2-4-5V4Zm0 2H4v2c0 2 2 4 4 4m8-6h4v2c0 2-2 4-4 4"/>',
    'legal-aid' => '<path d="M12 3v17m-6 1h12M4 7h16M6 7l-3 7h6L6 7Zm12 0-3 7h6l-3-7Z"/>',
    'accommodation' => '<path d="M3 18V7m0 8h18v5m0-5v-3a2 2 0 0 0-2-2h-8v5M3 20v-5"/><circle cx="7" cy="11" r="2"/>',
    'filter' => '<path d="M4 6h16M4 12h16M4 18h16"/><path d="M8 4v4m8 2v4m-5 2v4"/>',
    'check' => '<path d="m5 12 4 4L19 6"/>',
    'shield' => '<path d="m12 3 7 3v5c0 4-3 7-7 10-4-3-7-6-7-10V6l7-3Z"/><path d="m9 12 2 2 4-4"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
    'building' => '<path d="M4 21h16M6 21V5h12v16m-8-11h.01m4 0h.01m-4 4h.01m4 0h.01m-4 7v-3h4v3"/>',
    'external' => '<path d="M14 4h6v6m0-6-9 9m6 0v6H5V7h6"/>',
];
@endphp
<svg aria-hidden="true" focusable="false" class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$name] ?? $icons['info'] !!}</svg>
