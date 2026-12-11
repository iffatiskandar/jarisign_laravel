<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Edit gloss') }} · {{ $gloss->label_bm }}</h1>
    </x-slot>

    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @include('admin._nav')
        @include('admin.glosses._form')
    </div>
</x-app-layout>
