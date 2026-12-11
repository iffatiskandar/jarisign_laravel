@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-2 border-accent text-start text-base font-semibold text-ink bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus transition-colors duration-150'
            : 'block w-full ps-3 pe-4 py-2 border-l-2 border-transparent text-start text-base font-medium text-ink-2 hover:text-ink hover:bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
