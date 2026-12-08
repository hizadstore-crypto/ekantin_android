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
        Schema::create('santri', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_induk', 50)->unique()->index();
            $table->string('nama');
            $table->string('kelas_kamar', 100);
            $table->string('nama_orang_tua');
            $table->string('no_hp_orang_tua', 20);
            $table->decimal('saldo', 15, 2)->default(0);
            $table->enum('status_hutang', ['belum_diizinkan', 'diizinkan', 'diblokir'])->default('belum_diizinkan');
            $table->decimal('batas_hutang', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('santri');
    }
};
