<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventes', function (Blueprint $table) {
            if (!Schema::hasColumn('ventes', 'lot_recolte_id')) {
                $table->foreignId('lot_recolte_id')->nullable()->after('recolte_id')->constrained('lots_recoltes')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('ventes', function (Blueprint $table) {
            if (Schema::hasColumn('ventes', 'lot_recolte_id')) {
                $table->dropConstrainedForeignId('lot_recolte_id');
            }
        });
    }
};
