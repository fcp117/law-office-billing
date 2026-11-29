<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matters', function (Blueprint $table) {
            $table->string('case_number')->nullable()->after('name');
            $table->string('ouref')->nullable()->unique()->after('case_number');
            $table->string('yref')->nullable()->after('ouref');
        });
    }

    public function down(): void
    {
        Schema::table('matters', function (Blueprint $table) {
            $table->dropColumn(['case_number', 'ouref', 'yref']);
        });
    }
};