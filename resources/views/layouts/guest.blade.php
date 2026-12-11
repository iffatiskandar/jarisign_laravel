<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'JariSign') }}</title>

        <meta name="description" content="{{ __('Sign in to JariSign, the browser tool that turns Bahasa Isyarat Malaysia signs into text.') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@400;600;700&family=IBM+Plex+Mono:wght@400&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-ink antialiased bg-paper">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-paper">
            <div>
                <a href="/" class="inline-block p-2 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-focus" aria-label="{{ __('JariSign home') }}">
                    <span class="font-bold text-2xl tracking-tight text-ink">JariSign</span>
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-paper-2 border border-rule rounded-card overflow-hidden">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
