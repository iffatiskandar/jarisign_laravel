<?php

namespace Database\Seeders;

use App\Models\Gloss;
use Illuminate\Database\Seeder;

class GlossSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/label_order.json');
        $classes = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR)['classes'];
        $now = now();
        $rows = [];

        foreach ($classes as $class) {
            $variant = str_starts_with(strtolower($class['variant_note'] ?? ''), 'alternate sign form of');
            $baseBm = str_replace('_2', '', $class['label']);
            $baseBm = str_replace('_', ' ', $baseBm);
            $baseEn = trim($class['label_en']);
            $suffix = $variant ? ' (variant 2)' : '';

            $note = trim($class['variant_note'] ?? '');
            $noteBm = $note !== '' ? ' Nota: '.$note.'.' : '';
            $noteEn = $note !== '' ? ' Note: '.$note.'.' : '';

            $rows[] = [
                'model_index' => $class['model_index'],
                'label_bm' => ucfirst($baseBm).$suffix,
                'label_en' => ucfirst($baseEn).$suffix,
                'description' => 'Isyarat BIM untuk '.$baseBm.'.'.$noteBm,
                'description_en' => 'BIM sign for '.$baseEn.'.'.$noteEn,
                'category' => $class['category'] ?: 'general',
                'diagram_url' => '/diagrams/'.str_pad((string) $class['model_index'], 3, '0', STR_PAD_LEFT).'.svg',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (Gloss::query()->count() === 0) {
            Gloss::query()->insert($rows);

            return;
        }

        foreach ($rows as $row) {
            Gloss::updateOrCreate(
                ['model_index' => $row['model_index']],
                array_diff_key($row, ['created_at' => true])
            );
        }
    }
}
