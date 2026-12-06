<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recoltes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('unite_id')->constrained('unites_mesure')->restrictOnDelete();
            $table->decimal('quantite', 14, 3);
            $table->date('date_recolte');
            $table->string('statut', 20)->default('en_attente');
            $table->foreignId('validee_par')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('validee_le')->nullable();
            $table->string('motif_rejet', 255)->nullable();
            $table->timestamps();

            $table->index(['campagne_id', 'statut']);
            $table->index(['exploitation_id', 'date_recolte']);
            $table->foreign(['campagne_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('campagnes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recoltes');
    }
};
