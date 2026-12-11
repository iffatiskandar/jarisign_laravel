<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ModelVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ModelVersionController extends Controller
{
    public function index()
    {
        $models = ModelVersion::orderByDesc('is_production')->orderByDesc('created_at')->get();

        return view('admin.models.index', compact('models'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'arch' => ['required', Rule::in(['lstm', 'gru', 'tcn', 'cnn'])],
            'file' => ['required', 'file', 'extensions:onnx', 'max:10240'],
            'metrics_json' => ['nullable', 'json'],
        ]);

        $file = $request->file('file');
        $name = $data['arch'].'-'.substr(hash_file('sha256', $file->getRealPath()), 0, 12).'.onnx';
        $file->storeAs('models', $name, 'public');

        ModelVersion::create([
            'label' => $data['label'],
            'arch' => $data['arch'],
            'path' => Storage::disk('public')->url('models/'.$name),
            'input_shape' => [1, 60, 287],
            'metrics_json' => $request->filled('metrics_json')
                ? json_decode($data['metrics_json'], true, flags: JSON_THROW_ON_ERROR)
                : null,
            'is_production' => false,
        ]);

        return back()->with('status', 'Model registered.');
    }

    public function setProduction(ModelVersion $model)
    {
        DB::transaction(function () use ($model) {
            ModelVersion::where('is_production', true)->update(['is_production' => false]);
            $model->update(['is_production' => true]);
        });

        return back()->with('status', 'Production model switched. The recognition page reads it on next load.');
    }

    public function destroy(ModelVersion $model)
    {
        if ($model->is_production || $model->recognitions()->exists()) {
            return back()->withErrors(['model' => 'Cannot delete the production model or a model referenced by recognitions.']);
        }

        $this->deleteArtefact($model->path);
        $model->delete();

        return back()->with('status', 'Model deleted.');
    }

    private function deleteArtefact(string $path): void
    {
        $relative = null;
        if (str_starts_with($path, '/storage/')) {
            $relative = substr($path, strlen('/storage/'));
        } elseif (str_starts_with($path, '/models/')) {
            $relative = 'models/'.substr($path, strlen('/models/'));
        }
        if ($relative) {
            Storage::disk('public')->delete($relative);
            @unlink(public_path(ltrim($path, '/')));
        }
    }
}
