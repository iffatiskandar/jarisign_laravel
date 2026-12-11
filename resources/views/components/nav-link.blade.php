@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center min-h-touch px-3 text-sm font-semibold leading-5 text-ink bg-accent-soft rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-focus transition-colors duration-150'
            : 'inline-flex items-center min-h-touch px-3 text-sm font-medium leading-5 text-ink-2 hover:text-ink hover:bg-paper-2 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-focus transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
