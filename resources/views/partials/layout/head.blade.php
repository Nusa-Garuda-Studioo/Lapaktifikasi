@php
    $needsDataTables = View::hasSection('use_datatables')
        || request()->is('mitra_industri*', 'testimoni*', 'premium/inventaris*', 'admin/*');
    $hasFlashSwal = session()->has('success') || session()->has('error') || session()->has('warning');
@endphp
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<!-- Comprehensive SEO & Open Graph Meta Tags -->
@include('partials.seo')
@include('partials.pwa_head')

<!-- Favicon -->
<link rel="icon" type="image/png" href="{{ isset($websiteSettings) && $websiteSettings->favicon_path ? asset($websiteSettings->favicon_path) : asset('assets/img/favicon.png') }}">

<!-- Preconnects -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>

<!-- Unified Brand Fonts: Plus Jakarta Sans + Space Grotesk (Non-blocking) -->
<link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" media="print" onload="this.media='all'">
<noscript>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap">
</noscript>

<!-- Bootstrap 4.6 CSS via fast jsDelivr (compatible with all BS4 views & modals) -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" crossorigin="anonymous">

<!-- Compiled Tailwind CSS + Lapaktifikasi App Design System (0ms runtime JS JIT) -->
@vite(['resources/css/app.css'])

<!-- Icon Sets (Non-blocking Async Loading) -->
<link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</noscript>
<link rel="preload" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
</noscript>

<!-- Conditional DataTables CSS (Loaded only on DataTables pages) -->
@if($needsDataTables)
    <link rel="stylesheet" href="{{ asset('assets/datatables.net-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/datatables.net-select-bs4/css/select.bootstrap4.min.css') }}">
@endif

<!-- SweetAlert2: Sync only when session flash needs immediate toast, otherwise deferred -->
@if($hasFlashSwal)
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@else
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
@endif

@stack('styles')
