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
        Schema::create('sarpras_master_ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gedung_id')
                ->constrained('sarpras_master_gedung')
                ->restrictOnDelete();
            $table->string('kode_ruangan', 30);
            $table->string('nama_ruangan', 150);
            $table->unsignedSmallInteger('lantai')->default(1);
            $table->unsignedInteger('kapasitas')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('kode_ruangan');
            $table->index('nama_ruangan');
            $table->index('is_active');
            $table->index(['gedung_id', 'lantai']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sarpras_master_ruangan');
    }
};

