<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Cria a tabela 'tombos_bff' para armazenar dados de tombamento.
     */
    public function up(): void
    {
        Schema::create('tombos_bff', function (Blueprint $table) {
            $table->id();
            $table->string('barcode', 100)->nullable()->unique();
            $table->string('tombo', 100)->nullable();
            $table->string('classificacao', 500)->nullable();
            $table->string('titulo', 500)->nullable();
            $table->timestamps();

            // Índices
            $table->index('barcode');
            $table->index('classificacao');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tombos_bff');
    }
};
