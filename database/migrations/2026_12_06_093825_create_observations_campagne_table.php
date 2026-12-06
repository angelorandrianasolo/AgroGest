<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('observations_campagne', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('campagne_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('description');
            $table->string('gravite', 20)->nullable();
            $table->date('date_observation');
            $table->timestamps();

            $table->index(['campagne_id', 'date_observation']);
            $table->foreign(['campagne_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('campagnes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observations_campagne');
    }
};
