<x-app-layout> 
<x-slot name="header"> 
<h1 class="text-xl font-semibold text-ink">{{ __('Glosses') }}</h1> </x-slot> 
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8"> @include('admin._nav') @if ($errors->any()) 
<div class="mb-4 rounded-md border border-error bg-paper-2 px-4 py-3 text-sm text-error" role="alert"> {{ $errors->first() }} </div> @endif 
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"> 
<form method="GET" class="flex flex-wrap items-end gap-3"> 
<div> 
<x-input-label for="q" :value="__('Search')" /> 
<x-text-input id="q" name="q" value="{{ request('q') }}" class="mt-1" /> </div> 
<div> 
<x-input-label for="status" :value="__('Status')" /> 
<select id="status" name="status" class="mt-1 min-h-touch rounded-md border-rule bg-paper text-ink focus:border-focus focus:ring-focus"> <option value="">{{ __('All') }}</option> <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option> <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option> </select> </div> 
<x-primary-button>{{ __('Filter') }}</x-primary-button> </form> 
<a href="{{ route('admin.glosses.create') }}" class="min-h-touch inline-flex items-center rounded-md bg-paper-2 px-4 py-2 text-sm font-semibold text-paper"> {{ __('New gloss') }} </a> </div> 
<form method="POST" action="{{ route('admin.glosses.bulk-deactivate') }}"> @csrf 
<div class="overflow-x-auto rounded-card border border-rule"> 
<table class="min-w-full divide-y divide-rule text-sm"> 
<thead class="bg-paper-2"> 
<tr> <th class="px-3 py-3 text-left"><span class="sr-only">{{ __('Select') }}</span></th> <th class="px-3 py-3 text-left font-semibold">{{ __('Index') }}</th> <th class="px-3 py-3 text-left font-semibold">{{ __('BM') }}</th> <th class="px-3 py-3 text-left font-semibold">{{ __('EN') }}</th> <th class="px-3 py-3 text-left font-semibold">{{ __('Category') }}</th> <th class="px-3 py-3 text-left font-semibold">{{ __('Status') }}</th> <th class="px-3 py-3 text-right font-semibold">{{ __('Actions') }}</th> </tr> </thead> 
<tbody class="divide-y divide-rule bg-paper"> @foreach ($glosses as $gloss) 
<tr> <td class="px-3 py-2"> 
<input type="checkbox" name="ids[]" value="{{ $gloss->id }}" aria-label="{{ __('Select :label', ['label' => $gloss->label_bm]) }}" class="rounded border-rule"> </td> <td class="px-3 py-2">{{ $gloss->model_index ?? '—' }}</td> <td class="px-3 py-2 font-medium">{{ $gloss->label_bm }}</td> <td class="px-3 py-2">{{ $gloss->label_en }}</td> <td class="px-3 py-2">{{ $gloss->category }}</td> <td class="px-3 py-2"> <span class="inline-flex items-center gap-1"> <span aria-hidden="true">{{ $gloss->is_active ? '●' : '○' }}</span> {{ $gloss->is_active ? __('Active') : __('Inactive') }} </span> </td> <td class="px-3 py-2 text-right"> 
<div class="inline-flex flex-wrap justify-end gap-2"> 
<a href="{{ route('admin.glosses.edit', $gloss) }}" class="font-medium text-ink underline">{{ __('Edit') }}</a> 
<button type="submit" form="toggle-{{ $gloss->id }}" class="font-medium text-ink underline"> {{ $gloss->is_active ? __('Deactivate') : __('Activate') }} </button> </div> </td> </tr> @endforeach </tbody> </table> </div> 
<div class="mt-3 flex flex-wrap gap-3"> 
<x-secondary-button type="submit">{{ __('Deactivate selected') }}</x-secondary-button> </div> </form> @foreach ($glosses as $gloss) 
<form id="toggle-{{ $gloss->id }}" method="POST" action="{{ route('admin.glosses.toggle', $gloss) }}" class="hidden"> @csrf </form> @endforeach 
<div class="mt-6">{{ $glosses->links() }}</div> </div> </x-app-layout> 