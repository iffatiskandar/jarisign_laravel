<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recognition extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'session_id', 'gloss_id', 'confidence', 'latency_ms', 'model_version_id',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'latency_ms' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function session()
    {
        return $this->belongsTo(RecognitionSession::class, 'session_id');
    }

    public function gloss()
    {
        return $this->belongsTo(Gloss::class);
    }

    public function modelVersion()
    {
        return $this->belongsTo(ModelVersion::class);
    }

    public function feedback()
    {
        return $this->hasMany(Feedback::class);
    }
}
