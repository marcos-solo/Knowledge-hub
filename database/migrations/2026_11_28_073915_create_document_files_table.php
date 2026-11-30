<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('document_files', function (Blueprint $table) {
        $table->id();

        $table->foreignId('document_id')
            ->constrained()
            ->cascadeOnDelete();

        $table->string('file_name');

        $table->string('original_name');

        $table->string('file_path');

        $table->string('disk')->default('local');

        $table->string('mime_type')->nullable();

        $table->unsignedBigInteger('file_size')->default(0);

        $table->string('file_format', 20)->nullable();

        $table->unsignedInteger('version')->default(1);

        $table->boolean('is_primary')->default(false);

        $table->string('processing_status')
            ->default('pending');

        $table->timestamps();

        $table->index(['document_id', 'is_primary']);
    });
}

public function down(): void
{
    Schema::dropIfExists('document_files');
}
};
