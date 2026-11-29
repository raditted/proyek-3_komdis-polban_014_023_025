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
        Schema::create('catatan_investigasi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('laporan_id')->constrained('laporan')->cascadeOnDelete();
            $table->foreignId('pencatat_id')->constrained('users')->restrictOnDelete();
            $table->string('jenis_catatan', 30);
            $table->text('isi_catatan');
            $table->boolean('dihadiri')->nullable();
            $table->string('lampiran_path')->nullable();
            $table->dateTime('dicatat_pada');
            $table->timestamps();

            $table->index(['laporan_id', 'jenis_catatan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('catatan_investigasi');
    }
};
