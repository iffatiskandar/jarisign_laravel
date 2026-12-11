<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-gray-200">{{ __('Users') }}</h1>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @include('admin._nav')

        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-300 bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-800 dark:text-red-200" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="space-y-3">
            @foreach ($users as $user)
                <details class="rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4">
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                        <span>
                            <span class="font-semibold">{{ $user->name }}</span>
                            <span class="text-sm text-gray-500">{{ $user->email }}</span>
                        </span>
                        <span class="text-sm">
                            {{ ucfirst($user->role) }} ·
                            {{ $user->is_enabled ? __('Enabled') : __('Disabled') }}
                        </span>
                    </summary>

                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                        @csrf @method('PUT')
                        <div>
                            <x-input-label :for="'name-'.$user->id" :value="__('Name')" />
                            <x-text-input :id="'name-'.$user->id" name="name" class="mt-1 block w-full" :value="$user->name" required />
                        </div>
                        <div>
                            <x-input-label :for="'email-'.$user->id" :value="__('Email')" />
                            <x-text-input :id="'email-'.$user->id" name="email" type="email" class="mt-1 block w-full" :value="$user->email" required />
                        </div>
                        <div>
                            <x-input-label :for="'role-'.$user->id" :value="__('Role')" />
                            <select :id="'role-'.$user->id" name="role" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                                <option value="viewer" @selected($user->role === 'viewer')>{{ __('Viewer') }}</option>
                                <option value="admin" @selected($user->role === 'admin')>{{ __('Admin') }}</option>
                            </select>
                        </div>
                        <div>
                            <x-input-label :for="'password-'.$user->id" :value="__('New password (optional)')" />
                            <x-text-input :id="'password-'.$user->id" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                        </div>
                        <div class="sm:col-span-2 flex flex-wrap gap-3">
                            <x-primary-button>{{ __('Save') }}</x-primary-button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('admin.users.toggle', $user) }}" class="mt-3">
                        @csrf
                        <x-secondary-button>{{ $user->is_enabled ? __('Disable account') : __('Enable account') }}</x-secondary-button>
                    </form>
                </details>
            @endforeach
        </div>

        <div class="mt-6">{{ $users->links() }}</div>

        <section class="mt-8 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5">
            <h2 class="text-lg font-semibold">{{ __('Create a user') }}</h2>
            <p class="mt-1 text-sm text-gray-500">{{ __('Public registration is disabled; admins create accounts.') }}</p>
            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
                @csrf
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" required :value="old('name')" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email')" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" required :value="old('email')" />
                </div>
                <div>
                    <x-input-label for="password" :value="__('Password (min 8)')" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                </div>
                <div>
                    <x-input-label for="role" :value="__('Role')" />
                    <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">
                        <option value="viewer">{{ __('Viewer') }}</option>
                        <option value="admin">{{ __('Admin') }}</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <x-primary-button>{{ __('Create user') }}</x-primary-button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
