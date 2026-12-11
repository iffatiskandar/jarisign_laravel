<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Recognition;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RecognitionLogController extends Controller
{
    public function index(Request $request)
    {
        $recognitions = $this->query($request)->paginate(50)->withQueryString();

        return view('admin.logs.index', [
            'recognitions' => $recognitions,
            'models' => \App\Models\ModelVersion::orderBy('label')->get(),
            'glosses' => \App\Models\Gloss::orderBy('label_bm')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->query($request);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['timestamp', 'session', 'gloss', 'confidence', 'latency_ms', 'model_version']);
            foreach ($query->cursor() as $recognition) {
                fputcsv($out, [
                    optional($recognition->created_at)->toIso8601String(),
                    $recognition->session_id,
                    $recognition->gloss?->label_bm ?? 'Uncertain',
                    $recognition->confidence,
                    $recognition->latency_ms,
                    $recognition->modelVersion?->label,
                ]);
            }
            fclose($out);
        }, 'recognition-log.csv', ['Content-Type' => 'text/csv']);
    }

    private function query(Request $request)
    {
        return Recognition::query()
            ->with(['gloss', 'modelVersion', 'session.user'])
            ->when($request->filled('gloss'), fn ($q) => $q->where('gloss_id', $request->integer('gloss')))
            ->when($request->filled('model'), fn ($q) => $q->where('model_version_id', $request->integer('model')))
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->when($request->filled('min_confidence'), fn ($q) => $q->where('confidence', '>=', (float) $request->min_confidence))
            ->orderByDesc('created_at');
    }
}
