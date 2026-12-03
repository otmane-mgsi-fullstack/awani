@php
    $adminUser = auth()->user();
    $adminName = $adminUser?->name ?? 'Administrateur';
    $adminEmail = $adminUser?->email ?? 'admin@awani.ma';
    $adminInitials = collect(preg_split('/\s+/', trim($adminName)))
        ->filter()
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="Espace d'administration de {{ $settings->displayName() }} : tableau de bord, catalogue, commandes et réglages.">
<meta name="robots" content="noindex, nofollow">

<title>@yield('title', 'Administration — '.$settings->displayName())</title>

{{-- Polices du template --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Manrope:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

{{-- Bootstrap + styles du template --}}
<link href="{{ asset('admin-assets/css/bootstrap.min.css') }}" rel="stylesheet">
<link href="{{ asset('admin-assets/css/style.css') }}" rel="stylesheet">

@stack('styles')
</head>
<body>

{{-- Barre latérale --}}
@include('admin.partials.sidebar')

{{-- Voile mobile --}}
<div class="backdrop" id="backdrop"></div>

{{-- Colonne principale --}}
<div class="main">

    {{-- Barre supérieure --}}
    @include('admin.partials.topbar')

    {{-- Contenu des pages --}}
    <main class="content">
        @yield('content')
    </main>

    {{-- Pied de page --}}
    @include('admin.partials.footer')

</div>

@stack('modals')

{{-- Personnalisation du thème --}}
<button class="sw-fab" id="swFab" title="Personnaliser"><i data-lucide="palette"></i></button>
<div class="sw-panel" id="swPanel">
    <div class="sw-head"><b>Personnaliser</b><button id="swClose" aria-label="Fermer"><i data-lucide="x"></i></button></div>
    <div class="sw-label">Couleur de la barre latérale</div>
    <div class="sw-colors" id="swColors"></div>
    <div class="sw-label">Police</div>
    <div id="swFonts"></div>
    <button class="btn-reorder w-100 mt-4" id="swReset">Réinitialiser</button>
</div>

{{-- Notifications toast --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1080">
    <div class="toast" id="toastHost" role="status">
        <div class="toast-body d-flex align-items-center gap-2">
            <i data-lucide="check-circle" id="toastIcon"></i>
            <span id="toastMsg"></span>
        </div>
    </div>
</div>

{{-- Scripts du template --}}
<script src="{{ asset('admin-assets/js/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('admin-assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('admin-assets/js/chart.umd.min.js') }}"></script>
<script src="{{ asset('admin-assets/js/lucide.min.js') }}"></script>
<script src="{{ asset('admin-assets/js/app.js') }}"></script>

@if (session('success') || session('error'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () {
            if (typeof window.showToast === 'function') {
                window.showToast(@json(session('success') ?? session('error')), @json(session('error') ? 'x' : 'check-circle'));
            }
        }, 150);
    });
</script>
@endif

@stack('scripts')
</body>
</html>
