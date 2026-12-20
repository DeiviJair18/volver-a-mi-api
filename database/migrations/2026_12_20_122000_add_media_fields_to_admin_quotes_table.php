<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admin_quotes', function (Blueprint $table) {
            $table->text('content')->nullable()->change();
            $table->string('url', 500)->nullable()->after('content');
            $table->string('thumbnail_url', 500)->nullable()->after('url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_quotes', function (Blueprint $table) {
            $table->dropColumn(['url', 'thumbnail_url']);
        });
    }
};
