<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('publications', function (Blueprint $table) {
        $table->id();

        $table->foreignId('document_id')
            ->unique()
            ->constrained()
            ->cascadeOnDelete();

        $table->string('publisher')->nullable();

        $table->string('edition')->nullable();

        $table->string('volume')->nullable();

        $table->string('issue')->nullable();

        $table->string('publication_type')->nullable();

        $table->string('publication_url')->nullable();

        $table->string('license_type')->nullable();

        $table->string('copyright_holder')->nullable();

        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('publications');
}
};
