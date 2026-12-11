<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center min-h-touch px-4 py-2 bg-error border border-error rounded-md font-semibold text-sm text-paper hover:opacity-85 active:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-paper disabled:opacity-55 disabled:cursor-not-allowed transition duration-150']) }}>
    {{ $slot }}
</button>
