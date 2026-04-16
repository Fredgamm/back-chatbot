<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Contexte métier accumulé pendant la conversation
        Schema::create('conversation_contexts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->string('type')->default('string'); // string, number, boolean, json
            $table->string('source')->nullable(); // user_input, ai_extracted, rule_set
            $table->timestamps();

            $table->unique(['conversation_id', 'key']);
            $table->index('conversation_id');
        });

        // Machine à états de la conversation
        Schema::create('conversation_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('state');              // greeting, discovery, objection, closing, lead_capture, handoff
            $table->string('previous_state')->nullable();
            $table->string('trigger')->nullable(); // intent, rule, action, timeout
            $table->jsonb('meta')->nullable();
            $table->timestamp('entered_at');
            $table->timestamp('exited_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'entered_at']);
        });

        // Métadonnées étendues par message
        Schema::create('message_meta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['message_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_meta');
        Schema::dropIfExists('conversation_states');
        Schema::dropIfExists('conversation_contexts');
    }
};
