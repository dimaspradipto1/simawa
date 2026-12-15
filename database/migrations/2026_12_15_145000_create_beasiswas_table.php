<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beasiswas', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_beasiswa', 50)->index(); // baznas | kepri | ukt-kementrian
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('nama_mahasiswa', 191);
            $table->string('nim', 50)->index();
            $table->string('program_studi', 150)->nullable();
            $table->string('fakultas', 150)->nullable();
            $table->string('semester', 20)->nullable();
            $table->decimal('ipk', 3, 2)->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('periode', 50)->nullable();
            $table->unsignedBigInteger('nominal')->nullable();
            $table->string('nomor_sk', 150)->nullable();
            $table->string('file_berkas', 255)->nullable();
            $table->string('link_berkas', 255)->nullable();
            $table->string('status', 50)->default('Submitted');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beasiswas');
    }
};
