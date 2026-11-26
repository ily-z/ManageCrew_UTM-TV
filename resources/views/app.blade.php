<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" media="(prefers-color-scheme: light)" content="#f5f5f7">
        <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0b0e24">
        <meta name="description" content="Portal crew UTM TV untuk absensi, logbook, dan poin.">
        <meta name="color-scheme" content="light dark">

        <title>{{ config('app.name', 'UTM TV') }} — Portal Crew</title>

        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('utmtv-theme');
                    var dark = stored ? stored === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.classList.toggle('dark', dark);
                    document.documentElement.dataset.theme = dark ? 'dark' : 'light';
                    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
                } catch (error) {
                    var fallback = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.classList.toggle('dark', Boolean(fallback));
                }
            })();
        </script>

        <link rel="icon" href="/img/logo-utmtv.png">
        <link rel="apple-touch-icon" href="/img/logo-utmtv.png">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @viteReactRefresh
            @vite(['resources/css/app.css', 'resources/js/app.jsx'])
        @endif
    </head>
    <body class="min-h-full">
        <div id="root"></div>
        <noscript>Portal crew UTM TV membutuhkan JavaScript untuk berjalan.</noscript>
    </body>
</html>
