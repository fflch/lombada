<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'codpes')) {
            Schema::table('users', function (Blueprint $table) {
                $table->integer('codpes')->nullable()->after('id');
            });
        }

        if (! Schema::hasIndex('users', ['codpes'], 'unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('codpes');
            });
        }

        if (! Schema::hasColumn('users', 'nusp')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nusp', 20)->nullable()->after('codpes');
            });
        }

        if (! Schema::hasColumn('users', 'setor')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('setor', 50)->nullable()->after('remember_token');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['codpes', 'nusp', 'setor']);
        });
    }
};
