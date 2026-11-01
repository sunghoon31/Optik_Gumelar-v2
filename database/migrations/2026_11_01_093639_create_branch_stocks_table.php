<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('product_type'); // 'frame', 'lens', 'accessory'
            $table->unsignedBigInteger('product_id');
            $table->integer('stock')->default(0);
            $table->timestamps();

            $table->unique(['branch_id', 'product_type', 'product_id'], 'branch_product_stock_unique');
            $table->index(['product_type', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_stocks');
    }
};
