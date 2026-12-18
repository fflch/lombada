<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicados = DB::table('tbclassificacao')
            ->select('classificacao', 'setor')
            ->whereNotNull('setor')
            ->groupBy('classificacao', 'setor')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicados) {
            throw new RuntimeException(
                'Existem classificações duplicadas por setor. Remova as duplicatas antes de aplicar o índice único.'
            );
        }

        Schema::table('tbclassificacao', function (Blueprint $table) {
            $table->unique(['classificacao', 'setor'], 'tbclassificacao_classificacao_setor_unique');
        });
    }

    public function down(): void
    {
        Schema::table('tbclassificacao', function (Blueprint $table) {
            $table->dropUnique('tbclassificacao_classificacao_setor_unique');
        });
    }
};
