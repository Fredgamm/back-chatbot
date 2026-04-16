<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Champs de qualification capturés sur le lead
        Schema::create('lead_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('key');           // budget, project_type, deadline, company_size...
            $table->text('value')->nullable();
            $table->string('label')->nullable();
            $table->string('source')->nullable(); // user_input, ai_extracted, form
            $table->timestamps();

            $table->unique(['lead_id', 'key']);
        });

        // Historique complet des changements de statut d'un lead
        Schema::create('lead_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->string('reason')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['lead_id', 'changed_at']);
        });

        // Exécutions d'actions déclenchées pendant une conversation
        Schema::create('action_executions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('action_definition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action_type');
            $table->string('status')->default('pending'); // pending, success, failed
            $table->jsonb('payload')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'status']);
        });

        // Résultats de chaque exécution d'action
        Schema::create('action_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_execution_id')->constrained()->cascadeOnDelete();
            $table->string('status');          // success, failed, partial
            $table->jsonb('response')->nullable();
            $table->text('error')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_results');
        Schema::dropIfExists('action_executions');
        Schema::dropIfExists('lead_status_history');
        Schema::dropIfExists('lead_fields');
    }
};
