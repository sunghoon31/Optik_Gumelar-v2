<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('product_type'); // 'frame', 'lens', 'accessory'
            $table->unsignedBigInteger('product_id');
            $table->string('product_name');
            $table->enum('type', ['IN', 'OUT', 'ADJUSTMENT']);
            $table->integer('quantity'); // jumlah yang ditambah / dikurang
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'product_type', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_logs');
    }
};
