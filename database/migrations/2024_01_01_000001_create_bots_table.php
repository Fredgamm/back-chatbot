<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bots', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('tone')->default('professionnel');
            $table->text('welcome_message')->nullable();
            $table->text('fallback_message')->nullable();
            $table->boolean('is_active')->default(false);
            $table->jsonb('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bot_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('ai_model')->default('gpt-4o');
            $table->float('temperature')->default(0.7);
            $table->integer('max_tokens')->default(2048);
            $table->text('system_prompt')->nullable();
            $table->string('language')->default('fr');
            $table->boolean('allow_lead_capture')->default(true);
            $table->boolean('allow_human_handoff')->default(false);
            $table->integer('retrieval_top_k')->default(5);
            $table->float('retrieval_min_score')->default(0.70);
            $table->jsonb('extra')->nullable();
            $table->timestamps();
        });

        Schema::create('bot_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('avatar_url')->nullable();
            $table->string('display_name')->nullable();
            $table->string('company_name')->nullable();
            $table->string('primary_color', 7)->default('#2563EB');
            $table->jsonb('widget_config')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_profiles');
        Schema::dropIfExists('bot_settings');
        Schema::dropIfExists('bots');
    }
};
