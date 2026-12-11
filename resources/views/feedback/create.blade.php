<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-ink">{{ __('Report a correction') }}</h1>
    </x-slot>

    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if ($recognition)
            <div class="rounded-card border border-rule bg-paper-2 p-4 text-sm">
                <p class="text-muted">{{ __('Predicted') }}</p>
                <p class="text-lg font-semibold text-ink">
                    {{ $recognition->gloss?->label_bm ?? __('Uncertain / error') }}
                    @if ($recognition->gloss)
                        <span class="text-muted">({{ $recognition->gloss->label_en }})</span>
                    @endif
                </p>
                <p class="mt-1 text-muted num">
                    {{ $recognition->created_at?->format('d M Y, H:i') }}
                    · {{ $recognition->modelVersion?->label }}
                </p>
            </div>

            <form method="POST" action="{{ route('feedback.store') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="recognition_id" value="{{ $recognition->id }}">

                <div>
                    <x-input-label for="correct_gloss_id" :value="__('Correct gloss')" />
                    <select id="correct_gloss_id" name="correct_gloss_id" class="mt-1 block w-full min-h-touch rounded-md border-rule bg-paper text-ink focus:border-focus focus:ring-focus">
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
                    <textarea id="note" name="note" rows="4" class="mt-1 block w-full rounded-md border-rule bg-paper text-ink focus:border-focus focus:ring-focus">{{ old('note') }}</textarea>
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />
                </div>

                <x-primary-button>{{ __('Send correction') }}</x-primary-button>
            </form>
        @else
            <p class="rounded-card border border-rule bg-paper-2 px-4 py-3 text-sm text-ink-2">
                {{ __('Open this form from a recognition result to report a correction.') }}
            </p>
        @endif
    </div>
</x-app-layout>
