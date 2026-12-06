<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('intrants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('unite_id')->constrained('unites_mesure')->restrictOnDelete();
            $table->string('nom', 150);
            $table->string('categorie', 50)->nullable();
            $table->boolean('actif')->default(true);
            $table->boolean('is_phytosanitaire')->default(false);
            $table->string('substance_active', 150)->nullable();
            $table->unsignedInteger('delai_avant_recolte_jours')->nullable();
            $table->string('photo_etiquette_path')->nullable(); // D2: photo facultative
            $table->timestamps();

            $table->unique(['exploitation_id', 'nom']);
            $table->unique(['id', 'exploitation_id']);
            $table->index(['exploitation_id', 'actif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('intrants');
    }
};
