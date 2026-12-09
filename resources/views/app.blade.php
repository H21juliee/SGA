<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <meta name="description" content="LEMBRA — Liceo “Luis Enrique Márquez Barillas”. Registro académico confiable, gestión escolar transparente.">

    <title inertia>{{ config('app.name', 'LEMBRA') }}</title>

    <!-- PWA & Mobile Web App Meta Tags -->
    <meta name="theme-color" content="#003399">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="LEMBRA">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=lembra3">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=lembra3">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png?v=lembra3">
    <link rel="manifest" href="/build/manifest.webmanifest?v=lembra3">

    <!-- Inicialización temprana del tema para evitar parpadeo (FOUC) -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('sga-theme');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                    var meta = document.querySelector('meta[name="theme-color"]');
                    if (meta) meta.setAttribute('content', '#1E2024');
                }
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="font-sans antialiased bg-[var(--ui-bg-main)] text-[var(--text-primary)]">
    @inertia
</body>
</html>
