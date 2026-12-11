<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Increase the supported amount range without using MySQL-only SQL.
     * Laravel's schema grammar handles the column alteration for both
     * MySQL/MariaDB and SQLite (including SQLite's table-rebuild strategy).
     */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->unsignedBigInteger('amount')->default(0)->change();
        });
    }

    /**
     * Restore the previous 32-bit unsigned integer definition.
     * Note: rollback can fail if any amount exceeds the 32-bit unsigned range.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->unsignedInteger('amount')->default(0)->change();
        });
    }
};
