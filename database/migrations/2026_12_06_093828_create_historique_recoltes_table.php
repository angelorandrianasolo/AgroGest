<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historique_recoltes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('recolte_id')->constrained('recoltes')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 30);
            $table->json('anciennes_valeurs')->nullable();
            $table->json('nouvelles_valeurs')->nullable();
            $table->string('motif', 255)->nullable();
            $table->dateTime('date_action');
            $table->timestamps();

            $table->index(['recolte_id', 'date_action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_recoltes');
    }
};
