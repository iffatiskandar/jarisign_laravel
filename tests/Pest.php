<?php

use App\Models\Gloss;
use App\Models\ModelVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function admin(): User
{
    return User::factory()->create(['role' => 'admin', 'is_enabled' => true]);
}

function viewer(): User
{
    return User::factory()->create(['role' => 'viewer', 'is_enabled' => true]);
}

function makeGloss(array $overrides = []): Gloss
{
    static $index = 0;
    $index += 1;

    return Gloss::create(array_merge([
        'model_index' => $index,
        'label_bm' => 'Gloss '.$index,
        'label_en' => 'Gloss '.$index,
        'description' => 'Description '.$index,
        'description_en' => 'Description '.$index,
        'category' => 'general',
        'diagram_url' => '/diagrams/000.svg',
        'is_active' => true,
    ], $overrides));
}

function makeModel(array $overrides = []): ModelVersion
{
    static $index = 0;
    $index += 1;

    return ModelVersion::create(array_merge([
        'label' => 'Test model '.$index,
        'arch' => 'lstm',
        'path' => '/models/test-'.$index.'.onnx',
        'input_shape' => [1, 60, 167],
        'metrics_json' => [
            'test' => ['macro_f1' => 0.925, 'top1' => 0.927],
            'calibration' => ['threshold' => 0.359],
            'onnx' => ['int8_mb' => 0.31],
        ],
        'is_production' => false,
    ], $overrides));
}
