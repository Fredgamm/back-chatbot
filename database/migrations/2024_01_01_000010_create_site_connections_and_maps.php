<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Détails de connexion WordPress (OAuth, API Keys, JWT...)
        Schema::create('site_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('auth_method')->default('api_key'); // api_key, oauth2, jwt, basic
            $table->string('endpoint_url');
            $table->text('credentials_json')->nullable(); // chiffré
            $table->string('wp_version')->nullable();
            $table->string('plugin_version')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_ping_at')->nullable();
            $table->string('last_ping_status')->nullable(); // ok, timeout, error
            $table->timestamps();
        });

        // Sitemap XML / structure de navigation du site
        Schema::create('site_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('url');
            $table->string('type')->default('page'); // page, post, cpt, category, tag
            $table->string('title')->nullable();
            $table->timestamp('last_modified_at')->nullable();
            $table->string('change_frequency')->nullable(); // daily, weekly, monthly
            $table->float('priority')->nullable();
            $table->boolean('is_indexed')->default(false);
            $table->timestamps();

            $table->unique(['site_id', 'url']);
            $table->index(['site_id', 'is_indexed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_maps');
        Schema::dropIfExists('site_connections');
    }
};
