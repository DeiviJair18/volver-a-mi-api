<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_contexts', function (Blueprint $table) {
            $table->unsignedSmallInteger('version_number')->default(1)->after('user_id');
            $table->boolean('is_current')->default(true)->after('version_number');
            $table->timestamp('archived_at')->nullable()->after('ai_summary');
            $table->index(['user_id', 'is_current'], 'user_contexts_user_id_is_current_index');
        });

        Schema::table('user_contexts', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('user_contexts', function (Blueprint $table) {
            $table->unique('user_id');
        });

        Schema::table('user_contexts', function (Blueprint $table) {
            $table->dropIndex('user_contexts_user_id_is_current_index');
            $table->dropColumn(['version_number', 'is_current', 'archived_at']);
        });
    }
};
