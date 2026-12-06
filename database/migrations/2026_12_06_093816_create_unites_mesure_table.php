<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unites_mesure', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 80);
            $table->string('symbole', 20)->unique();
            $table->string('categorie', 20); // masse, volume, nombre
            $table->foreignId('unite_reference_id')->nullable()->constrained('unites_mesure')->restrictOnDelete();
            $table->decimal('facteur_conversion', 18, 6)->default(1);
            $table->timestamps();

            $table->index('categorie');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unites_mesure');
    }
};
