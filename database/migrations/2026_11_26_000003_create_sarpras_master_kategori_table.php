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
        Schema::create('sarpras_master_kategori', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30);
            $table->string('nama', 150);
            $table->enum('jenis', ['aset_tetap', 'habis_pakai']);
            $table->timestamps();
            $table->softDeletes();

            $table->index('kode');
            $table->index('nama');
            $table->index('jenis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sarpras_master_kategori');
    }
};

