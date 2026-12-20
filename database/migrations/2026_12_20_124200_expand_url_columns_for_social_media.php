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
            $table->text('url')->nullable()->change();
            $table->text('thumbnail_url')->nullable()->change();
        });

        Schema::table('inspiration_items', function (Blueprint $table) {
            $table->text('url')->nullable()->change();
            $table->text('thumbnail_url')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admin_quotes', function (Blueprint $table) {
            $table->string('url', 500)->nullable()->change();
            $table->string('thumbnail_url', 500)->nullable()->change();
        });

        Schema::table('inspiration_items', function (Blueprint $table) {
            $table->string('url', 500)->nullable()->change();
            $table->string('thumbnail_url', 500)->nullable()->change();
        });
    }
};
