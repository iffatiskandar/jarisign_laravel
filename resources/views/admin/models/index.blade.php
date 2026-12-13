<x-app-layout> 
<x-slot name="header"> 
<h1 class="text-xl font-semibold text-ink">{{ __('Model versions') }}</h1> </x-slot> 
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8"> @include('admin._nav') @if ($errors->any()) 
<div class="mb-4 rounded-md border border-error bg-paper-2 px-4 py-3 text-sm text-error" role="alert"> {{ $errors->first() }} </div> @endif 
<div class="overflow-x-auto rounded-card border border-rule"> 
<table class="min-w-full divide-y divide-rule text-sm"> 
<thead class="bg-paper-2"> 
<tr> <th class="px-4 py-3 text-left font-semibold">{{ __('Label') }}</th> <th class="px-4 py-3 text-left font-semibold">{{ __('Arch') }}</th> <th class="px-4 py-3 text-left font-semibold">{{ __('Input') }}</th> <th class="px-4 py-3 text-left font-semibold">{{ __('Macro-F1') }}</th> <th class="px-4 py-3 text-left font-semibold">{{ __('Top-1') }}</th> <th class="px-4 py-3 text-left font-semibold">{{ __('int8 size') }}</th> <th class="px-4 py-3 text-left font-semibold">{{ __('Status') }}</th> <th class="px-4 py-3 text-right font-semibold">{{ __('Actions') }}</th> </tr> </thead> 
<tbody class="divide-y divide-rule bg-paper"> @foreach ($models as $model) 
<tr> <td class="px-4 py-3 font-medium">{{ $model->label }}</td> <td class="px-4 py-3">{{ strtoupper($model->arch) }}</td> <td class="px-4 py-3">[{{ implode(', ', $model->input_shape) }}]</td> <td class="px-4 py-3">{{ data_get($model->metrics_json, 'test.macro_f1') !== null ? number_format(data_get($model->metrics_json, 'test.macro_f1') * 100, 2).'%' : '—' }}</td> <td class="px-4 py-3">{{ data_get($model->metrics_json, 'test.top1') !== null ? number_format(data_get($model->metrics_json, 'test.top1') * 100, 2).'%' : '—' }}</td> <td class="px-4 py-3">@php($int8 = data_get($model->metrics_json, 'onnx.int8_mb') ?? data_get($model->metrics_json, 'onnx.int8.mb')){{ $int8 !== null ? number_format($int8, 2).' MB' : '—' }}</td> <td class="px-4 py-3"> @if ($model->is_production) <span class="font-semibold text-ink underline">● {{ __('Production') }}</span> @else <span class="text-muted">○ {{ __('Registered') }}</span> @endif </td> <td class="px-4 py-3"> 
<div class="flex flex-wrap justify-end gap-2"> @unless ($model->is_production) 
<button type="submit" form="production-{{ $model->id }}" class="font-medium text-ink underline"> {{ __('Set production') }} </button> 
<button type="submit" form="delete-model-{{ $model->id }}" class="font-medium text-error underline"> {{ __('Delete') }} </button> @endunless </div> </td> </tr> @endforeach </tbody> </table> </div> @foreach ($models as $model) 
<form id="production-{{ $model->id }}" method="POST" action="{{ route('admin.models.production', $model) }}" class="hidden">@csrf</form> 
<form id="delete-model-{{ $model->id }}" method="POST" action="{{ route('admin.models.destroy', $model) }}" class="hidden"> @csrf @method('DELETE') </form> @endforeach 
<section class="mt-8 rounded-card border border-rule bg-paper-2 border border-rule p-5"> 
<h2 class="text-lg font-semibold">{{ __('Register a model') }}</h2> 
<form method="POST" action="{{ route('admin.models.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4 sm:grid-cols-2"> @csrf 
<div> 
<x-input-label for="label" :value="__('Label')" /> 
<x-text-input id="label" name="label" class="mt-1 block w-full" required :value="old('label')" /> </div> 
<div> 
<x-input-label for="arch" :value="__('Architecture')" /> 
<select id="arch" name="arch" class="mt-1 block w-full rounded-md border-rule bg-paper-2"> @foreach (['lstm', 'gru', 'tcn', 'cnn'] as $arch) <option value="{{ $arch }}" @selected(old('arch') === $arch)>{{ strtoupper($arch) }}</option> @endforeach </select> </div> 
<div> 
<x-input-label for="file" :value="__('ONNX file (max 10 MB)')" /> 
<input id="file" name="file" type="file" accept=".onnx" required class="mt-1 block w-full text-sm"> </div> 
<div> 
<x-input-label for="metrics_json" :value="__('Metrics JSON (optional)')" /> 
<textarea id="metrics_json" name="metrics_json" rows="3" class="mt-1 block w-full rounded-md border-rule bg-paper-2">{{ old('metrics_json') }}</textarea> </div> 
<div class="sm:col-span-2"> 
<x-primary-button>{{ __('Register') }}</x-primary-button> </div> </form> </section> </div> </x-app-layout> 