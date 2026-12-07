<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->string('priority')->nullable()->after('stage');
            $table->date('next_follow_up_date')->nullable()->after('expected_close_date');
            $table->string('fee_mode')->default('manual')->after('catchup_value');
            $table->string('fee_period')->default('annual')->after('fee_mode');
        });
    }

    public function down(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->dropColumn(['priority', 'next_follow_up_date', 'fee_mode', 'fee_period']);
        });
    }
};
