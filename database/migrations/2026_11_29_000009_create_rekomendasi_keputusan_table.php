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
        Schema::create('rekomendasi_keputusan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_id')->unique()->constrained('laporan')->cascadeOnDelete();
            $table->foreignId('kriteria_ditetapkan_id')->constrained('kriteria_pelanggaran')->restrictOnDelete();
            $table->string('tingkat_ditetapkan', 20);
            $table->string('luas_dampak', 30);
            $table->text('dasar_penetapan')->nullable();
            $table->text('rekomendasi_sanksi');
            $table->foreignId('direktur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status_keputusan', 20)->nullable();
            $table->text('keputusan_sanksi')->nullable();
            $table->text('catatan_direktur')->nullable();
            $table->dateTime('diputuskan_pada')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_sk_path')->nullable();
            $table->text('pelaksanaan_sanksi')->nullable();
            $table->dateTime('sanksi_terlaksana_pada')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekomendasi_keputusan');
    }
};
