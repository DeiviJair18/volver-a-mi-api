<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('post_reports', 'resolved_at')) {
                $table->timestamp('resolved_at')->nullable()->after('reason');
            }

            if (! Schema::hasColumn('post_reports', 'resolved_by')) {
                $table->foreignId('resolved_by')
                    ->nullable()
                    ->after('resolved_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('post_reports', function (Blueprint $table) {
            if (Schema::hasColumn('post_reports', 'resolved_by')) {
                $table->dropConstrainedForeignId('resolved_by');
            }

            if (Schema::hasColumn('post_reports', 'resolved_at')) {
                $table->dropColumn('resolved_at');
            }
        });
    }
};
