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
        Schema::create('sarpras_master_data_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kategori_id')
                ->constrained('sarpras_master_kategori')
                ->restrictOnDelete();
            $table->string('kode_barang', 30);
            $table->string('nama_barang', 150);
            $table->string('satuan', 50);
            $table->text('spesifikasi_umum')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('kategori_id');
            $table->index('kode_barang');
            $table->index('nama_barang');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sarpras_master_data_barang');
    }
};

