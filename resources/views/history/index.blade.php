<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Session history') }}</h1>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Started') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Device') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Recognitions') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Avg confidence') }}</th>
                        <th class="px-4 py-3"><span class="sr-only">{{ __('Open') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                    @forelse ($sessions as $session)
                        <tr>
                            <td class="px-4 py-3">{{ $session->started_at?->format('d M Y, H:i') }}</td>
                            <td class="px-4 py-3">{{ ucfirst($session->device) }}</td>
                            <td class="px-4 py-3">{{ $session->recognitions_count }}</td>
                            <td class="px-4 py-3">{{ $session->recognitions_avg_confidence !== null ? number_format($session->recognitions_avg_confidence * 100, 1).'%' : '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('history.show', $session) }}" class="font-medium text-teal-700 dark:text-teal-400 underline">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-gray-500">{{ __('No sessions yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $sessions->links() }}</div>
    </div>
</x-app-layout>
