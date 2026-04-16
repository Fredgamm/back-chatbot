<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Canaux de diffusion du bot (widget web, futur: WhatsApp, Messenger...)
        Schema::create('bot_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bot_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('web_widget'); // web_widget, api, whatsapp, messenger
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->jsonb('config')->nullable();
            $table->timestamps();

            $table->index(['bot_id', 'type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_channels');
    }
};
