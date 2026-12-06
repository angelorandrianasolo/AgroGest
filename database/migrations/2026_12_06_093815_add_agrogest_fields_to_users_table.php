<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nom')->after('id');
            $table->boolean('is_platform_admin')->default(false)->after('password');
            $table->string('statut', 20)->default('actif')->after('is_platform_admin');
        });

        Schema::table('users', function (Blueprint $table) {
            // on remplace le champ name par nom pour rester clair en français
            if (Schema::hasColumn('users', 'name')) {
                $table->dropColumn('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->after('id');
            $table->dropColumn(['nom', 'is_platform_admin', 'statut']);
        });
    }
};
