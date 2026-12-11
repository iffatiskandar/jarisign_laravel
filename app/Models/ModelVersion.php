<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelVersion extends Model
{
    protected $fillable = [
        'label', 'arch', 'path', 'input_shape', 'metrics_json', 'is_production',
    ];

    protected function casts(): array
    {
        return [
            'input_shape' => 'array',
            'metrics_json' => 'array',
            'is_production' => 'boolean',
        ];
    }

    public function recognitions()
    {
        return $this->hasMany(Recognition::class);
    }

    public function threshold(): float
    {
        return (float) data_get($this->metrics_json, 'calibration.threshold', 0.5);
    }

    public static function production(): ?self
    {
        return static::where('is_production', true)->first();
    }
}
