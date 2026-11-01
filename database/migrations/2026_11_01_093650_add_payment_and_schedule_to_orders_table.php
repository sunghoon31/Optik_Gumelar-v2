<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 50)->default('bayar_di_toko')->after('status'); // 'bayar_di_toko', 'qris'
            $table->string('payment_receipt')->nullable()->after('payment_method');
            $table->string('planned_visit_day', 20)->nullable()->after('planned_visit_date'); // 'Senin', 'Selasa', dst
            $table->time('planned_visit_time')->nullable()->after('planned_visit_day');
            $table->boolean('stock_deducted')->default(false)->after('total_price');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_receipt',
                'planned_visit_day',
                'planned_visit_time',
                'stock_deducted',
            ]);
        });
    }
};
