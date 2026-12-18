<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_contexts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('raw_story');
            $table->text('situation')->nullable();
            $table->text('main_difficulty')->nullable();
            $table->text('recurring_thoughts')->nullable();
            $table->text('triggers')->nullable();
            $table->text('emotional_need')->nullable();
            $table->text('goal')->nullable();
            $table->text('ai_summary')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_contexts');
    }
};
