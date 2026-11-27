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
        Schema::create('sarpras_riwayat_aset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aset_id')
                ->constrained('sarpras_aset')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->enum('jenis_aktivitas', [
                'registrasi',
                'mutasi_ruangan',
                'perubahan_kondisi',
                'perubahan_status',
                'perubahan_data',
                'penghapusan',
            ]);
            $table->foreignId('ruangan_lama_id')
                ->nullable()
                ->constrained('sarpras_master_ruangan')
                ->nullOnDelete();
            $table->foreignId('ruangan_baru_id')
                ->nullable()
                ->constrained('sarpras_master_ruangan')
                ->nullOnDelete();
            $table->string('kondisi_lama', 30)->nullable();
            $table->string('kondisi_baru', 30)->nullable();
            $table->string('status_lama', 30)->nullable();
            $table->string('status_baru', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['aset_id', 'created_at'], 'idx_sarpras_riwayat_aset_waktu');
            $table->index('jenis_aktivitas', 'idx_sarpras_riwayat_jenis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sarpras_riwayat_aset');
    }
};

