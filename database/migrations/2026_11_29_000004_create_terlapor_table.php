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
        Schema::create('terlapor', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jurusan_id')->constrained('jurusan')->restrictOnDelete();
            $table->string('nim', 30)->nullable()->unique();
            $table->string('nama');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('terlapor');
    }
};
