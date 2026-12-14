<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('observations_campagne') && ! Schema::hasColumn('observations_campagne', 'photo')) {
            Schema::table('observations_campagne', function (Blueprint $table) {
                $table->string('photo')->nullable()->after('description');
            });
        }

        if (Schema::hasTable('surveillances_sanitaires') && ! Schema::hasColumn('surveillances_sanitaires', 'photo')) {
            Schema::table('surveillances_sanitaires', function (Blueprint $table) {
                $table->string('photo')->nullable()->after('symptomes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('observations_campagne') && Schema::hasColumn('observations_campagne', 'photo')) {
            Schema::table('observations_campagne', function (Blueprint $table) {
                $table->dropColumn('photo');
            });
        }
        if (Schema::hasTable('surveillances_sanitaires') && Schema::hasColumn('surveillances_sanitaires', 'photo')) {
            Schema::table('surveillances_sanitaires', function (Blueprint $table) {
                $table->dropColumn('photo');
            });
        }
    }
};
