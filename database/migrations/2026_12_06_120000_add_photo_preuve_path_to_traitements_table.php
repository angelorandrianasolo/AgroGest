<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('traitements', function (Blueprint $table) {
            $table->string('photo_preuve_path')->nullable()->after('mouvement_stock_id');
        });
    }

    public function down(): void
    {
        Schema::table('traitements', function (Blueprint $table) {
            $table->dropColumn('photo_preuve_path');
        });
    }
};
