<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102147">
    <meta name="apple-mobile-web-app-title" content="Terna UTH">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=uth" type="image/x-icon" sizes="16x16 32x32 48x48">
    <link rel="apple-touch-icon" href="/icons/192.png">
    @vite('resources/js/app.ts')
    @inertiaHead
</head>
<body>
    @inertia
    <footer class="company-credit">DEVFORTRESS</footer>
</body>
</html>
