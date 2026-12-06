<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('traitements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id');
            $table->foreignId('activite_id')->nullable();
            $table->foreignId('intrant_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('produit_snapshot', 150);
            $table->string('substance_active_snapshot', 150)->nullable();
            $table->decimal('quantite_appliquee', 14, 3);
            $table->foreignId('unite_id')->constrained('unites_mesure')->restrictOnDelete();
            $table->date('date_traitement');
            $table->unsignedInteger('dar_jours_snapshot');
            $table->date('date_recolte_autorisee');
            $table->foreignId('mouvement_stock_id')->nullable();
            $table->timestamps();

            $table->unique('activite_id');
            $table->unique('mouvement_stock_id');
            $table->index(['campagne_id', 'date_traitement']);
            $table->foreign(['campagne_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('campagnes')
                ->restrictOnDelete();
            $table->foreign(['intrant_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('intrants')
                ->restrictOnDelete();
            $table->foreign(['mouvement_stock_id'])
                ->references(['id'])
                ->on('mouvements_stock')
                ->nullOnDelete();
            $table->foreign(['activite_id'])
                ->references(['id'])
                ->on('activites')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('traitements');
    }
};
