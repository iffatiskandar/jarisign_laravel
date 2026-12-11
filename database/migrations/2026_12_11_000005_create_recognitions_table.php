<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recognitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('recognition_sessions')->cascadeOnDelete();
            $table->foreignId('gloss_id')->nullable()->constrained()->nullOnDelete();
            $table->float('confidence')->nullable();
            $table->float('latency_ms')->nullable();
            $table->foreignId('model_version_id')->constrained('model_versions')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['session_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recognitions');
    }
};
