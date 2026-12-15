<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beasiswa_baznas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('nama', 191);
            $table->string('npm', 50)->index();
            $table->string('jurusan', 150);
            $table->string('pekerjaan_orang_tua', 191);
            $table->unsignedSmallInteger('tahun')->default(2025)->index();

            // Multi-file JSON columns (each stores array of ['name', 'path', 'dropbox_path', 'dropbox_url'])
            $table->json('dokumen_pendukung_utama')->nullable();
            $table->json('dokumen_transkrip_foto')->nullable();
            $table->json('dokumen_foto_rumah')->nullable();
            $table->json('video_kondisi_rumah')->nullable();

            $table->text('saran_tanggapan')->nullable();
            $table->string('pernyataan_siap', 50)->default('Ya Siap Mengikuti');
            $table->string('status', 50)->default('Submitted');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beasiswa_baznas');
    }
};
