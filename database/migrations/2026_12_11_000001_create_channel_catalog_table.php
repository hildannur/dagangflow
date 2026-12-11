<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('category', 40)->index();
            $table->text('description')->nullable();
            $table->text('search_text')->nullable();
            $table->string('website_url', 255)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->json('aliases')->nullable();
            $table->json('country_codes')->nullable();
            $table->string('country_search', 255)->nullable();
            $table->string('coverage_type', 30)
                ->default('unverified');
            $table->string('integration_status', 30)
                ->default('not_configured');
            $table->unsignedInteger('sort_order')->default(100);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_catalog');
    }
};