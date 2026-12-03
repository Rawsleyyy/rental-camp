<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->string('condition', 30)->default('rusak_ringan')->after('item_id');
            $table->unsignedInteger('damaged_quantity')->default(1)->after('condition');
            $table->boolean('stock_deducted')->default(false)->after('damaged_quantity');
            $table->timestamp('paid_at')->nullable()->after('is_paid');
        });
    }

    public function down(): void
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->dropColumn(['condition', 'damaged_quantity', 'stock_deducted', 'paid_at']);
        });
    }
};
