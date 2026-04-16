<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        // Extension pgvector — optionnelle en développement
        // En production, pgvector doit être installé sur le serveur PostgreSQL
        $pgvectorAvailable = false;
        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector');
            $pgvectorAvailable = true;
        } catch (\Exception $e) {
            // pgvector non disponible — les embeddings seront stockés en JSONB
        }

        Schema::create('knowledge_sources', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // wordpress_page, wordpress_post, manual, faq, rule
            $table->string('name');
            $table->string('external_id')->nullable();
            $table->string('url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->jsonb('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('knowledge_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('knowledge_source_id')->constrained()->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->longText('content_raw');
            $table->longText('content_clean')->nullable();
            $table->string('language')->default('fr');
            $table->string('status')->default('pending'); // pending, chunked, embedded, failed
            $table->timestamp('source_updated_at')->nullable();
            $table->jsonb('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });

        Schema::create('knowledge_chunks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('knowledge_document_id')->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->text('content_clean')->nullable();
            $table->integer('chunk_index');
            $table->integer('token_count')->nullable();
            $table->string('language')->default('fr');
            $table->boolean('is_embedded')->default(false);
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('is_embedded');
            $table->index(['knowledge_document_id', 'chunk_index']);
        });

        Schema::create('knowledge_embeddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('knowledge_chunk_id')->constrained()->cascadeOnDelete();
            $table->string('model');
            $table->integer('dimensions');
            $table->timestamp('generated_at');
            // Fallback JSONB si pgvector non disponible
            $table->jsonb('embedding_json')->nullable();
            $table->timestamps();
        });

        if ($pgvectorAvailable) {
            // Colonne vectorielle pgvector native pour la recherche sémantique
            DB::statement('ALTER TABLE knowledge_embeddings ADD COLUMN embedding vector(1536)');
            // Index HNSW pour la recherche vectorielle rapide
            DB::statement('CREATE INDEX knowledge_embeddings_hnsw ON knowledge_embeddings USING hnsw (embedding vector_cosine_ops)');
        }

        Schema::create('knowledge_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('knowledge_categories');
        Schema::dropIfExists('knowledge_embeddings');
        Schema::dropIfExists('knowledge_chunks');
        Schema::dropIfExists('knowledge_documents');
        Schema::dropIfExists('knowledge_sources');
        DB::statement('DROP EXTENSION IF EXISTS vector');
    }
};
