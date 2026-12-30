<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('sale_id')->nullable()->constrained();
            $table->unsignedBigInteger('amount');
            $table->string('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->unsignedBigInteger('amount');
            $table->string('payment_method', 20);
            $table->timestamps();
        });

        Schema::create('cash_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->nullable()->constrained();
            $table->foreignId('receipt_id')->nullable()->constrained();
            $table->foreignId('debt_payment_id')->nullable()->constrained();
            $table->string('type', 20);
            $table->string('payment_method', 20);
            $table->unsignedBigInteger('amount');
            $table->string('reason');
            $table->dateTime('operated_at')->index();
            $table->timestamps();
        });

        // Номера проведённых операций. Повтор с тем же номером не проводится второй раз.
        Schema::create('processed_operations', function (Blueprint $table) {
            $table->uuid('key')->primary();
            $table->string('request_hash', 64);
            $table->unsignedBigInteger('result_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_operations');
        Schema::dropIfExists('cash_operations');
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debts');
    }
};
