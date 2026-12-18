<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coletados', function (Blueprint $table) {
            $table->unique(['barcode', 'setor'], 'coletados_barcode_setor_unique');
        });
    }

    public function down(): void
    {
        Schema::table('coletados', function (Blueprint $table) {
            $table->dropUnique('coletados_barcode_setor_unique');
        });
    }
};
