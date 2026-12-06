<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type', 60);
            $table->text('description')->nullable();
            $table->date('date_activite');
            $table->decimal('cout', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['campagne_id', 'date_activite']);
            $table->index(['exploitation_id', 'type']);
            $table->foreign(['campagne_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('campagnes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activites');
    }
};
