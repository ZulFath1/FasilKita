<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->timestamp('dilaporkan_kembali_pada')->nullable()->after('diverifikasi_pada');
            $table->string('catatan_peminjam_kembali', 300)->nullable()->after('dilaporkan_kembali_pada');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropColumn(['dilaporkan_kembali_pada', 'catatan_peminjam_kembali']);
        });
    }
};
