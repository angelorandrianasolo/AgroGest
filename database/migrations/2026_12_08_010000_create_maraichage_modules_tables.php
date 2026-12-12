<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('varietes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('culture_id')->constrained('cultures')->restrictOnDelete();
            $table->foreignId('exploitation_id')->nullable()->constrained('exploitations')->nullOnDelete();
            $table->string('nom', 150);
            $table->string('cycle_jours')->nullable();
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['culture_id', 'exploitation_id', 'nom'], 'varietes_unique_nom');
        });

        Schema::table('campagnes', function (Blueprint $table) {
            $table->foreignId('variete_id')->nullable()->after('culture_id')->constrained('varietes')->nullOnDelete();
        });

        Schema::create('taches_culturales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('parcelle_id')->nullable()->constrained('parcelles')->nullOnDelete();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cree_par')->constrained('users')->restrictOnDelete();
            $table->string('titre', 180);
            $table->string('type', 60)->default('general'); // semis, irrigation, fertilisation, desherbage, recolte etc.
            $table->date('date_prevue');
            $table->date('date_realisation')->nullable();
            $table->string('statut', 20)->default('planifiee'); // planifiee,en_cours,faite,annulee
            $table->string('priorite', 20)->default('moyenne'); // basse,moyenne,haute
            $table->date('rappel_le')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['exploitation_id', 'date_prevue', 'statut']);
        });

        Schema::create('surveillances_sanitaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->restrictOnDelete();
            $table->foreignId('parcelle_id')->nullable()->constrained('parcelles')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->date('date_observation');
            $table->string('type_probleme', 40); // maladie, ravageur, carence, adventice, autre
            $table->string('organisme_nuisible', 150)->nullable();
            $table->string('niveau_gravite', 20)->default('faible');
            $table->boolean('seuil_depasse')->default(false);
            $table->string('stade_culture', 120)->nullable();
            $table->text('symptomes')->nullable();
            $table->text('protocole_recommande')->nullable();
            $table->text('action_menee')->nullable();
            $table->string('statut', 20)->default('ouvert'); // ouvert,sous_surveillance,resolu
            $table->timestamps();
            $table->index(['exploitation_id', 'campagne_id', 'date_observation'], 'surv_sanitaire_idx');
        });

        Schema::create('irrigations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->restrictOnDelete();
            $table->foreignId('parcelle_id')->nullable()->constrained('parcelles')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->date('date_irrigation');
            $table->decimal('volume_eau', 12, 3)->nullable();
            $table->unsignedInteger('duree_minutes')->nullable();
            $table->string('source_eau', 120)->nullable();
            $table->string('materiel', 150)->nullable();
            $table->decimal('cout', 12, 2)->nullable();
            $table->text('remarque')->nullable();
            $table->timestamps();
            $table->index(['exploitation_id', 'campagne_id', 'date_irrigation'], 'irrigations_idx');
        });

        Schema::create('fertilisations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->restrictOnDelete();
            $table->foreignId('parcelle_id')->nullable()->constrained('parcelles')->nullOnDelete();
            $table->foreignId('intrant_id')->nullable()->constrained('intrants')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->date('date_fertilisation');
            $table->string('type_fertilisation', 60)->default('sol'); // sol, foliaire, fertigation
            $table->string('produit', 150)->nullable();
            $table->decimal('dose', 12, 3)->nullable();
            $table->string('methode', 120)->nullable();
            $table->decimal('cout', 12, 2)->nullable();
            $table->text('remarque')->nullable();
            $table->timestamps();
            $table->index(['exploitation_id', 'campagne_id', 'date_fertilisation'], 'fertilisations_idx');
        });

        Schema::create('usages_materiel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('activite_id')->nullable()->constrained('activites')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('materiel_nom', 150);
            $table->date('date_utilisation');
            $table->decimal('duree_heures', 8, 2)->nullable();
            $table->decimal('carburant_quantite', 10, 3)->nullable();
            $table->foreignId('carburant_unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->decimal('cout', 12, 2)->nullable();
            $table->text('remarque')->nullable();
            $table->timestamps();
            $table->index(['exploitation_id', 'date_utilisation']);
        });

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->string('nom', 150);
            $table->string('type', 30)->default('particulier'); // particulier, restaurant, marche, grossiste
            $table->string('telephone', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->index(['exploitation_id', 'nom']);
        });

        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->string('nom', 150);
            $table->string('type', 60)->nullable(); // semences, engrais, materiel...
            $table->string('telephone', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('adresse', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->index(['exploitation_id', 'nom']);
        });

        Schema::create('ventes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id')->nullable()->constrained('campagnes')->nullOnDelete();
            $table->foreignId('recolte_id')->nullable()->constrained('recoltes')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('numero_document', 60)->nullable();
            $table->string('type_document', 20)->default('vente'); // vente, bon_livraison, facture
            $table->date('date_vente');
            $table->string('produit', 150);
            $table->decimal('quantite', 12, 3);
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->decimal('prix_unitaire', 12, 2)->default(0);
            $table->decimal('montant_total', 12, 2)->default(0);
            $table->string('statut', 20)->default('confirmee'); // brouillon,confirmee,livree,payee,annulee
            $table->string('mode_paiement', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['exploitation_id', 'date_vente', 'statut']);
        });

        Schema::create('lots_recoltes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('recolte_id')->constrained('recoltes')->restrictOnDelete();
            $table->foreignId('campagne_id')->constrained('campagnes')->restrictOnDelete();
            $table->string('code_lot', 80);
            $table->date('date_conditionnement')->nullable();
            $table->decimal('quantite', 12, 3);
            $table->foreignId('unite_id')->nullable()->constrained('unites_mesure')->nullOnDelete();
            $table->string('calibre', 60)->nullable();
            $table->string('qualite', 60)->nullable();
            $table->decimal('quantite_ecartee', 12, 3)->default(0);
            $table->string('motif_ecart', 255)->nullable();
            $table->string('statut', 20)->default('stocke'); // stocke,vendu,detruit
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['exploitation_id', 'code_lot']);
            $table->index(['exploitation_id', 'campagne_id']);
        });

        Schema::create('assolements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('parcelle_id')->constrained('parcelles')->restrictOnDelete();
            $table->foreignId('culture_precedente_id')->nullable()->constrained('cultures')->nullOnDelete();
            $table->foreignId('culture_suivante_id')->constrained('cultures')->restrictOnDelete();
            $table->unsignedSmallInteger('annee')->nullable();
            $table->string('statut', 20)->default('planifie'); // planifie, realise
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['exploitation_id', 'parcelle_id', 'annee']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assolements');
        Schema::dropIfExists('lots_recoltes');
        Schema::dropIfExists('ventes');
        Schema::dropIfExists('fournisseurs');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('usages_materiel');
        Schema::dropIfExists('fertilisations');
        Schema::dropIfExists('irrigations');
        Schema::dropIfExists('surveillances_sanitaires');
        Schema::dropIfExists('taches_culturales');
        Schema::table('campagnes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('variete_id');
        });
        Schema::dropIfExists('varietes');
    }
};
