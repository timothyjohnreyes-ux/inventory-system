
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->string('status')->default('approved');

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('review_notes')->nullable();

            $table->index(
                ['product_id', 'status'],
                'stock_adjustments_product_id_status_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->dropIndex('stock_adjustments_product_id_status_index');

            $table->dropForeign(['created_by']);
            $table->dropForeign(['reviewed_by']);

            $table->dropColumn([
                'status',
                'created_by',
                'reviewed_by',
                'review_notes',
            ]);
        });
    }
};
