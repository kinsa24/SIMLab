<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('mahasiswas', 'users');

        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('mahasiswa')->after('id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('nim', 'identifier');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('last_login_at');
        });

        Schema::table('peminjamans', function (Blueprint $table) {
            $table->renameColumn('mahasiswa_id', 'user_id');
        });

        Schema::table('surat_signatures', function (Blueprint $table) {
            $table->renameColumn('mahasiswa_id', 'user_id');
        });
    }

    public function down(): void
    {
        Schema::table('surat_signatures', function (Blueprint $table) {
            $table->renameColumn('user_id', 'mahasiswa_id');
        });

        Schema::table('peminjamans', function (Blueprint $table) {
            $table->renameColumn('user_id', 'mahasiswa_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('identifier', 'nim');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::rename('users', 'mahasiswas');
    }
};
