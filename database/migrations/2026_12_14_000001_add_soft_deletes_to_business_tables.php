<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'varietes',
            'taches_culturales',
            'surveillances_sanitaires',
            'irrigations',
            'fertilisations',
            'usages_materiel',
            'clients',
            'fournisseurs',
            'ventes',
            'lots_recoltes',
            'assolements',
            'activites',
            'observations_campagne',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'varietes',
            'taches_culturales',
            'surveillances_sanitaires',
            'irrigations',
            'fertilisations',
            'usages_materiel',
            'clients',
            'fournisseurs',
            'ventes',
            'lots_recoltes',
            'assolements',
            'activites',
            'observations_campagne',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
