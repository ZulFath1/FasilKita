<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
            $table->unsignedInteger('harga_bulanan')->default(0);
            $table->unsignedInteger('maks_ruangan')->nullable();
            $table->unsignedInteger('maks_alat')->nullable();
            $table->unsignedInteger('maks_pengguna')->nullable();
            $table->json('fitur')->nullable();
            $table->timestamps();
        });

        Schema::create('organisasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('slug', 80)->unique();
            $table->string('jenis', 60);
            $table->string('logo', 255)->nullable();
            $table->string('kode_gabung', 20)->unique();
            $table->string('label_identitas', 50)->default('Nomor Identitas');
            $table->boolean('wajib_dokumen')->default(false);
            $table->enum('mode_persetujuan', ['manual', 'otomatis'])->default('manual');
            $table->enum('status', ['aktif', 'ditangguhkan'])->default('aktif');
            $table->timestamps();
        });

        Schema::create('langganan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisasi_id')->constrained('organisasi')->cascadeOnDelete();
            $table->foreignId('paket_id')->constrained('paket')->restrictOnDelete();
            $table->string('nomor_tagihan', 30)->unique();
            $table->unsignedInteger('jumlah_tagihan')->default(0);
            $table->dateTime('mulai_pada')->nullable();
            $table->dateTime('berakhir_pada')->nullable();
            $table->enum('status', ['menunggu', 'aktif', 'berakhir', 'dibatalkan'])->default('menunggu');
            $table->timestamps();

            $table->index(['organisasi_id', 'status', 'berakhir_pada'], 'idx_langganan_aktif');
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisasi_id')->nullable()->constrained('organisasi')->cascadeOnDelete();
            $table->string('nama', 120);
            $table->string('nomor_identitas', 50)->nullable();
            $table->string('email', 150);
            $table->string('password');
            $table->string('no_hp', 25)->nullable();
            $table->enum('role', ['super_admin', 'admin', 'petugas', 'peminjam'])->default('peminjam');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();

            $table->unique(['organisasi_id', 'email'], 'uq_users_org_email');
            $table->unique(['organisasi_id', 'nomor_identitas'], 'uq_users_org_identitas');
            $table->index(['organisasi_id', 'role', 'is_active'], 'idx_users_org_role');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('langganan');
        Schema::dropIfExists('organisasi');
        Schema::dropIfExists('paket');
    }
};
