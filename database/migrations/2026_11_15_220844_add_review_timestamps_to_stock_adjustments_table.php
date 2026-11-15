<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });

        DB::table('stock_adjustments')
            ->whereNull('submitted_at')
            ->update(['submitted_at' => DB::raw('created_at')]);

        DB::table('stock_adjustments')
            ->where('status', '!=', 'pending')
            ->whereNull('reviewed_at')
            ->update(['reviewed_at' => DB::raw('updated_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'reviewed_at']);
        });
    }
};
