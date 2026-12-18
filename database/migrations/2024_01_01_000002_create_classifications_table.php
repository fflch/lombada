<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Cria a tabela 'tbclassificacao' para armazenar os códigos de classificação.
     */
    public function up(): void
    {
        Schema::create('tbclassificacao', function (Blueprint $table) {
            $table->id();
            $table->string('barcode', 100)->nullable();
            $table->string('classificacao', 255);
            $table->dateTime('data_coleta')->nullable();
            $table->dateTime('data')->nullable();
            $table->string('status', 20)->default('Novo');
            $table->string('setor', 50)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            // Índices para consultas frequentes
            $table->index('classificacao');
            $table->index('status');
            $table->index('setor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbclassificacao');
    }
};
