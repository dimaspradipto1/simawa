<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BeasiswaBaznas extends Model
{
    protected $table = 'beasiswa_baznas';

    protected $fillable = [
        'user_id',
        'nama',
        'npm',
        'jurusan',
        'pekerjaan_orang_tua',
        'tahun',
        'dokumen_pendukung_utama',
        'dokumen_transkrip_foto',
        'dokumen_foto_rumah',
        'video_kondisi_rumah',
        'saran_tanggapan',
        'pernyataan_siap',
        'status',
    ];

    protected $casts = [
        'tahun'                   => 'integer',
        'dokumen_pendukung_utama' => 'array',
        'dokumen_transkrip_foto'  => 'array',
        'dokumen_foto_rumah'      => 'array',
        'video_kondisi_rumah'     => 'array',
    ];

    public const FILE_FIELDS = [
        'dokumen_pendukung_utama' => [
            'label'          => 'Dokumen Pendukung Utama (KTP, KK, Surat Aktif, SKTM, Bukti UKT)',
            'dropbox_folder' => 'Dokumen_Pendukung_Utama',
            'local_subdir'   => 'beasiswa_baznas/dokumen_pendukung_utama',
        ],
        'dokumen_transkrip_foto' => [
            'label'          => 'Dokumen Transkrip Nilai & Pas Foto 4x6',
            'dropbox_folder' => 'Transkrip_dan_Pas_Foto',
            'local_subdir'   => 'beasiswa_baznas/transkrip_foto',
        ],
        'dokumen_foto_rumah' => [
            'label'          => 'Dokumen Foto Rumah (Depan, Ruang Tengah, Tamu, Kamar, Dapur)',
            'dropbox_folder' => 'Foto_Rumah',
            'local_subdir'   => 'beasiswa_baznas/foto_rumah',
        ],
        'video_kondisi_rumah' => [
            'label'          => 'Video Kondisi Rumah (Depan, Ruang Tengah, Tamu, Kamar, Dapur)',
            'dropbox_folder' => 'Video_Kondisi_Rumah',
            'local_subdir'   => 'beasiswa_baznas/video_rumah',
        ],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFileCount(string $field): int
    {
        $items = $this->{$field};
        return is_array($items) ? count($items) : 0;
    }
}
