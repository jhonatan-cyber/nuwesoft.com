<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('testimonials')) {
            Schema::create('testimonials', function (Blueprint $table) {
                $table->id();
                $table->string('author_name');
                $table->string('author_role')->nullable();
                $table->string('author_company')->nullable();
                $table->string('author_avatar')->nullable();
                $table->text('content');
                $table->integer('rating')->default(5);
                $table->boolean('is_active')->default(true);
                $table->integer('order_index')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void {}
};
