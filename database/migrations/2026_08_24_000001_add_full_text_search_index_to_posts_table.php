<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return; // GIN index is PostgreSQL-only
        }

        // GIN index for PostgreSQL full-text search on posts
        DB::statement("
            CREATE INDEX posts_full_text_search_idx ON posts
            USING GIN (
                to_tsvector('spanish',
                    coalesce(title, '') || ' ' ||
                    coalesce(content, '') || ' ' ||
                    coalesce(excerpt, '')
                )
            )
        ");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS posts_full_text_search_idx');
    }
};
