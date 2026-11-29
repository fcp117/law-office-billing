<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('gross_fees', 12, 2)->default(0)->after('billing_percentage');
            $table->decimal('tier_discount_amount', 12, 2)->default(0)->after('gross_fees');
            $table->decimal('discretionary_adjustment', 12, 2)->default(0)->after('tier_discount_amount');
            $table->decimal('subtotal_fees', 12, 2)->default(0)->after('discretionary_adjustment');
            $table->decimal('vat_amount', 12, 2)->default(0)->after('subtotal_fees');
            $table->string('adjustment_remarks')->nullable()->after('remarks');

            // Revision & Dispute tracking
            $table->foreignId('parent_invoice_id')->nullable()->after('matter_id')->constrained('invoices')->nullOnDelete();
            $table->text('dispute_reason')->nullable()->after('adjustment_remarks');
            $table->text('revision_reason')->nullable()->after('dispute_reason');
        });

        Schema::table('time_entries', function (Blueprint $table) {
            $table->boolean('is_written_off')->default(false)->after('invoice_id');
        });
    }

    public function down(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropColumn('is_written_off');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_invoice_id');
            $table->dropColumn([
                'gross_fees',
                'tier_discount_amount',
                'discretionary_adjustment',
                'subtotal_fees',
                'vat_amount',
                'adjustment_remarks',
                'dispute_reason',
                'revision_reason',
            ]);
        });
    }
};