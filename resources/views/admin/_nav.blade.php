@php
    $items = [
        ['route' => 'admin.glosses.index', 'label' => __('Glosses'), 'match' => 'admin.glosses.*'],
        ['route' => 'admin.models.index', 'label' => __('Models'), 'match' => 'admin.models.*'],
        ['route' => 'admin.users.index', 'label' => __('Users'), 'match' => 'admin.users.*'],
        ['route' => 'admin.feedback.index', 'label' => __('Feedback'), 'match' => 'admin.feedback.*'],
        ['route' => 'admin.logs.index', 'label' => __('Recognition log'), 'match' => 'admin.logs.*'],
    ];
@endphp
<nav aria-label="{{ __('Admin') }}" class="mb-6 flex flex-wrap gap-2 border-b border-gray-200 dark:border-gray-700 pb-3">
    @foreach ($items as $item)
        <a href="{{ route($item['route']) }}"
           class="min-h-touch inline-flex items-center rounded-md px-3 py-2 text-sm font-medium
               {{ request()->routeIs($item['match']) ? 'bg-teal-700 text-white' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700' }}"
           @if (request()->routeIs($item['match'])) aria-current="page" @endif>
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
