<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('research_metadata', function (Blueprint $table) {
        $table->id();

        $table->foreignId('document_id')
            ->unique()
            ->constrained()
            ->cascadeOnDelete();

        $table->string('research_type')->nullable();

        $table->string('institution')->nullable();

        $table->string('department')->nullable();

        $table->string('supervisor')->nullable();

        $table->string('degree_level')->nullable();

        $table->string('methodology')->nullable();

        $table->text('research_objectives')->nullable();

        $table->text('keywords')->nullable();

        $table->year('research_year')->nullable();

        $table->string('approval_status')
            ->default('pending');

        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('research_metadata');
}
};
