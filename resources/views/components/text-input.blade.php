@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-rule bg-paper text-ink placeholder:text-muted rounded-md min-h-touch disabled:opacity-55 disabled:cursor-not-allowed focus:border-focus focus:ring-focus']) }}>
