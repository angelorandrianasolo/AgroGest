<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo_profil')->default('default-avatar.png')->after('nom');
            $table->string('telephone')->nullable()->after('photo_profil');
            $table->string('adresse')->nullable()->after('telephone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('photo_profil');
            $table->dropColumn('telephone');
            $table->dropColumn('adresse');
        });
    }
};