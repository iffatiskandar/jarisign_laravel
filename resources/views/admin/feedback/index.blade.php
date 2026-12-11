<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Feedback') }}</h1>
    </x-slot>

    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @include('admin._nav')

        <form method="GET" class="mb-4 flex flex-wrap items-end gap-3">
            <div>
                <x-input-label for="status" :value="__('Status')" />
                <select id="status" name="status" class="mt-1 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                    <option value="">{{ __('All') }}</option>
                    <option value="open" @selected(request('status') === 'open')>{{ __('Open') }}</option>
                    <option value="resolved" @selected(request('status') === 'resolved')>{{ __('Resolved') }}</option>
                </select>
            </div>
            <label class="inline-flex min-h-touch items-center gap-2 text-sm">
                <input type="checkbox" name="inactive" value="1" @checked(request()->boolean('inactive')) class="rounded border-gray-400">
                {{ __('Show soft-deleted') }}
            </label>
            <x-primary-button>{{ __('Filter') }}</x-primary-button>
        </form>

        <div class="space-y-3">
            @forelse ($feedback as $item)
                <article class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <p>
                            {{ __('Predicted') }}:
                            <span class="font-semibold">{{ $item->recognition?->gloss?->label_bm ?? __('Uncertain / error') }}</span>
                            &rarr;
                            {{ __('Correct') }}:
                            <span class="font-semibold">{{ $item->correctGloss?->label_bm ?? '—' }}</span>
                        </p>
                        <p class="text-gray-500">
                            {{ $item->created_at?->format('d M Y, H:i') }} ·
                            {{ $item->resolved ? __('Resolved') : __('Open') }}
                            @unless ($item->is_active) · {{ __('Deleted') }} @endunless
                        </p>
                    </div>

                    <form method="POST" action="{{ route('admin.feedback.update', $item) }}" class="mt-3 space-y-2">
                        @csrf @method('PUT')
                        <label for="note-{{ $item->id }}" class="text-sm font-medium">{{ __('Note') }}</label>
                        <textarea id="note-{{ $item->id }}" name="note" rows="2"
                                  class="block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">{{ $item->note }}</textarea>
                        <div class="flex flex-wrap items-center gap-4">
                            <label class="inline-flex items-center gap-2 text-sm">
                                <input type="checkbox" name="resolved" value="1" @checked($item->resolved) class="rounded border-gray-400">
                                {{ __('Resolved') }}
                            </label>
                            <x-primary-button>{{ __('Save') }}</x-primary-button>
                        </div>
                    </form>

                    @if ($item->is_active)
                        <form method="POST" action="{{ route('admin.feedback.destroy', $item) }}" class="mt-2">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-sm font-medium text-red-700 dark:text-red-400 underline">{{ __('Soft delete') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="text-sm text-gray-500">{{ __('No feedback yet.') }}</p>
            @endforelse
        </div>

        <div class="mt-6">{{ $feedback->links() }}</div>
    </div>
</x-app-layout>
