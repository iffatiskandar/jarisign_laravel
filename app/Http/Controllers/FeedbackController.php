<?php

namespace App\Http\Controllers;

use App\Models\Feedback;
use App\Models\Gloss;
use App\Models\Recognition;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function create(Request $request)
    {
        $recognition = $request->filled('recognition_id')
            ? Recognition::with(['gloss', 'modelVersion'])->findOrFail($request->integer('recognition_id'))
            : null;

        $glosses = Gloss::active()->orderBy('label_bm')->get();

        return view('feedback.create', compact('recognition', 'glosses'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'recognition_id' => ['required', 'integer', 'exists:recognitions,id'],
            'correct_gloss_id' => ['required', 'integer', 'exists:glosses,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $recognition = Recognition::findOrFail($data['recognition_id']);
        $gloss = Gloss::active()->findOrFail($data['correct_gloss_id']);

        if ($recognition->gloss_id !== null && $recognition->gloss_id === $gloss->id) {
            return back()->withErrors([
                'correct_gloss_id' => 'Choose a gloss different from the predicted one.',
            ])->withInput();
        }

        Feedback::create([
            'recognition_id' => $recognition->id,
            'correct_gloss_id' => $gloss->id,
            'note' => $data['note'] ?? null,
            'resolved' => false,
            'is_active' => true,
        ]);

        return redirect()->route('home')->with('status', 'Thank you — your correction was recorded.');
    }
}
