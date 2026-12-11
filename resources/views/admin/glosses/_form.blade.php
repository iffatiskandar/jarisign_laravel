@php($editing = $gloss->exists)
<form method="POST" action="{{ $editing ? route('admin.glosses.update', $gloss) : route('admin.glosses.store') }}"
      enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <x-input-label for="model_index" :value="__('Model index')" />
            <x-text-input id="model_index" name="model_index" type="number" min="0" class="mt-1 block w-full"
                          :value="old('model_index', $gloss->model_index)" />
            <p class="mt-1 text-xs text-gray-500">{{ __('Leave empty for a reference-only sign the model never outputs.') }}</p>
            <x-input-error :messages="$errors->get('model_index')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="category" :value="__('Category')" />
            <x-text-input id="category" name="category" class="mt-1 block w-full" required
                          :value="old('category', $gloss->category ?? 'general')" />
            <x-input-error :messages="$errors->get('category')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="label_bm" :value="__('Malay label')" />
            <x-text-input id="label_bm" name="label_bm" class="mt-1 block w-full" required
                          :value="old('label_bm', $gloss->label_bm)" />
            <x-input-error :messages="$errors->get('label_bm')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="label_en" :value="__('English label')" />
            <x-text-input id="label_en" name="label_en" class="mt-1 block w-full" required
                          :value="old('label_en', $gloss->label_en)" />
            <x-input-error :messages="$errors->get('label_en')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="description" :value="__('Malay description')" />
            <textarea id="description" name="description" rows="3"
                      class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">{{ old('description', $gloss->description) }}</textarea>
        </div>

        <div>
            <x-input-label for="description_en" :value="__('English description')" />
            <textarea id="description_en" name="description_en" rows="3"
                      class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-900">{{ old('description_en', $gloss->description_en) }}</textarea>
        </div>
    </div>

    <div>
        <x-input-label for="diagram" :value="__('Diagram (PNG, JPG, WEBP, SVG; max 2 MB)')" />
        <input id="diagram" name="diagram" type="file" accept=".png,.jpg,.jpeg,.webp,.svg"
               class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300">
        <x-input-error :messages="$errors->get('diagram')" class="mt-2" />
        @if ($gloss->diagram_url)
            <img src="{{ $gloss->diagram_url }}" alt="{{ __('Current diagram') }}" class="mt-2 h-24 rounded border border-gray-200 dark:border-gray-700">
        @endif
    </div>

    <label class="inline-flex items-center gap-2 text-sm">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $gloss->is_active ?? true))
               class="rounded border-gray-400 text-teal-600 focus:ring-teal-500">
        {{ __('Active') }}
    </label>

    <div class="flex gap-3">
        <x-primary-button>{{ $editing ? __('Save gloss') : __('Create gloss') }}</x-primary-button>
        <a href="{{ route('admin.glosses.index') }}" class="inline-flex min-h-touch items-center text-sm font-medium text-gray-600 dark:text-gray-300 underline">
            {{ __('Cancel') }}
        </a>
    </div>
</form>
