<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('default_invoice_format', 32)->default('period_summary');
        });

        Schema::table('matters', function (Blueprint $table) {
            $table->decimal('fee_cap_amount', 15, 2)->nullable();
            $table->string('invoice_format', 32)->nullable();
        });

        Schema::table('time_entries', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->after('matter_id')->constrained()->nullOnDelete();
            $table->string('service_category', 40)->default('matter_work');
            $table->string('billing_treatment', 32)->default('separately_billable');
            $table->index(['client_id', 'service_category', 'billing_treatment'], 'time_entries_service_reporting_index');
            $table->foreignId('matter_id')->nullable()->change();
        });

        Schema::table('lawyer_rates', function (Blueprint $table) {
            // Remove the old firm-wide unique constraint.
            $table->dropUnique('lawyer_rates_user_currency_date_unique');

            // Add matter-specific scope.
            $table->foreignId('matter_id')
                ->nullable()
                ->after('user_id')
                ->constrained()
                ->cascadeOnDelete();
        });

        Schema::table('lawyer_rates', function (Blueprint $table) {
            // NULL matter_id becomes 0 for firm-wide rates.
            $table->unsignedBigInteger('matter_scope_id')
                ->storedAs('COALESCE(matter_id, 0)');

            // Index for rate lookups.
            $table->index(
                ['user_id', 'matter_id', 'currency', 'effective_from'],
                'lawyer_rates_scope_date_index'
            );

            // Enforce uniqueness within each scope.
            $table->unique(
                ['user_id', 'currency', 'effective_from', 'matter_scope_id'],
                'lawyer_rates_scope_date_unique'
            );
        });

        Schema::create('matter_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matter_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sequence')->default(1);
            $table->decimal('fee_amount', 15, 2);
            $table->string('status', 24)->default('pending'); // pending, in_progress, completed, cancelled
            $table->date('target_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['matter_id', 'status', 'sequence'], 'matter_milestones_order_index');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('invoice_format', 32)->nullable();
            $table->date('billing_period_start')->nullable();
            $table->date('billing_period_end')->nullable();
            $table->text('summary_description')->nullable();
            $table->decimal('fee_cap_amount', 15, 2)->nullable();
            $table->decimal('fee_cap_consumed_before', 15, 2)->nullable();
            $table->decimal('fee_cap_consumed_this_invoice', 15, 2)->nullable();
            $table->foreignId('milestone_id')->nullable()->constrained('matter_milestones')->nullOnDelete();
            $table->timestamp('submitted_for_sending_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('delivery_method', 40)->nullable();
            $table->string('sent_to')->nullable();

        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('line_type', 32)->default('professional_fees');
            $table->text('description');
            $table->decimal('hours', 10, 2)->nullable();
            $table->decimal('hourly_rate', 12, 2)->nullable();
            $table->decimal('gross_amount', 15, 2)->default(0);
            $table->decimal('tier_adjusted_amount', 15, 2)->default(0);
            $table->decimal('amount', 15, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['invoice_id', 'sort_order'], 'invoice_lines_order_index');
        });

        Schema::create('invoice_line_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_entry_id')->constrained()->restrictOnDelete();
            $table->decimal('allocated_hours', 10, 2);
            $table->decimal('gross_amount', 15, 2);
            $table->decimal('tier_adjusted_amount', 15, 2);
            $table->decimal('billed_amount', 15, 2);
            $table->timestamps();

            $table->unique(['invoice_line_id', 'time_entry_id'], 'invoice_line_time_entry_unique');
            $table->index('time_entry_id', 'invoice_line_time_entry_source_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_line_time_entries');
        Schema::dropIfExists('invoice_lines');

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('milestone_id');
            $table->dropConstrainedForeignId('sent_by');
            $table->dropColumn([
                'invoice_format', 'billing_period_start', 'billing_period_end', 'summary_description',
                'fee_cap_amount', 'fee_cap_consumed_before', 'fee_cap_consumed_this_invoice',
                'submitted_for_sending_at', 'sent_at', 'delivery_method', 'sent_to',
            ]);
        });

        Schema::dropIfExists('matter_milestones');

        Schema::table('lawyer_rates', function (Blueprint $table) {
            $table->dropUnique('lawyer_rates_scope_date_unique');
            $table->dropColumn('matter_scope_id');
            $table->dropIndex('lawyer_rates_scope_date_index');
            $table->dropConstrainedForeignId('matter_id');

            $table->unique(
                ['user_id', 'currency', 'effective_from'],
                'lawyer_rates_user_currency_date_unique'
            );
        });

        Schema::table('time_entries', function (Blueprint $table) {
            $table->dropIndex('time_entries_service_reporting_index');
            $table->dropConstrainedForeignId('client_id');
            $table->dropColumn(['service_category', 'billing_treatment']);
        });

        Schema::table('matters', function (Blueprint $table) {
            $table->dropColumn(['fee_cap_amount', 'invoice_format']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('default_invoice_format');
        });
    }
};
