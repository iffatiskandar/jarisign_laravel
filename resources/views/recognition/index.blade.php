@push('head')
    @vite('resources/js/recognition-page.js')
@endpush

<x-app-layout>
    <div id="recognition-root" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8"
         data-arch="{{ $model->arch }}">
        <header class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ __('Sign to text') }}</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Press Record and sign for one second. All recognition runs in your browser; no video or landmarks are sent to the server.') }}
            </p>
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                {{ __('Model') }}: <span class="font-medium">{{ $model->label }}</span>
                · {{ __('Input') }}: [{{ implode(', ', $model->input_shape) }}]
                · {{ __('Threshold') }}: {{ number_format($model->threshold() * 100, 1) }}%
            </p>
        </header>

        <div class="grid gap-6 lg:grid-cols-2">
            <section aria-labelledby="capture-heading" class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
                <h2 id="capture-heading" class="text-lg font-semibold mb-3">{{ __('Camera') }}</h2>

                <div class="relative aspect-[4/3] w-full overflow-hidden rounded-md bg-gray-900">
                    <video id="camera" autoplay playsinline muted class="absolute inset-0 h-full w-full object-cover [transform:scaleX(-1)]"></video>
                    <canvas id="camera-overlay" class="pointer-events-none absolute inset-0 h-full w-full [transform:scaleX(-1)]" aria-hidden="true"></canvas>
                    <div id="camera-placeholder" class="absolute inset-0 flex items-center justify-center p-4 text-center text-sm text-gray-300">
                        {{ __('Start the camera to begin. Nothing leaves this device.') }}
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    <progress id="model-progress" max="100" value="0" class="h-2 w-full" aria-label="{{ __('Model loading progress') }}"></progress>
                    <progress id="capture-progress" max="100" value="0" class="h-2 w-full" hidden aria-label="{{ __('Capture progress') }}"></progress>

                    <button id="start-camera" type="button"
                            class="min-h-touch w-full rounded-md bg-teal-700 px-4 py-3 font-semibold text-white hover:bg-teal-800 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:opacity-50">
                        {{ __('Start camera') }}
                    </button>

                    <button id="record" type="button" disabled
                            class="min-h-touch w-full rounded-md bg-teal-600 px-4 py-4 text-lg font-bold text-white hover:bg-teal-700 focus:outline-none focus:ring-4 focus:ring-teal-400 focus:ring-offset-2 disabled:opacity-50">
                        {{ __('Record 1 second') }}
                    </button>

                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="inline-flex min-h-touch items-center gap-2">
                            <input id="overlay-toggle" type="checkbox" class="rounded border-gray-400 text-teal-600 focus:ring-teal-500" checked>
                            {{ __('Show hand skeleton') }}
                        </label>
                        <label class="inline-flex min-h-touch items-center gap-2">
                            <input id="auto-toggle" type="checkbox" class="rounded border-gray-400 text-teal-600 focus:ring-teal-500">
                            {{ __('Auto-capture') }}
                        </label>
                        <label class="inline-flex min-h-touch items-center gap-2">
                            <input id="tts-toggle" type="checkbox" class="rounded border-gray-400 text-teal-600 focus:ring-teal-500">
                            {{ __('Speak result') }}
                        </label>
                        <label class="inline-flex min-h-touch items-center gap-2" style="display: none">
                            <input id="debug-toggle" type="checkbox" class="rounded border-gray-400 text-teal-600 focus:ring-teal-500">
                            {{ __('Debug panel') }}
                        </label>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Auto-capture recognises one sign when movement stops. Best for clear single signs; use Record for subtle or held signs.') }}
                    </p>
                </div>

                <p id="status" role="status" aria-live="polite" class="mt-3 min-h-[1.5rem] text-sm text-gray-700 dark:text-gray-300"></p>
            </section>

            <section aria-labelledby="result-heading" class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
                <h2 id="result-heading" class="text-lg font-semibold mb-3">{{ __('Result') }}</h2>

                <div id="result" aria-live="polite" aria-atomic="true"
                     class="rounded-md border border-gray-200 dark:border-gray-700 p-4 min-h-[9rem]">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
                        <span id="result-icon" aria-hidden="true" class="mr-1">○</span>
                        <span id="result-state">{{ __('Ready') }}</span>
                    </p>
                    <p id="result-label" class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">—</p>
                    <p id="result-confidence" class="mt-1 text-sm text-gray-600 dark:text-gray-400"></p>
                    <p id="result-secondary" class="mt-2 text-sm text-gray-700 dark:text-gray-300"></p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a id="result-link" href="#" hidden class="text-sm font-medium text-teal-700 dark:text-teal-400 underline">
                            {{ __('View in library') }}
                        </a>
                        <a id="feedback-link" href="#" hidden class="text-sm font-medium text-teal-700 dark:text-teal-400 underline">
                            {{ __('Report a correction') }}
                        </a>
                        <button id="speak" type="button" hidden
                                class="min-h-touch rounded-md border border-teal-600 px-3 py-1 text-sm font-medium text-teal-700 dark:text-teal-300">
                            {{ __('Speak') }}
                        </button>
                    </div>
                </div>

                <div id="debug" class="mt-4 rounded-md border border-dashed border-gray-300 dark:border-gray-600 p-3" hidden aria-hidden="true">
                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ __('Debug') }}</p>
                    <pre id="debug-body" class="mt-2 whitespace-pre-wrap text-xs text-gray-700 dark:text-gray-300"></pre>
                </div>
            </section>
        </div>

        <section aria-labelledby="transcript-heading" class="mt-6 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="transcript-heading" class="text-lg font-semibold">{{ __('Transcript') }}</h2>
                <div class="flex gap-2">
                    <button id="copy-transcript" type="button"
                            class="min-h-touch rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                        {{ __('Copy') }}
                    </button>
                    <button id="clear-transcript" type="button"
                            class="min-h-touch rounded-md border border-gray-300 dark:border-gray-600 px-4 py-2 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700">
                        {{ __('Clear') }}
                    </button>
                </div>
            </div>
            <div id="transcript" contenteditable="true" role="textbox" aria-multiline="true"
                 aria-label="{{ __('Editable transcript') }}"
                 class="mt-3 min-h-[6rem] rounded-md border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-900 p-3 text-lg leading-relaxed focus:outline-none focus:ring-2 focus:ring-teal-500"></div>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ __('The transcript stays in this browser and is not saved as text.') }}</p>
        </section>

        <div id="toast" hidden role="status"
             class="fixed bottom-4 left-1/2 -translate-x-1/2 rounded-md bg-gray-900 px-4 py-2 text-sm text-white shadow-lg"></div>
    </div>

    <script type="application/json" id="recognition-config">@json($config)</script>
</x-app-layout>
