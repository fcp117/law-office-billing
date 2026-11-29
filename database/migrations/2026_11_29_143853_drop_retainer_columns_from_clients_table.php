<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'with_retainer',
                'retainer_date',
                'retainer_amount',
                'retainer_amount_set_date',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->boolean('with_retainer')->default(false)->after('partner_in_charge');
            $table->date('retainer_date')->nullable()->after('with_retainer');
            $table->decimal('retainer_amount', 12, 2)->nullable()->after('retainer_date');
            $table->date('retainer_amount_set_date')->nullable()->after('retainer_amount');
        });
    }
};