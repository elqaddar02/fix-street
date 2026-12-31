{{-- What WhatsApp, Facebook and search engines show for a link to this page. --}}
@php
    $shareDescription = $description ?? __('Report street problems and help improve your city with Madinup.');
@endphp
<meta name="description" content="{{ $shareDescription }}">
<meta property="og:site_name" content="Madinup">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ Str::beforeLast($title ?? 'Madinup', ' - Madinup') }}">
<meta property="og:description" content="{{ $shareDescription }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $image ?? asset('assets/share-card.png') }}">
<meta name="twitter:card" content="summary_large_image">
