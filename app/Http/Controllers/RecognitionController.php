<?php

namespace App\Http\Controllers;

use App\Models\Gloss;
use App\Models\ModelVersion;
use App\Models\Recognition;
use App\Models\RecognitionSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecognitionController extends Controller
{
    public function index()
    {
        $model = ModelVersion::production();
        abort_unless($model, 503, 'No production model is registered.');

        $glosses = Gloss::active()
            ->whereNotNull('model_index')
            ->orderBy('model_index')
            ->get(['id', 'model_index', 'label_bm', 'label_en', 'category']);

        $config = [
            'modelPath' => $model->path,
            'modelVersionId' => $model->id,
            'arch' => $model->arch,
            'inputShape' => $model->input_shape,
            'threshold' => $model->threshold(),
            'debug' => (bool) (config('features.debug_panel') && auth()->user()?->isAdmin()),
            'logUrl' => route('recognitions.store'),
            'glosses' => $glosses->mapWithKeys(fn (Gloss $gloss) => [
                $gloss->model_index => [
                    'id' => $gloss->id,
                    'bm' => $gloss->label_bm,
                    'en' => $gloss->label_en,
                    'url' => route('library.show', $gloss),
                    'active' => true,
                ],
            ]),
        ];

        return view('recognition.index', [
            'model' => $model,
            'config' => $config,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_id' => ['nullable', 'integer', 'exists:recognition_sessions,id'],
            'gloss_id' => ['nullable', 'integer', 'exists:glosses,id'],
            'confidence' => ['nullable', 'numeric', 'between:0,1'],
            'latency_ms' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'model_version_id' => ['required', 'integer', 'exists:model_versions,id'],
            'device' => ['nullable', 'in:mobile,tablet,desktop,unknown'],
        ]);

        if (! empty($data['gloss_id'])) {
            $gloss = Gloss::active()->find($data['gloss_id']);
            if (! $gloss) {
                return response()->json(['message' => 'That gloss is not active.'], 422);
            }
        }

        $session = null;
        if (! empty($data['session_id'])) {
            $session = RecognitionSession::findOrFail($data['session_id']);
            if ($session->user_id && $session->user_id !== $request->user()?->id) {
                abort(403);
            }
        }
        if (! $session) {
            $session = RecognitionSession::create([
                'user_id' => $request->user()?->id,
                'device' => $data['device'] ?? $this->detectDevice($request),
                'started_at' => now(),
            ]);
        }

        $recognition = Recognition::create([
            'session_id' => $session->id,
            'gloss_id' => $data['gloss_id'] ?? null,
            'confidence' => $data['confidence'] ?? null,
            'latency_ms' => $data['latency_ms'] ?? null,
            'model_version_id' => $data['model_version_id'],
        ]);

        return response()->json([
            'session_id' => $session->id,
            'recognition_id' => $recognition->id,
        ], 201);
    }

    private function detectDevice(Request $request): string
    {
        $ua = strtolower($request->userAgent() ?? '');
        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
            return 'tablet';
        }
        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }
        if ($ua !== '') {
            return 'desktop';
        }

        return 'unknown';
    }
}
