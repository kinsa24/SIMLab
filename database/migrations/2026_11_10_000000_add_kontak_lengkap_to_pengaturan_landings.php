<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->string('footer_telepon')->nullable()->after('footer_kontak');
            $table->string('footer_website', 2048)->nullable()->after('footer_telepon');
            $table->text('footer_maps')->nullable()->after('footer_website');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_landings', function (Blueprint $table) {
            $table->dropColumn(['footer_telepon', 'footer_website', 'footer_maps']);
        });
    }
};
