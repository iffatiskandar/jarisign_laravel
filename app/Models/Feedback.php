<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'recognition_id', 'correct_gloss_id', 'note', 'resolved', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'resolved' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function recognition()
    {
        return $this->belongsTo(Recognition::class);
    }

    public function correctGloss()
    {
        return $this->belongsTo(Gloss::class, 'correct_gloss_id');
    }
}
