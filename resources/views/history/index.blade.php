<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-bold text-ink">{{ __('Session history') }}</h1>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="overflow-x-auto rounded-card border border-rule">
            <table class="min-w-full divide-y divide-rule text-sm">
                <thead class="bg-paper-2 border-b-2 border-ink">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Started') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Device') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Recognitions') }}</th>
                        <th scope="col" class="px-4 py-3 text-left font-semibold text-ink whitespace-nowrap">{{ __('Avg confidence') }}</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">{{ __('Open') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-rule-2 bg-paper">
                    @forelse ($sessions as $session)
                        <tr class="hover:bg-paper-2">
                            <td class="px-4 py-3 num whitespace-nowrap">{{ $session->started_at?->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">{{ ucfirst($session->device) }}</td>
                            <td class="px-4 py-3 num">{{ $session->recognitions_count }}</td>
                            <td class="px-4 py-3 num">{{ $session->recognitions_avg_confidence !== null ? number_format($session->recognitions_avg_confidence * 100, 1).'%' : '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('history.show', $session) }}" class="font-semibold text-ink underline hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-muted">{{ __('No sessions yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $sessions->links() }}</div>
    </div>
</x-app-layout>
