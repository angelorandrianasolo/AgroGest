<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('previsions_recolte', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id');
            $table->foreignId('unite_id')->constrained('unites_mesure')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('numero_version');
            $table->decimal('quantite_prevue', 14, 3);
            $table->date('date_recolte_prevue');
            $table->dateTime('cree_le');
            $table->timestamps();

            $table->unique(['campagne_id', 'numero_version']);
            $table->index(['campagne_id', 'cree_le']);
            $table->foreign(['campagne_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('campagnes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('previsions_recolte');
    }
};
