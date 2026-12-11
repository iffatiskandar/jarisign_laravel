<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-ink">
            {{ __('Session') }} <span class="font-normal text-muted num">{{ $session->started_at?->format('d M Y, H:i') }}</span>
        </h1>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <a href="{{ route('history.index') }}" class="text-sm font-semibold text-ink underline hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm">
            &larr; {{ __('All sessions') }}
        </a>

        <div class="mt-4 overflow-x-auto rounded-card border border-rule">
            <table class="min-w-full divide-y divide-rule text-sm">
                <thead class="bg-paper-2 border-b-2 border-ink">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Time') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Gloss') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Confidence') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Latency') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Model') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-rule-2 bg-paper">
                    @forelse ($session->recognitions as $recognition)
                        <tr class="hover:bg-paper-2">
                            <td class="px-4 py-3 num">{{ $recognition->created_at?->format('H:i:s') }}</td>
                            <td class="px-4 py-3">
                                @if ($recognition->gloss)
                                    {{ $recognition->gloss->label_bm }}
                                    <span class="text-muted">({{ $recognition->gloss->label_en }})</span>
                                @else
                                    <span class="text-muted">{{ __('Uncertain / error') }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 num">{{ $recognition->confidence !== null ? number_format($recognition->confidence * 100, 1).'%' : '—' }}</td>
                            <td class="px-4 py-3 num">{{ $recognition->latency_ms !== null ? number_format($recognition->latency_ms, 1).' ms' : '—' }}</td>
                            <td class="px-4 py-3">{{ $recognition->modelVersion?->label }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-muted">{{ __('No recognitions in this session.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
