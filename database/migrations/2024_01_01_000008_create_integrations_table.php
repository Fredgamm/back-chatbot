<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // email, crm, calendar, webhook, openai
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->jsonb('config')->nullable();
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_status')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('integration_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_account_id')->constrained()->cascadeOnDelete();
            $table->string('event');
            $table->string('status'); // success, failed
            $table->jsonb('payload')->nullable();
            $table->text('error')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['integration_account_id', 'status']);
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('source'); // wordpress, crm, etc.
            $table->string('event_type');
            $table->jsonb('payload');
            $table->string('status')->default('pending'); // pending, processed, failed
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['source', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('integration_accounts');
    }
};
