<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('glosses', function (Blueprint $table) {
            $table->id();
            $table->integer('model_index')->nullable();
            $table->string('label_bm');
            $table->string('label_en');
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->string('category')->default('general');
            $table->string('diagram_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX one_model_index ON glosses (model_index) WHERE model_index IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('glosses');
    }
};
