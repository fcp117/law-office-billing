<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matters', function (Blueprint $table) {
            $table->string('billing_contact_person')->nullable()->after('client_id');
            $table->text('billing_address')->nullable()->after('billing_contact_person');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('billing_contact_person')->nullable()->after('client_id');
            $table->text('billing_address')->nullable()->after('billing_contact_person');
        });
    }

    public function down(): void
    {
        Schema::table('matters', function (Blueprint $table) {
            $table->dropColumn(['billing_contact_person', 'billing_address']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['billing_contact_person', 'billing_address']);
        });
    }
};