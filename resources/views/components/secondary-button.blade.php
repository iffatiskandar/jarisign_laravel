<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center min-h-touch px-4 py-2 bg-paper-2 border border-rule rounded-md font-semibold text-sm text-ink hover:bg-paper-3 active:bg-paper-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-paper disabled:opacity-55 disabled:cursor-not-allowed transition-colors duration-150']) }}>
    {{ $slot }}
</button>
