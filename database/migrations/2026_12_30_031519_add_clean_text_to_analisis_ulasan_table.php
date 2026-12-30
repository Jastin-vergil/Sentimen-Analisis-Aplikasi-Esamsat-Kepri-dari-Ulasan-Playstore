<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('analisis_ulasan', 'clean_text')) {
            Schema::table('analisis_ulasan', function (Blueprint $table) {
                $table->text('clean_text')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('analisis_ulasan', 'clean_text')) {
            Schema::table('analisis_ulasan', function (Blueprint $table) {
                $table->dropColumn('clean_text');
            });
        }
    }
};