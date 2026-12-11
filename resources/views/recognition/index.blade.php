@push('head')
    @vite('resources/js/recognition-page.js')
@endpush

<x-app-layout>
    <div id="recognition-root" class="max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-8 py-8"
         data-arch="{{ $model->arch }}">
        <header class="mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-ink">{{ __('Sign to text') }}</h1>
            <p class="mt-2 text-sm text-muted num">
                {{ __('Model') }}: <span class="font-semibold text-ink">{{ $model->label }}</span>
                <span aria-hidden="true">·</span> {{ __('Threshold') }}: {{ number_format($model->threshold() * 100, 1) }}%
            </p>
        </header>

        <div class="grid gap-6 lg:grid-cols-2">
            <section aria-labelledby="capture-heading" class="rounded-card border border-rule bg-paper-2 p-5">
                <h2 id="capture-heading" class="text-lg font-bold mb-3">{{ __('Camera') }}</h2>

                <div class="relative aspect-[4/3] w-full overflow-hidden rounded-card bg-ink">
                    <video id="camera" autoplay playsinline muted class="absolute inset-0 h-full w-full object-cover [transform:scaleX(-1)]"></video>
                    <canvas id="camera-overlay" class="pointer-events-none absolute inset-0 h-full w-full [transform:scaleX(-1)]" aria-hidden="true"></canvas>
                    <div id="camera-placeholder" class="absolute inset-0 flex items-center justify-center p-4 text-center text-sm text-paper-2">
                        {{ __('Start the camera to begin.') }}
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    <progress id="model-progress" max="100" value="0" class="h-2 w-full" aria-label="{{ __('Model loading progress') }}"></progress>
                    <progress id="capture-progress" max="100" value="0" class="h-2 w-full" hidden aria-label="{{ __('Capture progress') }}"></progress>

                    <button id="start-camera" type="button" class="min-h-touch w-full rounded-md bg-ink px-4 py-3 font-semibold text-paper hover:bg-ink-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-paper disabled:opacity-55 disabled:cursor-not-allowed">
                        {{ __('Start camera') }}
                    </button>

                    <div class="grid grid-cols-2 gap-3" role="radiogroup" aria-label="{{ __('Capture mode') }}">
                        <button id="mode-record" type="button" role="radio" aria-checked="true"
                                class="min-h-touch rounded-md border border-rule bg-paper px-4 py-2.5 text-sm font-semibold text-ink aria-checked:bg-ink aria-checked:text-paper aria-checked:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                            {{ __('Record') }}
                        </button>
                        <button id="mode-auto" type="button" role="radio" aria-checked="false"
                                class="min-h-touch rounded-md border border-rule bg-paper px-4 py-2.5 text-sm font-semibold text-ink aria-checked:bg-ink aria-checked:text-paper aria-checked:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                            {{ __('Auto-capture') }}
                        </button>
                    </div>

                    <button id="record" type="button" disabled class="min-h-touch w-full rounded-md bg-ink px-4 py-2.5 text-lg font-bold text-paper hover:bg-ink-2 focus:outline-none focus-visible:ring-4 focus-visible:ring-focus focus-visible:ring-offset-2 focus-visible:ring-offset-paper disabled:opacity-55 disabled:cursor-not-allowed"
                            aria-busy="false">
                        {{ __('Record 1 second') }}
                    </button>

                    <div class="flex flex-wrap gap-4 text-sm text-ink-2">
                        <label class="inline-flex min-h-touch items-center gap-2">
                            <input id="overlay-toggle" type="checkbox" class="rounded border-rule text-accent focus:ring-focus" checked>
                            {{ __('Show hand skeleton') }}
                        </label>
                        <label class="inline-flex min-h-touch items-center gap-2">
                            <input id="tts-toggle" type="checkbox" class="rounded border-rule text-accent focus:ring-focus">
                            {{ __('Speak result') }}
                        </label>
                        <label class="inline-flex min-h-touch items-center gap-2" style="display: none">
                            <input id="debug-toggle" type="checkbox" class="rounded border-rule text-accent focus:ring-focus">
                            {{ __('Debug panel') }}
                        </label>
                    </div>
                </div>

                <p id="status" role="status" aria-live="polite" data-tone="info" class="mt-3 min-h-[1.5rem] text-sm text-ink-2"></p>
            </section>

            <section aria-labelledby="result-heading" class="rounded-card border border-rule bg-paper-2 p-5">
                <h2 id="result-heading" class="text-lg font-bold mb-3">{{ __('Result') }}</h2>

                <div id="result" aria-live="polite" aria-atomic="true" data-state="idle" class="rounded-card border border-rule bg-paper p-4 min-h-[9rem]">
                    <p class="text-sm font-semibold text-ink-2">
                        <span id="result-icon" aria-hidden="true" class="mr-1">○</span>
                        <span id="result-state">{{ __('Ready') }}</span>
                    </p>
                    <p id="result-label" class="mt-1 text-3xl font-bold text-ink">—</p>
                    <p id="result-confidence" class="mt-1 text-sm text-muted num"></p>
                    <p id="result-secondary" class="mt-2 text-sm text-ink-2"></p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a id="result-link" href="#" hidden class="text-sm font-semibold text-ink underline hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm">
                            {{ __('View in library') }}
                        </a>
                        <a id="feedback-link" href="#" hidden class="text-sm font-semibold text-ink underline hover:text-accent focus:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded-sm">
                            {{ __('Report a correction') }}
                        </a>
                        <button id="speak" type="button" hidden class="min-h-touch rounded-md border border-rule bg-paper-2 px-3 py-1 text-sm font-semibold text-ink hover:bg-paper-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                            {{ __('Speak') }}
                        </button>
                    </div>
                </div>

                <div id="debug" class="mt-4 rounded-card border border-dashed border-rule p-3" hidden aria-hidden="true">
                    <p class="text-sm font-semibold text-ink-2">{{ __('Debug') }}</p>
                    <pre id="debug-body" class="mt-2 whitespace-pre-wrap text-xs text-ink-2 font-mono"></pre>
                </div>
            </section>
        </div>

        <section aria-labelledby="transcript-heading" class="mt-6 rounded-card border border-rule bg-paper-2 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="transcript-heading" class="text-lg font-bold">{{ __('Transcript') }}</h2>
                <div class="flex gap-2">
                    <button id="copy-transcript" type="button" class="min-h-touch rounded-md border border-rule bg-paper px-4 py-2 text-sm font-semibold text-ink hover:bg-paper-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                        {{ __('Copy') }}
                    </button>
                    <button id="clear-transcript" type="button" class="min-h-touch rounded-md border border-rule bg-paper px-4 py-2 text-sm font-semibold text-ink hover:bg-paper-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                        {{ __('Clear') }}
                    </button>
                </div>
            </div>
            <div id="transcript" contenteditable="true" role="textbox" aria-multiline="true"
                 aria-label="{{ __('Editable transcript') }}" class="mt-3 min-h-[6rem] rounded-card border border-rule bg-paper p-3 text-lg leading-relaxed text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"></div>
        </section>

        <div id="toast" hidden role="status" class="fixed bottom-4 left-1/2 -translate-x-1/2 rounded-md bg-ink px-4 py-2 text-sm text-paper shadow-card z-[500]"></div>
    </div>

    <script type="application/json" id="recognition-config">@json($config)</script>
</x-app-layout>
