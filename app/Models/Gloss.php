<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Gloss extends Model
{
    protected $fillable = [
        'model_index', 'label_bm', 'label_en', 'description', 'description_en',
        'category', 'diagram_url', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'model_index' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function recognitions()
    {
        return $this->hasMany(Recognition::class);
    }

    public function feedback()
    {
        return $this->hasMany(Feedback::class, 'correct_gloss_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function label(string $lang = 'bm'): string
    {
        return $lang === 'en' ? $this->label_en : $this->label_bm;
    }

    public function descriptionText(string $lang = 'bm'): ?string
    {
        return $lang === 'en' ? $this->description_en : $this->description;
    }
}
