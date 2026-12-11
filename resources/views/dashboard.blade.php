<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-xl text-ink leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-[90rem] mx-auto sm:px-6 lg:px-8">
            <div class="bg-paper-2 border border-rule rounded-card overflow-hidden">
                <div class="p-6 text-ink-2">
                    {{ __("You're logged in!") }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
