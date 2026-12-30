<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('write_offs', function (Blueprint $table) {
            $table->id();
            $table->string('reason', 20);
            $table->string('comment')->nullable();
            $table->unsignedBigInteger('total');
            $table->timestamps();
        });

        Schema::create('write_off_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('write_off_id')->constrained();
            $table->foreignId('product_id')->constrained();
            $table->string('product_name');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('total');
            $table->timestamp('removed_at')->nullable();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('write_off_id')->nullable()->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('write_off_id');
        });
        Schema::dropIfExists('write_off_items');
        Schema::dropIfExists('write_offs');
    }
};
