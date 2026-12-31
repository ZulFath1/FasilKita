<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('langganan', function (Blueprint $table) {
            $table->string('midtrans_order_id', 60)->nullable()->unique()->after('status');
            $table->string('snap_token', 100)->nullable()->after('midtrans_order_id');
            $table->string('metode_pembayaran', 30)->nullable()->after('snap_token');
            $table->string('status_pembayaran', 30)->nullable()->after('metode_pembayaran');
            $table->dateTime('dibayar_pada')->nullable()->after('status_pembayaran');
        });
    }

    public function down(): void
    {
        Schema::table('langganan', function (Blueprint $table) {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropColumn(['midtrans_order_id', 'snap_token', 'metode_pembayaran', 'status_pembayaran', 'dibayar_pada']);
        });
    }
};
