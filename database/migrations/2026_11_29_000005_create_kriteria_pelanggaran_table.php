<?php

use App\Enums\StatusKriteria;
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
        Schema::create('kriteria_pelanggaran', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 30);
            $table->unsignedInteger('versi')->default(1);
            $table->foreignId('parent_id')->nullable()->constrained('kriteria_pelanggaran')->nullOnDelete();
            $table->string('kategori_aturan', 30);
            $table->string('nama_pelanggaran');
            $table->string('tingkat', 20);
            $table->string('dokumen_sumber');
            $table->string('pasal', 100);
            $table->string('tautan_resmi', 500)->nullable();
            $table->text('deskripsi');
            $table->text('sanksi_minimal');
            $table->text('sanksi_maksimal');
            $table->text('sanksi_acuan')->nullable();
            $table->string('status', 20)->default(StatusKriteria::AKTIF->value);
            $table->timestamps();

            $table->unique(['kode', 'versi']);
            $table->index(['status', 'kategori_aturan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kriteria_pelanggaran');
    }
};
