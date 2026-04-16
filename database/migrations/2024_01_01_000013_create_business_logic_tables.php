<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Conditions associées à une règle
        Schema::create('rule_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->constrained()->cascadeOnDelete();
            $table->string('field');         // intent, page_url, state, context_key, message_count...
            $table->string('operator');      // equals, contains, starts_with, greater_than, in_list
            $table->text('value');
            $table->string('logical_op')->default('AND'); // AND / OR
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        // Actions déclenchées par une règle
        Schema::create('rule_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rule_id')->constrained()->cascadeOnDelete();
            $table->string('type');          // set_response, block_topic, add_cta, trigger_webhook, set_context
            $table->jsonb('config')->nullable();
            $table->integer('order')->default(0);
            $table->timestamps();
        });

        // Intentions détectables
        Schema::create('intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('name');          // info_request, pricing, appointment, objection, support
            $table->string('label');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('language')->default('fr');
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0);
            $table->timestamps();

            $table->unique(['bot_id', 'name']);
            $table->index(['bot_id', 'is_active']);
        });

        // Patterns de phrases associés à chaque intention
        Schema::create('intent_patterns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intent_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('keyword'); // keyword, regex, embedding
            $table->text('pattern');
            $table->float('confidence_threshold')->nullable();
            $table->string('language')->default('fr');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Stratégies de réponse associées à une intention
        Schema::create('intent_strategies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('intent_id')->constrained()->cascadeOnDelete();
            $table->string('state')->nullable();          // applicable dans cet état de conversation
            $table->string('response_type');              // standard, template, action_trigger, human_handoff
            $table->text('response_template')->nullable();
            $table->string('action_type')->nullable();    // show_cta, capture_lead, book_appointment
            $table->jsonb('action_config')->nullable();
            $table->integer('priority')->default(0);
            $table->timestamps();
        });

        // Catalogue des actions possibles du bot
        Schema::create('action_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('name');                       // capture_lead, show_button, open_form, trigger_webhook
            $table->string('label');
            $table->text('description')->nullable();
            $table->string('type');                       // conversational, ui, integration, transfer
            $table->jsonb('config_schema')->nullable();   // JSON Schema des paramètres attendus
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('action_definitions');
        Schema::dropIfExists('intent_strategies');
        Schema::dropIfExists('intent_patterns');
        Schema::dropIfExists('intents');
        Schema::dropIfExists('rule_actions');
        Schema::dropIfExists('rule_conditions');
    }
};
