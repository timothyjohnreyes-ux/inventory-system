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
        $foreignKeys = collect();

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $foreignKeys = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', 'stock_adjustments')
                ->whereIn('CONSTRAINT_NAME', [
                    'stock_adjustments_created_by_foreign',
                    'stock_adjustments_reviewed_by_foreign',
                ])
                ->pluck('CONSTRAINT_NAME');
        }

        Schema::table('stock_adjustments', function (Blueprint $table) use ($foreignKeys) {
            if ($foreignKeys->contains('stock_adjustments_created_by_foreign')) {
                $table->dropForeign('stock_adjustments_created_by_foreign');
            }

            if ($foreignKeys->contains('stock_adjustments_reviewed_by_foreign')) {
                $table->dropForeign('stock_adjustments_reviewed_by_foreign');
            }

            if (Schema::hasColumn('stock_adjustments', 'status')) {
                $table->index('product_id', 'stock_adjustments_product_id_index');
                $table->dropIndex('stock_adjustments_product_id_status_index');
            }

            $columns = [
                'status',
                'held_quantity',
                'created_by',
                'submitted_at',
                'reviewed_by',
                'reviewed_at',
                'review_notes',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('stock_adjustments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->string('status')->default('approved');
            $table->unsignedBigInteger('held_quantity')->default(0);
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->index(['product_id', 'status']);
        });
    }
};
