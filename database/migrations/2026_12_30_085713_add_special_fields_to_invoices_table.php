<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // System-generated coverage period (read-only)
            $table->date('period_start')->nullable()->after('due_date');
            $table->date('period_end')->nullable()->after('period_start');

            // System-generated but editable by hand until Sent
            $table->text('summary_text')->nullable()->after('remarks');
            $table->json('services_list')->nullable()->after('summary_text');
            // e.g. ["Drafting and review of demand letters", "Client conference on case strategy"]

            // Optional: remember last-used print format checkboxes
            $table->json('default_print_options')->nullable()->after('services_list');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'period_start',
                'period_end',
                'summary_text',
                'services_list',
                'default_print_options',
            ]);
        });
    }
};
