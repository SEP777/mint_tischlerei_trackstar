<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <title>Trackstar – Tischlerei Brinkmann</title>
    {{-- Hell/Dunkel vor dem ersten Zeichnen setzen, sonst blitzt die helle Seite kurz auf --}}
    <script>
        document.documentElement.dataset.theme = localStorage.getItem('theme')
            ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    </script>
    @vite('resources/js/app.js')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
