<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('composts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->string('nom', 150);
            $table->string('type_dechet', 120)->nullable();
            $table->string('methode', 80)->nullable(); // tas, bac, lombricompost, andain
            $table->date('date_debut');
            $table->date('date_maturite_prevue')->nullable();
            $table->string('statut', 20)->default('en_cours'); // en_cours,mur,utilise,archive
            $table->decimal('volume', 12, 2)->nullable();
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->string('localisation', 150)->nullable();
            $table->string('photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exploitation_id', 'statut', 'date_debut']);
        });

        Schema::create('suivi_composts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('compost_id')->constrained('composts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('date_releve');
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('humidite', 5, 2)->nullable();
            $table->string('action', 60)->default('controle'); // controle, retournement, arrosage, ajout_matiere
            $table->string('photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exploitation_id', 'compost_id', 'date_releve'], 'suivi_composts_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suivi_composts');
        Schema::dropIfExists('composts');
    }
};
