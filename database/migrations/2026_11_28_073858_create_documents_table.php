<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::create('documents', function (Blueprint $table) {
        $table->id();

        $table->foreignId('organization_id')
            ->nullable()
            ->constrained()
            ->cascadeOnDelete();

        $table->foreignId('category_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->foreignId('uploaded_by')
            ->nullable()
            ->constrained('users')
            ->nullOnDelete();

        $table->string('title');

        $table->string('slug')->unique();

        $table->string('document_type');
        // book, research, journal, report, manual, thesis

        $table->string('visibility')->default('public');
        // public, private, organization

        $table->string('status')->default('draft');
        // draft, pending, published, archived

        $table->text('abstract')->nullable();

        $table->longText('description')->nullable();

        $table->string('language', 10)->default('en');

        $table->string('isbn')->nullable()->index();
        $table->string('doi')->nullable()->index();

        $table->date('published_at')->nullable();

        $table->unsignedBigInteger('views_count')->default(0);
        $table->unsignedBigInteger('downloads_count')->default(0);

        $table->json('metadata')->nullable();

        $table->timestamps();
        $table->softDeletes();

        $table->index(['visibility', 'status']);
        $table->index(['organization_id', 'visibility']);
        $table->index(['category_id', 'document_type']);
    });
}

public function down(): void
{
    Schema::dropIfExists('documents');
}
};
