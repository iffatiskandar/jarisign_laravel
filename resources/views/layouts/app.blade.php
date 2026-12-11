<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name', 'JariSign') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Epilogue:wght@400;600;700&family=IBM+Plex+Mono:wght@400&display=swap" rel="stylesheet">

        <script>
            (function () {
                var saved = localStorage.getItem('jarisign-theme');
                var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', dark);
            })();
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('head')
    </head>
    <body class="font-sans antialiased bg-paper text-ink">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[600] focus:top-2 focus:left-2 focus:px-4 focus:py-2 focus:bg-ink focus:text-paper focus:rounded">
            {{ __('Skip to content') }}
        </a>
        <div class="min-h-screen">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-paper border-b border-rule-2">
                    <div class="max-w-[90rem] mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main id="main">
                @if (session('status'))
                    <div class="max-w-[90rem] mx-auto mt-4 px-4 sm:px-6 lg:px-8">
                        <div class="rounded-card border border-rule bg-paper-2 px-4 py-3 text-sm text-ink-2" role="status">
                            {{ session('status') }}
                        </div>
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
        @stack('scripts')
    </body>
</html>
