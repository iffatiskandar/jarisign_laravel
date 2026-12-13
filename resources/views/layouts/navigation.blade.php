<nav x-data="{ open: false }" class="bg-paper border-b border-rule" aria-label="{{ __('Main navigation') }}">
    <div class="max-w-[90rem] mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}" class="flex items-baseline gap-2" aria-label="{{ __('JariSign home') }}">
                        <span class="font-bold text-lg tracking-tight text-ink">JariSign</span>
                    </a>
                </div>

                <div class="hidden space-x-1 sm:-my-px sm:ms-8 sm:flex sm:items-center">
                    <x-nav-link :href="route('home')" :active="request()->routeIs('home')">
                        {{ __('Recognise') }}
                    </x-nav-link>
                    <x-nav-link :href="route('library.index')" :active="request()->routeIs('library.*')">
                        {{ __('Library') }}
                    </x-nav-link>
                    @auth
                        <x-nav-link :href="route('history.index')" :active="request()->routeIs('history.*')">
                            {{ __('History') }}
                        </x-nav-link>
                        @if (auth()->user()->isAdmin())
                            <x-nav-link :href="route('admin.glosses.index')" :active="request()->routeIs('admin.*')">
                                {{ __('Admin') }}
                            </x-nav-link>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-1">
                <form method="POST" action="{{ route('locale.update') }}">
                    @csrf
                    <input type="hidden" name="locale" value="{{ app()->getLocale() === 'en' ? 'ms' : 'en' }}">
                    <button type="submit" class="min-h-touch px-3 py-2 text-sm font-medium rounded-md text-ink-2 hover:bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                            aria-label="{{ __('Toggle language between Malay and English') }}">
                        <span data-lang-label>{{ app()->getLocale() === 'en' ? 'EN' : 'BM' }}</span>
                    </button>
                </form>
                <button type="button" data-theme-toggle class="min-h-touch px-3 py-2 text-sm font-medium rounded-md text-ink-2 hover:bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        aria-label="{{ __('Toggle dark mode') }}">
                    <span aria-hidden="true">◐</span>
                </button>

                @auth
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center min-h-touch px-3 py-2 text-sm leading-4 font-semibold rounded-md text-ink bg-paper-2 hover:bg-paper-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                                <div>{{ Auth::user()->name }}</div>
                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                            @if (auth()->user()->isAdmin())
                                <x-dropdown-link :href="route('admin.logs.index')">{{ __('Recognition log') }}</x-dropdown-link>
                                <x-dropdown-link :href="route('admin.models.index')">{{ __('Models') }}</x-dropdown-link>
                                <x-dropdown-link :href="route('admin.users.index')">{{ __('Users') }}</x-dropdown-link>
                                <x-dropdown-link :href="route('admin.feedback.index')">{{ __('Feedback') }}</x-dropdown-link>
                            @endif
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a href="{{ route('login') }}" class="min-h-touch inline-flex items-center px-4 py-2 text-sm font-semibold rounded-md bg-ink text-paper hover:bg-ink-2">
                        {{ __('Log in') }}
                    </a>
                @endauth
            </div>

            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" :aria-expanded="open" aria-label="{{ __('Open navigation') }}" class="inline-flex items-center justify-center min-h-touch min-w-touch p-2 rounded-md text-ink-2 hover:text-ink hover:bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="flex items-center gap-1 border-t border-rule px-2 py-3">
            <form method="POST" action="{{ route('locale.update') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() === 'en' ? 'ms' : 'en' }}">
                <button type="submit" class="min-h-touch rounded-md px-3 py-2 text-sm font-medium text-ink-2 hover:bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                        aria-label="{{ __('Toggle language between Malay and English') }}">
                    <span data-lang-label>{{ app()->getLocale() === 'en' ? 'EN' : 'BM' }}</span>
                </button>
            </form>
            <button type="button" data-theme-toggle class="min-h-touch rounded-md px-3 py-2 text-sm font-medium text-ink-2 hover:bg-paper-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-focus"
                    aria-label="{{ __('Toggle dark mode') }}">
                <span aria-hidden="true">◐</span>
            </button>
        </div>
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('home')" :active="request()->routeIs('home')">{{ __('Recognise') }}</x-responsive-nav-link>
            <x-responsive-nav-link :href="route('library.index')" :active="request()->routeIs('library.*')">{{ __('Library') }}</x-responsive-nav-link>
            @auth
                <x-responsive-nav-link :href="route('history.index')" :active="request()->routeIs('history.*')">{{ __('History') }}</x-responsive-nav-link>
                @if (auth()->user()->isAdmin())
                    <x-responsive-nav-link :href="route('admin.glosses.index')" :active="request()->routeIs('admin.*')">{{ __('Admin') }}</x-responsive-nav-link>
                @endif
            @endauth
        </div>

        <div class="pt-4 pb-1 border-t border-rule">
            @auth
                <div class="px-4">
                    <div class="font-semibold text-base text-ink">{{ Auth::user()->name }}</div>
                    <div class="text-sm text-muted">{{ Auth::user()->email }}</div>
                </div>
                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">{{ __('Profile') }}</x-responsive-nav-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            @else
                <div class="mt-1 px-4">
                    <x-responsive-nav-link :href="route('login')">{{ __('Log in') }}</x-responsive-nav-link>
                </div>
            @endauth
        </div>
    </div>
</nav>
