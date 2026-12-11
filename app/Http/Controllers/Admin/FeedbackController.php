<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $feedback = Feedback::with(['recognition.gloss', 'correctGloss'])
            ->when($request->filled('status'), fn ($q) => $q->where('resolved', $request->status === 'resolved'))
            ->when(! $request->boolean('inactive'), fn ($q) => $q->where('is_active', true))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.feedback.index', compact('feedback'));
    }

    public function update(Request $request, Feedback $feedback)
    {
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
            'resolved' => ['sometimes', 'boolean'],
        ]);

        $feedback->update([
            'note' => $data['note'] ?? $feedback->note,
            'resolved' => $request->boolean('resolved'),
        ]);

        return back()->with('status', 'Feedback updated.');
    }

    public function destroy(Feedback $feedback)
    {
        $feedback->update(['is_active' => false]);

        return back()->with('status', 'Feedback soft-deleted.');
    }
}
