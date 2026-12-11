<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
            {{ __('Session') }} · {{ $session->started_at?->format('d M Y, H:i') }}
        </h1>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <a href="{{ route('history.index') }}" class="text-sm font-medium text-teal-700 dark:text-teal-400 underline">
            &larr; {{ __('All sessions') }}
        </a>

        <div class="mt-4 overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Time') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Gloss') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Confidence') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Latency') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Model') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                    @forelse ($session->recognitions as $recognition)
                        <tr>
                            <td class="px-4 py-3">{{ $recognition->created_at?->format('H:i:s') }}</td>
                            <td class="px-4 py-3">
                                @if ($recognition->gloss)
                                    {{ $recognition->gloss->label_bm }}
                                    <span class="text-gray-500">({{ $recognition->gloss->label_en }})</span>
                                @else
                                    <span class="text-gray-500">{{ __('Uncertain / error') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $recognition->confidence !== null ? number_format($recognition->confidence * 100, 1).'%' : '—' }}</td>
                            <td class="px-4 py-3">{{ $recognition->latency_ms !== null ? number_format($recognition->latency_ms, 1).' ms' : '—' }}</td>
                            <td class="px-4 py-3">{{ $recognition->modelVersion?->label }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-gray-500">{{ __('No recognitions in this session.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
