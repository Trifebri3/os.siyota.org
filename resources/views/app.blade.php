<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="csrf-token" content="{{ csrf_token() }}" />
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
        <meta name="theme-color" content="#144D29" />
        <link rel="icon" type="image/png" href="/images/yota-os-icon.png" />
        <link rel="apple-touch-icon" href="/images/yota-os-icon.png" />
        <link rel="manifest" href="/manifest.json" />
        <link rel="preconnect" href="https://fonts.bunny.net" />
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <title inertia>{{ config('app.name', 'Social Project OS') }}</title>

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-[#F5F8F6] text-[#111827] selection:bg-[#144D29]/15 selection:text-[#144D29]">
        @inertia
    </body>
</html>
