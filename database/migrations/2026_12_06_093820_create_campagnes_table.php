<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campagnes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('parcelle_id');
            $table->foreignId('culture_id')->constrained('cultures')->restrictOnDelete();
            $table->string('nom', 150);
            $table->string('variete', 120)->nullable();
            $table->date('date_debut_prevue');
            $table->date('date_fin_prevue')->nullable();
            $table->date('date_debut_reelle')->nullable();
            $table->date('date_fin_reelle')->nullable();
            $table->decimal('superficie_cultivee', 10, 2)->nullable();
            $table->string('statut', 20)->default('planifiee');
            $table->timestamps();

            $table->unique(['id', 'exploitation_id']); // pour FK composites
            $table->index(['exploitation_id', 'statut']);
            $table->index(['parcelle_id', 'statut']);

            $table->foreign(['parcelle_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('parcelles')
                ->restrictOnDelete();
        });

        // Colonne générée pour garantir 1 seule campagne en cours par parcelle (MySQL 8)
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE campagnes ADD parcelle_active_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN statut = 'en_cours' THEN parcelle_id ELSE NULL END) STORED NULL");
            DB::statement("CREATE UNIQUE INDEX campagnes_parcelle_active_unique ON campagnes (parcelle_active_id)");
        } else {
            // SQLite/tests: la règle est aussi appliquée transactionnellement dans CampagneService.
            Schema::table('campagnes', function (Blueprint $table) {
                $table->unsignedBigInteger('parcelle_active_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campagnes');
    }
};
