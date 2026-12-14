<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plots', function (Blueprint $table) {
            $table->string('category')->default('land')->after('block_id'); // 'land' or 'building'
            $table->string('building_type')->nullable()->after('category'); // 'بيت', 'معمل', 'محل', etc.
            $table->jsonb('images')->nullable()->after('price'); // Array of image URLs
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plots', function (Blueprint $table) {
            $table->dropColumn(['category', 'building_type', 'images']);
        });
    }
};
