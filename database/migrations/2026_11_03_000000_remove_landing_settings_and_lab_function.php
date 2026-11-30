<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pengaturan_landings');

        if (Schema::hasColumn('laboratoriums', 'fungsi')) {
            Schema::table('laboratoriums', function (Blueprint $table) {
                $table->dropColumn('fungsi');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('laboratoriums', 'fungsi')) {
            Schema::table('laboratoriums', function (Blueprint $table) {
                $table->text('fungsi')->nullable()->after('foto');
            });
        }

        Schema::create('pengaturan_landings', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });
    }
};
