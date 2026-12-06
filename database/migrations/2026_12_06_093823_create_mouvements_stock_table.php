<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvements_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exploitation_id')->constrained('exploitations')->restrictOnDelete();
            $table->foreignId('stock_id');
            $table->foreignId('campagne_id')->nullable();
            $table->foreignId('unite_id')->constrained('unites_mesure')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('type_mouvement', 30);
            $table->decimal('quantite', 14, 3);
            $table->dateTime('date_mouvement');
            $table->string('motif', 255)->nullable();
            $table->foreignId('mouvement_origine_id')->nullable()->constrained('mouvements_stock')->restrictOnDelete();
            $table->timestamps();

            $table->index(['stock_id', 'date_mouvement']);
            $table->index(['exploitation_id', 'type_mouvement']);
            $table->foreign(['stock_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('stocks')
                ->restrictOnDelete();
            $table->foreign(['campagne_id', 'exploitation_id'])
                ->references(['id', 'exploitation_id'])
                ->on('campagnes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_stock');
    }
};
