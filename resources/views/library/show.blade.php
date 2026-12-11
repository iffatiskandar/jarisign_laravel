<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-ink"
            data-bm="{{ $gloss->label_bm }}" data-en="{{ $gloss->label_en }}">{{ $gloss->label_bm }}</h1>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <a href="{{ route('library.index') }}" class="text-sm font-semibold text-ink underline hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm">
            &larr; {{ __('Back to library') }}
        </a>

        <div class="mt-4 grid gap-6 md:grid-cols-2">
            <img src="{{ $gloss->diagram_url }}" alt="{{ __('Diagram for :label', ['label' => $gloss->label_bm]) }}" class="w-full rounded-card border border-rule bg-paper p-4">

            <div>
                <dl class="divide-y divide-rule-2 border-t-2 border-ink text-sm">
                    <div class="py-3 grid grid-cols-3 gap-3">
                        <dt class="font-semibold text-muted">{{ __('Malay') }}</dt>
                        <dd class="col-span-2 text-lg font-semibold text-ink">{{ $gloss->label_bm }}</dd>
                    </div>
                    <div class="py-3 grid grid-cols-3 gap-3">
                        <dt class="font-semibold text-muted">{{ __('English') }}</dt>
                        <dd class="col-span-2 text-lg text-ink">{{ $gloss->label_en }}</dd>
                    </div>
                    <div class="py-3 grid grid-cols-3 gap-3">
                        <dt class="font-semibold text-muted">{{ __('Category') }}</dt>
                        <dd class="col-span-2 text-ink">{{ ucfirst($gloss->category) }}</dd>
                    </div>
                    <div class="py-3 grid grid-cols-3 gap-3">
                        <dt class="font-semibold text-muted">{{ __('Description') }}</dt>
                        <dd class="col-span-2 text-ink" data-bm="{{ $gloss->description }}" data-en="{{ $gloss->description_en }}">{{ $gloss->description }}</dd>
                    </div>
                    <div class="py-3 grid grid-cols-3 gap-3">
                        <dt class="font-semibold text-muted">{{ __('Model index') }}</dt>
                        <dd class="col-span-2 text-ink num">{{ $gloss->model_index ?? __('Reference only') }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
