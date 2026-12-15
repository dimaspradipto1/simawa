<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BeasiswaBaznasRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        return !in_array($user->role, ['kabid', 'pimpinan', 'wadek1']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isCreate = $this->isMethod('post');
        $reqFile = $isCreate ? 'required' : 'nullable';

        return [
            'nama'                => ['required', 'string', 'max:191'],
            'npm'                 => ['required', 'string', 'max:50'],
            'jurusan'             => ['required', 'string', 'max:150'],
            'pekerjaan_orang_tua' => ['required', 'string', 'max:191'],
            'tahun'               => ['required', 'integer', 'min:2020', 'max:2050'],

            // Multi-file uploads (maks 10 MB per file)
            'dokumen_pendukung_utama'   => [$reqFile, 'array', 'min:1'],
            'dokumen_pendukung_utama.*' => ['file', 'mimes:pdf', 'max:10240'],

            'dokumen_transkrip_foto'   => ['nullable', 'array'],
            'dokumen_transkrip_foto.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],

            'dokumen_foto_rumah'   => [$reqFile, 'array', 'min:1'],
            'dokumen_foto_rumah.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],

            'video_kondisi_rumah'   => [$reqFile, 'array', 'min:1'],
            'video_kondisi_rumah.*' => ['file', 'mimes:mp4,mov,avi,mkv,webm,3gp', 'max:10240'],

            'saran_tanggapan' => ['nullable', 'string', 'max:2000'],
            'pernyataan_siap' => ['required', 'in:Ya Siap Mengikuti,Tidak Siap Mengikuti'],
            'status'          => ['nullable', 'in:Submitted,Terverifikasi,Ditolak,Penerima Aktif'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required'                      => 'Nama wajib diisi.',
            'npm.required'                       => 'NPM wajib diisi.',
            'jurusan.required'                   => 'Jurusan / Program Studi wajib diisi.',
            'pekerjaan_orang_tua.required'       => 'Pekerjaan Orang Tua wajib diisi.',
            'tahun.required'                     => 'Tahun pendaftaran wajib diisi.',
            'dokumen_pendukung_utama.required'   => 'Dokumen Pendukung Utama (KTP, KK, Surat Aktif, SKTM, Bukti UKT) wajib diunggah.',
            'dokumen_pendukung_utama.*.mimes'    => 'Dokumen Pendukung Utama harus berformat PDF.',
            'dokumen_pendukung_utama.*.max'      => 'Ukuran setiap file Dokumen Pendukung Utama maksimal 10 MB.',
            'dokumen_transkrip_foto.*.mimes'     => 'Dokumen Transkrip & Pas Foto harus berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen_transkrip_foto.*.max'       => 'Ukuran setiap file Transkrip & Pas Foto maksimal 10 MB.',
            'dokumen_foto_rumah.required'        => 'Dokumen Foto Rumah wajib diunggah.',
            'dokumen_foto_rumah.*.mimes'         => 'Dokumen Foto Rumah harus berformat PDF, JPG, JPEG, atau PNG.',
            'dokumen_foto_rumah.*.max'           => 'Ukuran setiap file Foto Rumah maksimal 10 MB.',
            'video_kondisi_rumah.required'       => 'Video Kondisi Rumah wajib diunggah.',
            'video_kondisi_rumah.*.mimes'        => 'Video Kondisi Rumah harus berformat MP4, MOV, AVI, MKV, atau WEBM.',
            'video_kondisi_rumah.*.max'          => 'Ukuran setiap file Video Kondisi Rumah maksimal 10 MB.',
            'pernyataan_siap.required'           => 'Pernyataan kesiapan mengikuti kegiatan Baznas & UIS wajib dipilih.',
            'pernyataan_siap.in'                 => 'Pilihan pernyataan kesiapan tidak valid.',
        ];
    }
}
