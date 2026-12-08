<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Insert default settings
        DB::table('settings')->insert([
            ['key' => 'app_name', 'value' => 'Sistem Kantin Pesantren', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'pesantren_name', 'value' => 'Pondok Pesantren', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'pesantren_address', 'value' => '', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'pesantren_phone', 'value' => '', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'pesantren_email', 'value' => '', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'logo', 'value' => null, 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'footer_text', 'value' => 'Terima kasih atas kepercayaan Anda', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
