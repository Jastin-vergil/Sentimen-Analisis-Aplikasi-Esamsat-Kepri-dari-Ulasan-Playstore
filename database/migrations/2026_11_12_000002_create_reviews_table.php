<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('text');
            $t->enum('status', ['pending', 'done', 'failed'])->default('pending')->index();
            $t->enum('label', ['positif', 'netral', 'negatif'])->nullable()->index();
            $t->decimal('confidence', 5, 2)->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('reviews'); }
};
