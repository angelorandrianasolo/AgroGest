<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('intrant_id');
            $table->decimal('quantite_disponible', 14, 3)->default(0);
            $table->decimal('seuil_alerte', 14, 3)->nullable();
            $table->timestamps();

            $table->unique(['exploitation_id', 'intrant_id']);
            $table->unique(['id', 'exploitation_id']);
            $table->foreign(['intrant_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('intrants')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
