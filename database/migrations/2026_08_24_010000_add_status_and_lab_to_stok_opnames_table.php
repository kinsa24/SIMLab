<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->string('status')->default('berjalan')->after('tanggal_opname');
            $table->foreignId('laboratorium_id')->nullable()->after('status')->constrained('laboratoriums')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stok_opnames', function (Blueprint $table) {
            $table->dropForeign(['laboratorium_id']);
            $table->dropColumn(['status', 'laboratorium_id']);
        });
    }
};
