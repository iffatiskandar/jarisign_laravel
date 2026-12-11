<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_versions', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('arch');
            $table->string('path');
            $table->json('input_shape');
            $table->json('metrics_json')->nullable();
            $table->boolean('is_production')->default(false);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX one_production_model ON model_versions (is_production) WHERE is_production');
    }

    public function down(): void
    {
        Schema::dropIfExists('model_versions');
    }
};
