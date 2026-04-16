<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versioning des documents de connaissance
        Schema::create('knowledge_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_document_id')->constrained()->cascadeOnDelete();
            $table->integer('version_number');
            $table->longText('content_raw');
            $table->longText('content_clean')->nullable();
            $table->string('change_reason')->nullable();
            $table->string('changed_by')->nullable();
            $table->timestamp('created_at');

            $table->index(['knowledge_document_id', 'version_number']);
        });

        // Tags libres pour la base de connaissance
        Schema::create('knowledge_tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->string('color', 7)->nullable(); // HEX
            $table->timestamps();

            $table->unique(['bot_id', 'slug']);
        });

        // Table pivot document <-> tag
        Schema::create('knowledge_document_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_document_id')->constrained()->cascadeOnDelete();
            $table->foreignId('knowledge_tag_id')->constrained('knowledge_tags')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['knowledge_document_id', 'knowledge_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_document_tag');
        Schema::dropIfExists('knowledge_tags');
        Schema::dropIfExists('knowledge_document_versions');
    }
};
