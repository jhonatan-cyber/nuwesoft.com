<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Añade `public_id` (identificador del asset en Cloudinary) para poder
     * borrar el logo del CDN al eliminar o reemplazar una tecnología, en vez
     * de dejar assets huérfanos. Nullable: los logos externos (seeder) y las
     * tecnologías sin logo no tienen public_id.
     */
    public function up(): void
    {
        Schema::table('technologies', function (Blueprint $table) {
            $table->string('public_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('technologies', function (Blueprint $table) {
            $table->dropColumn('public_id');
        });
    }
};
