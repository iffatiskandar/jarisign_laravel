<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-ink">{{ __('Sign library') }}</h1>
    </x-slot>

    <div class="max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <p class="mb-6 text-sm text-ink-2 max-w-[65ch]">
            {{ __('Static diagrams for every active BIM gloss. No video is hosted.') }}
        </p>

        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($glosses as $gloss)
                <li class="min-w-0">
                    <a href="{{ route('library.show', $gloss) }}" class="group block overflow-hidden rounded-card border border-rule bg-paper-2 hover:border-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                        <img src="{{ $gloss->diagram_url }}" alt="{{ __('Diagram for :label', ['label' => $gloss->label_bm]) }}" class="aspect-[4/3] w-full object-contain bg-paper" loading="lazy" width="400" height="300">
                        <div class="p-4 border-t border-rule-2">
                            <p class="font-semibold text-ink overflow-wrap-break-word"
                               data-bm="{{ $gloss->label_bm }}" data-en="{{ $gloss->label_en }}">{{ $gloss->label_bm }}</p>
                            <p class="text-sm text-muted">{{ ucfirst($gloss->category) }}</p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="text-sm text-muted col-span-full rounded-card border border-dashed border-rule bg-paper-2 p-6">
                    {{ __('No active glosses.') }}
                </li>
            @endforelse
        </ul>

        <div class="mt-6">{{ $glosses->links() }}</div>
    </div>
</x-app-layout>
