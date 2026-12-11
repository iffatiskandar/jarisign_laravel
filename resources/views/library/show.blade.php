<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200"
            data-bm="{{ $gloss->label_bm }}" data-en="{{ $gloss->label_en }}">{{ $gloss->label_bm }}</h1>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <a href="{{ route('library.index') }}" class="text-sm font-medium text-teal-700 dark:text-teal-400 underline">
            &larr; {{ __('Back to library') }}
        </a>

        <div class="mt-4 grid gap-6 md:grid-cols-2">
            <img src="{{ $gloss->diagram_url }}" alt="{{ __('Diagram for :label', ['label' => $gloss->label_bm]) }}"
                 class="w-full rounded-lg border border-gray-200 dark:border-gray-700">

            <div>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ __('Malay') }}</dt>
                        <dd class="text-lg text-gray-900 dark:text-gray-100">{{ $gloss->label_bm }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ __('English') }}</dt>
                        <dd class="text-lg text-gray-900 dark:text-gray-100">{{ $gloss->label_en }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ __('Category') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ ucfirst($gloss->category) }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ __('Description') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100" data-bm="{{ $gloss->description }}" data-en="{{ $gloss->description_en }}">{{ $gloss->description }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-500 dark:text-gray-400">{{ __('Model index') }}</dt>
                        <dd class="text-gray-900 dark:text-gray-100">{{ $gloss->model_index ?? __('Reference only') }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
