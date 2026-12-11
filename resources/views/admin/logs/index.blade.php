<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Recognition log') }}</h1>
            <a href="{{ route('admin.logs.export', request()->query()) }}"
               class="min-h-touch inline-flex items-center rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white">
                {{ __('Export CSV') }}
            </a>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @include('admin._nav')

        <form method="GET" class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <div>
                <x-input-label for="gloss" :value="__('Gloss')" />
                <select id="gloss" name="gloss" class="mt-1 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($glosses as $gloss)
                        <option value="{{ $gloss->id }}" @selected(request('gloss') == $gloss->id)>{{ $gloss->label_bm }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="model" :value="__('Model')" />
                <select id="model" name="model" class="mt-1 w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($models as $model)
                        <option value="{{ $model->id }}" @selected(request('model') == $model->id)>{{ $model->label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="from" :value="__('From')" />
                <x-text-input id="from" name="from" type="date" class="mt-1 w-full" :value="request('from')" />
            </div>
            <div>
                <x-input-label for="to" :value="__('To')" />
                <x-text-input id="to" name="to" type="date" class="mt-1 w-full" :value="request('to')" />
            </div>
            <div>
                <x-input-label for="min_confidence" :value="__('Min confidence')" />
                <x-text-input id="min_confidence" name="min_confidence" type="number" step="0.01" min="0" max="1" class="mt-1 w-full" :value="request('min_confidence')" />
            </div>
            <x-primary-button>{{ __('Filter') }}</x-primary-button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                <thead class="bg-gray-50 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Timestamp') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Session') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('User') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Gloss') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Confidence') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Latency') }}</th>
                        <th class="px-4 py-3 text-left font-semibold">{{ __('Model') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                    @forelse ($recognitions as $recognition)
                        <tr>
                            <td class="px-4 py-2">{{ $recognition->created_at?->format('d M Y, H:i:s') }}</td>
                            <td class="px-4 py-2">#{{ $recognition->session_id }}</td>
                            <td class="px-4 py-2">{{ $recognition->session?->user?->name ?? __('Guest') }}</td>
                            <td class="px-4 py-2">{{ $recognition->gloss?->label_bm ?? __('Uncertain / error') }}</td>
                            <td class="px-4 py-2">{{ $recognition->confidence !== null ? number_format($recognition->confidence * 100, 1).'%' : '—' }}</td>
                            <td class="px-4 py-2">{{ $recognition->latency_ms !== null ? number_format($recognition->latency_ms, 1).' ms' : '—' }}</td>
                            <td class="px-4 py-2">{{ $recognition->modelVersion?->label }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-gray-500">{{ __('No recognitions match these filters.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $recognitions->links() }}</div>
    </div>
</x-app-layout>
