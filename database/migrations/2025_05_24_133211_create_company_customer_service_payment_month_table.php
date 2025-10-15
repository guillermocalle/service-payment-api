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
        Schema::create('company_customer_service_payment_month', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_customer_service_id')->constrained('company_customer_service')->onUpdate('cascade')->onDelete('cascade');
            $table->foreignId('payment_month_id')->constrained('payment_months')->onUpdate('cascade')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_customer_service_payment_month');
    }
};
