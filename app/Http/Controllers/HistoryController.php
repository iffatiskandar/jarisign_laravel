<?php

namespace App\Http\Controllers;

use App\Models\RecognitionSession;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $sessions = RecognitionSession::where('user_id', $request->user()->id)
            ->withCount('recognitions')
            ->withAvg('recognitions', 'confidence')
            ->orderByDesc('started_at')
            ->paginate(20);

        return view('history.index', compact('sessions'));
    }

    public function show(Request $request, RecognitionSession $session)
    {
        abort_unless($session->user_id === $request->user()->id, 403);

        $session->load(['recognitions' => fn ($query) => $query->with(['gloss', 'modelVersion'])->orderBy('created_at')]);

        return view('history.show', compact('session'));
    }
}
