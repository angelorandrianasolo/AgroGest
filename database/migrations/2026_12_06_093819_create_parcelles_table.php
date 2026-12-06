<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parcelles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('nom', 150);
            $table->decimal('superficie', 10, 2);
            $table->string('localisation', 255)->nullable();
            $table->string('statut', 20)->default('active');
            $table->timestamps();

            $table->unique(['exploitation_id', 'code']);
            $table->unique(['id', 'exploitation_id']); // pour FK composites
            $table->index(['exploitation_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parcelles');
    }
};
