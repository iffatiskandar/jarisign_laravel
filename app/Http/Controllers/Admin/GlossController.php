<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gloss;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class GlossController extends Controller
{
    public function index(Request $request)
    {
        $glosses = Gloss::query()
            ->when($request->filled('q'), fn ($q) => $q->where(function ($q) use ($request) {
                $term = '%'.mb_strtolower($request->q).'%';
                $q->whereRaw('lower(label_bm) like ?', [$term])
                    ->orWhereRaw('lower(label_en) like ?', [$term]);
            }))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('model_index')
            ->paginate(25)
            ->withQueryString();

        return view('admin.glosses.index', compact('glosses'));
    }

    public function create()
    {
        return view('admin.glosses.create', ['gloss' => new Gloss(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['diagram_url'] = $this->diagramUrl($request);
        Gloss::create($data);

        return redirect()->route('admin.glosses.index')->with('status', 'Gloss created.');
    }

    public function edit(Gloss $gloss)
    {
        return view('admin.glosses.edit', compact('gloss'));
    }

    public function update(Request $request, Gloss $gloss)
    {
        $data = $this->validated($request, $gloss);
        if ($request->hasFile('diagram')) {
            $data['diagram_url'] = $this->diagramUrl($request);
        }
        $gloss->update($data);

        return redirect()->route('admin.glosses.index')->with('status', 'Gloss updated.');
    }

    public function destroy(Gloss $gloss)
    {
        $gloss->update(['is_active' => false]);

        return back()->with('status', 'Gloss deactivated. History is preserved.');
    }

    public function toggle(Gloss $gloss)
    {
        $gloss->update(['is_active' => ! $gloss->is_active]);

        return back()->with('status', $gloss->is_active ? 'Gloss activated.' : 'Gloss deactivated.');
    }

    public function bulkDeactivate(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:glosses,id'],
        ]);

        Gloss::whereIn('id', $data['ids'])->update(['is_active' => false]);

        return back()->with('status', count($data['ids']).' glosses deactivated.');
    }

    private function validated(Request $request, ?Gloss $gloss = null): array
    {
        return $request->validate([
            'model_index' => [
                'nullable', 'integer', 'min:0',
                Rule::unique('glosses', 'model_index')->ignore($gloss),
            ],
            'label_bm' => ['required', 'string', 'max:255'],
            'label_en' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'diagram' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ]) + ['is_active' => $request->boolean('is_active')];
    }

    private function diagramUrl(Request $request): ?string
    {
        if (! $request->hasFile('diagram')) {
            return null;
        }
        $path = $request->file('diagram')->store('diagrams', 'public');

        return Storage::disk('public')->url($path);
    }
}
