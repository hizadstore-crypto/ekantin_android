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
        Schema::create('santri_approval_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->enum('action_type', ['approved', 'blocked', 'limit_changed']);
            $table->enum('status_before', ['belum_diizinkan', 'diizinkan', 'diblokir']);
            $table->enum('status_after', ['belum_diizinkan', 'diizinkan', 'diblokir']);
            $table->decimal('batas_hutang_before', 15, 2);
            $table->decimal('batas_hutang_after', 15, 2);
            $table->foreignId('approved_by')->constrained('users')->cascadeOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('santri_approval_history');
    }
};
