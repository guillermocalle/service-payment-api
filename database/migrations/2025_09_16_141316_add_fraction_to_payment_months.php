<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payment_months', function (Blueprint $table) {
            $table->decimal('fraction', 3, 2)->default(1.00)->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_months', function (Blueprint $table) {
            $table->dropColumn('fraction');
        });
    }
};
