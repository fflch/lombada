<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tombos_bff', function (Blueprint $table) {
            if (! Schema::hasColumn('tombos_bff', 'titulo')) {
                $table->string('titulo', 500)->nullable()->after('classificacao');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tombos_bff', function (Blueprint $table) {
            if (Schema::hasColumn('tombos_bff', 'titulo')) {
                $table->dropColumn('titulo');
            }
        });
    }
};
