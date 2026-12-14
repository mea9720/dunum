<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');

        Schema::create('plots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('block_id')->nullable()->constrained()->nullOnDelete();
            
            $table->enum('status', ['draft', 'available', 'pending', 'reserved', 'sold', 'archived', 'cancelled'])->default('draft');
            
            // PostGIS specific: geometry(Polygon, 4326)
            $table->geometry('geometry', subtype: 'polygon', srid: 4326);
            
            $table->string('plot_number');
            $table->string('usage_type')->nullable(); // Residential, Commercial, etc.
            $table->string('direction')->nullable();
            
            $table->decimal('declared_area', 10, 2)->nullable();
            $table->decimal('calculated_area', 10, 2)->nullable();
            $table->decimal('price', 15, 2)->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // Add spatial index
        DB::statement('CREATE INDEX plots_geometry_gix ON plots USING GIST (geometry)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plots');
    }
};
