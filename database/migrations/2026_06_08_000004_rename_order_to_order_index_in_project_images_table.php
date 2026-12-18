<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('project_images', 'order')) {
            Schema::table('project_images', function (Blueprint $table) {
                $table->renameColumn('order', 'order_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('project_images', 'order_index')) {
            Schema::table('project_images', function (Blueprint $table) {
                $table->renameColumn('order_index', 'order');
            });
        }
    }
};
