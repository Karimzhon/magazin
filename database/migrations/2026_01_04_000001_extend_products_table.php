<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')->nullable()->constrained();
            $table->string('memory', 50)->nullable();
            $table->string('condition', 20)->default('new');
            $table->string('photo')->nullable();
        });

        // Связь хранится в обе стороны: чехол виден у телефона, а телефон — у чехла.
        Schema::create('related_products', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained();
            $table->foreignId('related_id')->constrained('products');
            $table->primary(['product_id', 'related_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('related_products');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['brand_id', 'memory', 'condition', 'photo']);
        });

        Schema::dropIfExists('brands');
    }
};
