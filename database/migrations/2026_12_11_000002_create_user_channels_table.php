<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_channels', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('channel_catalog_id')
                ->nullable()
                ->constrained('channel_catalog')
                ->nullOnDelete();

            $table->string('name', 120);
            $table->string('slug', 160);
            $table->string('category', 40)
                ->default('other')->index();

            $table->string('website_url', 255)->nullable();
            $table->string('logo_url', 500)->nullable();

            $table->string('source', 20)->default('catalog');

            $table->string('connection_status', 30)
                ->default('not_connected');

            $table->string('external_account_name', 120)
                ->nullable();

            $table->timestamp('last_synced_at')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'slug']);
            $table->unique(['user_id', 'channel_catalog_id']);
            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_channels');
    }
};