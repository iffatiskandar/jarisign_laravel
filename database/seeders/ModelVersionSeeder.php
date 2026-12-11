<?php

namespace Database\Seeders;

use App\Models\ModelVersion;
use Illuminate\Database\Seeder;

class ModelVersionSeeder extends Seeder
{
    public function run(): void
    {
        $models = [
            ['arch' => 'lstm', 'file' => 'lstm-int8-*.onnx', 'label' => 'LSTM int8 (Phase 1)', 'metrics' => 'lstm_metrics.json', 'production' => true],
            ['arch' => 'gru', 'file' => 'gru-int8-*.onnx', 'label' => 'GRU int8 (Phase 1)', 'metrics' => 'gru_metrics.json', 'production' => false],
        ];

        ModelVersion::query()->update(['is_production' => false]);

        foreach ($models as $model) {
            $path = glob(public_path('models/'.$model['file']))[0] ?? null;
            if (! $path) {
                continue;
            }
            $metrics = json_decode(
                file_get_contents(database_path('data/'.$model['metrics'])),
                true,
                flags: JSON_THROW_ON_ERROR
            );
            $summary = [
                'params' => $metrics['params'],
                'test' => $metrics['test'],
                'calibration' => [
                    'target_precision' => data_get($metrics, 'calibration.target_precision'),
                    'threshold' => data_get($metrics, 'calibration.threshold'),
                    'val' => data_get($metrics, 'calibration.val'),
                    'test_at_threshold' => data_get($metrics, 'calibration.test_at_threshold'),
                    'reliability' => data_get($metrics, 'calibration.reliability'),
                ],
                'onnx' => [
                    'fp32_mb' => data_get($metrics, 'onnx.fp32.mb'),
                    'fp32_parity' => data_get($metrics, 'onnx.fp32.parity_max_abs_diff'),
                    'fp32_latency_ms' => data_get($metrics, 'onnx.fp32.latency'),
                    'int8_mb' => data_get($metrics, 'onnx.int8.mb'),
                    'int8_delta_pp' => data_get($metrics, 'onnx.int8.delta_vs_fp32_pp'),
                    'wasm' => data_get($metrics, 'onnx.int8.wasm'),
                ],
            ];

            ModelVersion::updateOrCreate(
                ['label' => $model['label']],
                [
                    'arch' => $model['arch'],
                    'path' => '/models/'.basename($path),
                    'input_shape' => [1, 60, 167],
                    'metrics_json' => $summary,
                    'is_production' => $model['production'],
                ]
            );
        }
    }
}
