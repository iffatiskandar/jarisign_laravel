<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Report a correction') }}</h1>
    </x-slot>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if ($recognition)
            <div class="rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 text-sm">
                <p class="text-gray-500 dark:text-gray-400">{{ __('Predicted') }}</p>
                <p class="text-lg font-semibold">
                    {{ $recognition->gloss?->label_bm ?? __('Uncertain / error') }}
                    @if ($recognition->gloss)
                        <span class="text-gray-500">({{ $recognition->gloss->label_en }})</span>
                    @endif
                </p>
                <p class="mt-1 text-gray-500">
                    {{ $recognition->created_at?->format('d M Y, H:i') }}
                    · {{ $recognition->modelVersion?->label }}
                </p>
            </div>

            <form method="POST" action="{{ route('feedback.store') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="recognition_id" value="{{ $recognition->id }}">

                <div>
                    <x-input-label for="correct_gloss_id" :value="__('Correct gloss')" />
                    <select id="correct_gloss_id" name="correct_gloss_id"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                        <option value="">{{ __('Select the sign that was meant') }}</option>
                        @foreach ($glosses as $gloss)
                            <option value="{{ $gloss->id }}" @selected(old('correct_gloss_id') == $gloss->id)>
                                {{ $gloss->label_bm }} — {{ $gloss->label_en }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('correct_gloss_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="note" :value="__('Note (optional)')" />
                    <textarea id="note" name="note" rows="4"
                              class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />
                </div>

                <x-primary-button>{{ __('Send correction') }}</x-primary-button>
            </form>
        @else
            <p class="rounded-md border border-amber-300 bg-amber-50 dark:bg-amber-900/30 dark:border-amber-700 px-4 py-3 text-sm text-amber-900 dark:text-amber-100">
                {{ __('Open this form from a recognition result to report a correction.') }}
            </p>
        @endif
    </div>
</x-app-layout>
