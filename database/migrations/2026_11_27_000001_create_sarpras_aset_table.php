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
        Schema::create('sarpras_aset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_barang_id')
                ->constrained('sarpras_master_data_barang')
                ->restrictOnDelete();
            $table->foreignId('ruangan_id')
                ->constrained('sarpras_master_ruangan')
                ->restrictOnDelete();
            $table->string('kode_inventaris', 60)->unique();
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])->default('baik');
            $table->enum('status', ['aktif', 'perbaikan', 'afkir'])->default('aktif');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['data_barang_id', 'kondisi'], 'idx_sarpras_aset_barang_kondisi');
            $table->index(['ruangan_id', 'kondisi'], 'idx_sarpras_aset_ruangan_kondisi');
            $table->index('status', 'idx_sarpras_aset_status');
            $table->index('deleted_at', 'idx_sarpras_aset_deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sarpras_aset');
    }
};

