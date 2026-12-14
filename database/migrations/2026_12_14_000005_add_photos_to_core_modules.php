<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'parcelles',
            'activites',
            'recoltes',
            'lots_recoltes',
            'taches_culturales',
            'irrigations',
            'fertilisations',
            'usages_materiel',
            'productions_animales',
            'alimentations_animaux',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'photo')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('photo')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        $tables = [
            'parcelles','activites','recoltes','lots_recoltes','taches_culturales','irrigations','fertilisations','usages_materiel','productions_animales','alimentations_animaux'
        ];
        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'photo')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('photo');
                });
            }
        }
    }
};
