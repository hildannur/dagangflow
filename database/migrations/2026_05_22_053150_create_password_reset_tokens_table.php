<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * The password_reset_tokens table is already created by the initial
     * 0001_01_01_000000_create_users_table migration in this project.
     *
     * This timestamped migration is retained for compatibility with existing
     * migration histories, but intentionally does nothing. Creating or
     * dropping the table here would conflict with the initial migration.
     */
    public function up(): void
    {
        // Intentionally left blank.
    }

    public function down(): void
    {
        // Intentionally left blank; the initial migration owns this table.
    }
};
