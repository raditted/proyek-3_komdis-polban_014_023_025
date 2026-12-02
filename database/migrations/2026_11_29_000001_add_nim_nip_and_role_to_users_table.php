<?php

use App\Enums\RoleUser;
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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('nim_nip', 30)->nullable()->unique()->after('id');
            $table->string('role', 30)->default(RoleUser::KOMDIS_PUSAT->value)->after('password');
            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['nim_nip']);
            $table->dropIndex(['role']);
            $table->dropColumn(['nim_nip', 'role']);
        });
    }
};
