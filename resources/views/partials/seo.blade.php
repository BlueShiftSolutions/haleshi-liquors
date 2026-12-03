<link rel="canonical" href="{{ $seo['url'] }}">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ $seo['url'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:site_name" content="{{ $seo['brand'] }}">
@if ($seo['image'])
    <meta property="og:image" content="{{ $seo['image']['url'] }}">
    <meta property="og:image:alt" content="{{ $seo['image']['alt'] }}">
@endif
@if ($seo['jsonLd'])
    <script type="application/ld+json">{!! json_encode($seo['jsonLd'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
@endif
