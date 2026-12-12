@php
    $pwaTenant = app(\App\Services\CurrentTenant::class)->get();
    $pwaPlatformName = config('app.platform_name', 'ShopManager');
    $pwaAppTitle = $pwaTitle ?? ($pwaTenant ? $pwaTenant->setting('branding.name', $pwaTenant->name) : $pwaPlatformName);
    $pwaThemeColor = $pwaTheme ?? ($pwaTenant ? $pwaTenant->setting('branding.palette.primary', '#1d4ed8') : '#1d4ed8');
    $pwaManifestUrl = $pwaTenant
        ? route('pwa.manifest', ['tenant' => $pwaTenant->slug])
        : route('pwa.manifest');
    $pwaAppleIcon = asset('images/icons/apple-touch-icon.png');
@endphp

<!-- Progressive Web App (Android / Desktop + iOS Double Layer) -->
<link rel="manifest" href="{{ $pwaManifestUrl }}">
<meta name="theme-color" content="{{ $pwaThemeColor }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="{{ $pwaAppTitle }}">
<meta name="apple-touch-fullscreen" content="yes">
<link rel="apple-touch-icon" href="{{ $pwaAppleIcon }}">
<link rel="apple-touch-icon" sizes="152x152" href="{{ $pwaAppleIcon }}">
<link rel="apple-touch-icon" sizes="167x167" href="{{ $pwaAppleIcon }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ $pwaAppleIcon }}">
