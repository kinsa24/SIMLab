<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->string('faq_wa_nomor')->nullable()->after('footer_kontak');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->dropColumn('faq_wa_nomor');
        });
    }
};
