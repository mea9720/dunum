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
        Schema::table('plot_reservations', function (Blueprint $table) {
            $table->foreignId('plot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active'); // active, cancelled, completed
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plot_reservations', function (Blueprint $table) {
            $table->dropForeign(['plot_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['plot_id', 'user_id', 'status', 'expires_at', 'notes']);
        });
    }
};
