<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tombos_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->index();
            $table->string('file_path');
            $table->unsignedBigInteger('total_bytes');
            $table->unsignedBigInteger('processed_bytes')->default(0);
            $table->unsignedBigInteger('processed_rows')->default(0);
            $table->unsignedBigInteger('imported_rows')->default(0);
            $table->unsignedBigInteger('skipped_rows')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('tombos_import_staging', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('import_id')->constrained('tombos_imports')->cascadeOnDelete();
            $table->string('barcode', 100);
            $table->string('tombo', 100)->nullable();
            $table->string('classificacao', 500)->nullable();
            $table->string('titulo', 500)->nullable();
            $table->timestamps();

            $table->unique(['import_id', 'barcode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tombos_import_staging');
        Schema::dropIfExists('tombos_imports');
    }
};
