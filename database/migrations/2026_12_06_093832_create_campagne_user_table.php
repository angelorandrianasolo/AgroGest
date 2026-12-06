<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campagne_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campagne_id')->constrained('campagnes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('affecte_par')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('affecte_le')->nullable();
            $table->boolean('actif')->default(true);
            $table->boolean('peut_enregistrer_activites')->default(false);
            $table->boolean('peut_enregistrer_traitements')->default(false);
            $table->boolean('peut_declarer_recoltes')->default(false);
            $table->timestamps();

            $table->unique(['campagne_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campagne_user');
    }
};
