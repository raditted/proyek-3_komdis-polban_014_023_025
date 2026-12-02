<?php

use App\Enums\StatusKasus;
use App\Enums\StatusPelapor;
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
        Schema::create('laporan', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_laporan', 40)->unique();
            $table->string('tahun_akademik', 20);
            $table->string('nama_pelapor');
            $table->string('no_hp_pelapor', 30);
            $table->string('email_pelapor')->nullable();
            $table->string('status_pelapor', 30)->default(StatusPelapor::MAHASISWA->value);
            $table->foreignId('terlapor_id')->constrained('terlapor')->restrictOnDelete();
            $table->foreignId('jurusan_id')->constrained('jurusan')->restrictOnDelete();
            $table->foreignId('kriteria_dugaan_id')->constrained('kriteria_pelanggaran')->restrictOnDelete();
            $table->foreignId('pj_komdis_id')->nullable()->constrained('anggota_komdis')->nullOnDelete();
            $table->text('uraian');
            $table->date('tanggal_kejadian');
            $table->string('penerbit_dokumen')->nullable();
            $table->boolean('persetujuan_itikad_baik')->default(true);
            $table->string('status', 30)->default(StatusKasus::DIAJUKAN->value);
            $table->json('checklist_verifikasi')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();

            $table->index(['status', 'jurusan_id']);
            $table->index('tahun_akademik');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan');
    }
};
