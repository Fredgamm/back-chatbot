<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Logs détaillés de chaque recherche sémantique RAG
        Schema::create('retrieval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->text('query');
            $table->string('embedding_model');
            $table->integer('chunks_returned');
            $table->float('top_score')->nullable();
            $table->float('min_score_threshold');
            $table->jsonb('chunk_ids')->nullable();      // IDs des chunks retournés
            $table->integer('latency_ms')->nullable();
            $table->timestamps();

            $table->index(['bot_id', 'created_at']);
            $table->index('conversation_id');
        });

        // Statistiques agrégées journalières par conversation
        Schema::create('conversation_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->date('stat_date');
            $table->integer('total_conversations')->default(0);
            $table->integer('active_conversations')->default(0);
            $table->integer('closed_conversations')->default(0);
            $table->integer('total_messages')->default(0);
            $table->integer('avg_messages_per_conversation')->default(0);
            $table->integer('avg_duration_seconds')->default(0);
            $table->jsonb('intent_breakdown')->nullable();
            $table->timestamps();

            $table->unique(['bot_id', 'site_id', 'stat_date']);
            $table->index(['bot_id', 'stat_date']);
        });

        // Statistiques agrégées journalières des leads
        Schema::create('lead_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->date('stat_date');
            $table->integer('total_leads')->default(0);
            $table->integer('qualified_leads')->default(0);
            $table->integer('converted_leads')->default(0);
            $table->integer('unqualified_leads')->default(0);
            $table->timestamps();

            $table->unique(['bot_id', 'site_id', 'stat_date']);
        });

        // Historique détaillé des webhooks entrants/sortants
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event_type');
            $table->string('direction');      // inbound / outbound
            $table->string('endpoint')->nullable();
            $table->jsonb('payload_json')->nullable();
            $table->integer('status_code')->nullable();
            $table->text('response_body')->nullable();
            $table->string('status')->default('pending'); // pending, success, failed
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['site_id', 'event_type']);
            $table->index(['direction', 'status']);
        });

        // Logs techniques des synchronisations WordPress
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('site_sync_id')->nullable();
            $table->string('log_level')->default('info'); // info, warning, error
            $table->text('message');
            $table->jsonb('context_json')->nullable();
            $table->timestamp('created_at');
        });

        // Centralisation des erreurs applicatives importantes
        Schema::create('error_logs', function (Blueprint $table) {
            $table->id();
            $table->string('module');                    // ai, retrieval, webhook, sync, conversation
            $table->string('context_type')->nullable();
            $table->unsignedBigInteger('context_id')->nullable();
            $table->string('severity')->default('error'); // warning, error, critical
            $table->string('error_code')->nullable();
            $table->text('message');
            $table->longText('stack_trace')->nullable();
            $table->jsonb('payload_json')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['module', 'severity', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_logs');
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('lead_stats');
        Schema::dropIfExists('conversation_stats');
        Schema::dropIfExists('retrieval_logs');
    }
};
