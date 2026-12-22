<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisasi_id')->constrained('organisasi')->cascadeOnDelete();
            $table->string('kode_ruangan', 30);
            $table->string('nama_ruangan', 120);
            $table->string('lokasi', 120);
            $table->unsignedInteger('kapasitas');
            $table->text('fasilitas')->nullable();
            $table->enum('status', ['tersedia', 'perbaikan'])->default('tersedia');
            $table->string('foto', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organisasi_id', 'kode_ruangan'], 'uq_ruangan_org_kode');
            $table->index(['organisasi_id', 'status'], 'idx_ruangan_org_status');
        });

        Schema::create('alat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisasi_id')->constrained('organisasi')->cascadeOnDelete();
            $table->string('kode_alat', 30);
            $table->string('nama_alat', 120);
            $table->string('kategori', 80);
            $table->unsignedInteger('jumlah_total')->default(0);
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->string('lokasi_simpan', 120);
            $table->string('foto', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organisasi_id', 'kode_alat'], 'uq_alat_org_kode');
            $table->index(['organisasi_id', 'kategori'], 'idx_alat_org_kategori');
        });

        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisasi_id')->constrained('organisasi')->cascadeOnDelete();
            $table->string('kode_peminjaman', 20)->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangan')->restrictOnDelete();
            $table->dateTime('waktu_mulai');
            $table->dateTime('waktu_selesai');
            $table->text('keperluan');
            $table->string('dokumen', 255)->nullable();
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dibatalkan', 'selesai'])->default('menunggu');
            $table->text('catatan_petugas')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diverifikasi_pada')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organisasi_id', 'kode_peminjaman'], 'uq_peminjaman_org_kode');
            $table->index(['organisasi_id', 'ruangan_id', 'waktu_mulai'], 'idx_peminjaman_bentrok');
            $table->index(['organisasi_id', 'status', 'waktu_mulai', 'waktu_selesai'], 'idx_peminjaman_status_waktu');
        });

        Schema::create('detail_peminjaman_alat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->constrained('peminjaman')->cascadeOnDelete();
            $table->foreignId('alat_id')->constrained('alat')->restrictOnDelete();
            $table->unsignedInteger('jumlah');

            $table->unique(['peminjaman_id', 'alat_id'], 'uq_detail_peminjaman_alat');
        });

        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')->unique()->constrained('peminjaman')->cascadeOnDelete();
            $table->dateTime('waktu_kembali');
            $table->enum('kondisi_kembali', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('pengembalian');
        Schema::dropIfExists('detail_peminjaman_alat');
        Schema::dropIfExists('peminjaman');
        Schema::dropIfExists('alat');
        Schema::dropIfExists('ruangan');
    }
};
