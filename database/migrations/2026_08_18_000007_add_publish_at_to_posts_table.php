<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('posts', 'is_featured') && ! Schema::hasColumn('posts', 'publish_at')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->timestamp('publish_at')->nullable()->after('is_featured');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'publish_at')) {
            Schema::table('posts', function (Blueprint $table) {
                $table->dropColumn('publish_at');
            });
        }
    }
};
