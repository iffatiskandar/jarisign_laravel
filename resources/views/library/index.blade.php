<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Sign library') }}</h1>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <p class="mb-6 text-sm text-gray-600 dark:text-gray-400">
            {{ __('Static diagrams for every active BIM gloss. No video is hosted.') }}
        </p>

        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($glosses as $gloss)
                <li>
                    <a href="{{ route('library.show', $gloss) }}"
                       class="group block overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <img src="{{ $gloss->diagram_url }}" alt="{{ __('Diagram for :label', ['label' => $gloss->label_bm]) }}"
                             class="aspect-[4/3] w-full object-cover" loading="lazy">
                        <div class="p-4">
                            <p class="font-semibold text-gray-900 dark:text-gray-100"
                               data-bm="{{ $gloss->label_bm }}" data-en="{{ $gloss->label_en }}">{{ $gloss->label_bm }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ ucfirst($gloss->category) }}</p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="text-sm text-gray-500">{{ __('No active glosses.') }}</li>
            @endforelse
        </ul>

        <div class="mt-6">{{ $glosses->links() }}</div>
    </div>
</x-app-layout>
