<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Beasiswa extends Model
{
    protected $table = 'beasiswas';

    protected $fillable = [
        'jenis_beasiswa',
        'user_id',
        'nama_mahasiswa',
        'nim',
        'program_studi',
        'fakultas',
        'semester',
        'ipk',
        'no_hp',
        'tahun',
        'periode',
        'nominal',
        'nomor_sk',
        'file_berkas',
        'link_berkas',
        'status',
        'keterangan',
    ];

    protected $casts = [
        'tahun'   => 'integer',
        'ipk'     => 'decimal:2',
        'nominal' => 'integer',
    ];

    public const JENIS_MAP = [
        'baznas'         => 'Beasiswa BAZNAS',
        'kepri'          => 'Beasiswa Kepri',
        'ukt-kementrian' => 'Beasiswa UKT/SPP Bantuan Kementrian',
    ];

    public const DROPBOX_FOLDER_MAP = [
        'baznas'         => 'Beasiswa_BAZNAS',
        'kepri'          => 'Beasiswa_Kepri',
        'ukt-kementrian' => 'Beasiswa_UKT_SPP_Kementrian',
    ];

    public static function getJenisLabel(string $jenis): string
    {
        return self::JENIS_MAP[$jenis] ?? 'Beasiswa';
    }

    public static function isValidJenis(string $jenis): bool
    {
        return array_key_exists($jenis, self::JENIS_MAP);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
