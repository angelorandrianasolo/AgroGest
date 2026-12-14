<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('troupeaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->string('nom', 150);
            $table->string('espece', 60); // bovin, ovin, caprin, volaille, porcin, autre
            $table->string('race', 120)->nullable();
            $table->unsignedInteger('effectif')->default(0);
            $table->date('date_entree')->nullable();
            $table->string('statut', 20)->default('actif'); // actif, vendu, reforme, archive
            $table->string('photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exploitation_id', 'statut']);
        });

        Schema::create('soins_animaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('troupeau_id')->constrained('troupeaux')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type_soin', 40); // vaccination, traitement, deparasitage, controle
            $table->string('produit', 150)->nullable();
            $table->date('date_soin');
            $table->string('veterinaire', 150)->nullable();
            $table->decimal('cout', 12, 2)->nullable();
            $table->unsignedInteger('delai_retrait_jours')->default(0);
            $table->date('date_fin_retrait')->nullable();
            $table->string('photo')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exploitation_id', 'troupeau_id', 'date_soin'], 'soins_animaux_idx');
        });

        Schema::create('alimentations_animaux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('troupeau_id')->constrained('troupeaux')->restrictOnDelete();
            $table->foreignId('intrant_id')->nullable()->constrained('intrants')->nullOnDelete();
            $table->foreignId('stock_mouvement_id')->nullable()->constrained('mouvements_stock')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->date('date_alimentation');
            $table->decimal('quantite', 12, 3);
            $table->decimal('cout', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exploitation_id', 'date_alimentation'], 'alimentations_idx');
        });

        Schema::create('productions_animales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('troupeau_id')->constrained('troupeaux')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->string('type_produit', 60); // lait, oeufs, viande, miel, autre
            $table->date('date_production');
            $table->decimal('quantite', 12, 3);
            $table->decimal('prix_unitaire', 12, 2)->nullable();
            $table->decimal('montant_total', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['exploitation_id', 'date_production'], 'productions_animales_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productions_animales');
        Schema::dropIfExists('alimentations_animaux');
        Schema::dropIfExists('soins_animaux');
        Schema::dropIfExists('troupeaux');
    }
};
