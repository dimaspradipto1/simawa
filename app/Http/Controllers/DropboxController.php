<?php

namespace App\Http\Controllers;

use App\Models\PrestasiMandiri;
use App\Models\SkpKegiatan;
use App\Services\DropboxService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use RealRashid\SweetAlert\Facades\Alert;
use Throwable;

class DropboxController extends Controller
{
    public function __construct(
        protected DropboxService $dropboxService
    ) {}

    /**
     * Redirect administrator to Dropbox OAuth 2.0 authorization page.
     */
    public function connect(Request $request)
    {
        if (auth()->check() && !in_array(auth()->user()->role, ['superadmin', 'adminbkak'])) {
            abort(403, 'Akses khusus administrator.');
        }

        if (!$this->dropboxService->isConfigured()) {
            Alert::error(
                'Konfigurasi Dropbox Belum Lengkap',
                'DROPBOX_CLIENT_ID dan DROPBOX_CLIENT_SECRET belum diatur di file .env.'
            );
            return redirect()->back();
        }

        $state = Str::random(40);
        $request->session()->put('dropbox_oauth_state', $state);

        if ($request->filled('redirect_back')) {
            $request->session()->put('dropbox_redirect_back', $request->input('redirect_back'));
        }

        return redirect()->away($this->dropboxService->getAuthUrl($state));
    }

    /**
     * Handle OAuth 2.0 callback from Dropbox.
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            $errorDesc = $request->query('error_description', $request->query('error'));
            Alert::error('Gagal Terhubung ke Dropbox', 'Akses Dropbox ditolak: ' . $errorDesc);
            return redirect()->route('dashboard.index');
        }

        $expectedState = $request->session()->pull('dropbox_oauth_state');
        $returnedState = $request->query('state');
        if (!empty($expectedState) && $expectedState !== $returnedState) {
            Alert::error('Sesi Otorisasi Tidak Valid', 'Parameter state OAuth Dropbox tidak cocok. Silakan coba hubungkan kembali.');
            return redirect()->route('dashboard.index');
        }

        $code = $request->query('code');
        if (empty($code)) {
            Alert::error('Kode Otorisasi Tidak Ditemukan', 'Tidak ada authorization code yang diterima dari Dropbox.');
            return redirect()->route('dashboard.index');
        }

        try {
            $this->dropboxService->exchangeCodeForToken($code);
            $account = $this->dropboxService->getAccountInfo();
            $accountLabel = !empty($account['email']) ? " ({$account['email']})" : '';

            Alert::success(
                'Dropbox Terhubung!',
                "Dropbox{$accountLabel} berhasil dihubungkan ke SIMAWA. Seluruh berkas yang diunggah kini akan otomatis disinkronkan ke Dropbox."
            );

            $redirectBack = $request->session()->pull('dropbox_redirect_back');
            if (!empty($redirectBack) && str_starts_with($redirectBack, url('/'))) {
                return redirect()->to($redirectBack);
            }

            return redirect()->route('database-backup.index');
        } catch (Throwable $e) {
            Alert::error('Terjadi Kesalahan', 'Gagal menghubungkan Dropbox: ' . $e->getMessage());
            return redirect()->route('dashboard.index');
        }
    }

    /**
     * Return JSON status of Dropbox integration.
     */
    public function status()
    {
        $isConfigured = $this->dropboxService->isConfigured();
        $isConnected = $this->dropboxService->isConnected();
        $isTokenValid = $isConnected ? $this->dropboxService->isTokenValid() : false;
        $account = $isTokenValid ? $this->dropboxService->getAccountInfo() : null;

        return response()->json([
            'is_configured'     => $isConfigured,
            'is_connected'      => $isConnected,
            'is_token_valid'    => $isTokenValid,
            'client_id_set'     => !empty($this->dropboxService->getClientId()),
            'client_secret_set' => !empty($this->dropboxService->getClientSecret()),
            'redirect_uri'      => $this->dropboxService->getRedirectUri(),
            'base_folder'       => $this->dropboxService->getBaseFolder(),
            'account'           => $account,
            'last_error'        => $this->dropboxService->getLastError(),
        ]);
    }

    /**
     * Synchronize existing local Prestasi Mandiri & SKP files to Dropbox.
     */
    public function syncLocal(Request $request)
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['superadmin', 'adminbkak'])) {
            abort(403, 'Akses khusus administrator.');
        }

        if (!$this->dropboxService->isConnected()) {
            Alert::error('Dropbox Belum Terhubung', 'Silakan hubungkan akun Dropbox terlebih dahulu sebelum melakukan sinkronisasi.');
            return redirect()->back();
        }

        $syncedFilesCount = 0;
        $updatedRecordsCount = 0;

        $fileMap = [
            'file_dokumen_sertifikat' => ['subdir' => 'sertifikat', 'link' => 'link_dokumen_sertifikat'],
            'file_dokumen_lpj'        => ['subdir' => 'dokumen_lpj', 'link' => 'link_dokumen_lpj'],
            'file_ktm'                => ['subdir' => 'ktm', 'link' => 'link_ktm'],
            'file_pengajuan_reward'   => ['subdir' => 'surat_reward', 'link' => 'link_pengajuan_reward'],
            'file_surat_tugas'        => ['subdir' => 'surat_tugas', 'link' => 'link_surat_tugas'],
            'file_foto_upp'           => ['subdir' => 'foto_upp', 'link' => 'link_foto_upp'],
        ];

        // 1. Sync Prestasi Mandiri local files
        foreach (PrestasiMandiri::all() as $record) {
            $updated = false;
            $ownerName = !empty($record->data_mahasiswa[0]['nama']) ? $record->data_mahasiswa[0]['nama'] : 'admin';
            $recordYear = $record->tahun ?: ($record->created_at ? $record->created_at->format('Y') : date('Y'));

            foreach ($fileMap as $field => $cfg) {
                $val = $record->{$field};
                if (!empty($val) && !str_starts_with($val, 'http://') && !str_starts_with($val, 'https://')) {
                    $cleanPath = str_contains($val, '/storage/') ? (explode('/storage/', $val)[1] ?? $val) : $val;
                    $res = $this->dropboxService->upload($cleanPath, $cfg['subdir'], $ownerName, null, $recordYear);

                    if ($res['dropbox']) {
                        $syncedFilesCount++;
                        if (!empty($res['url']) && !empty($cfg['link']) && empty($record->{$cfg['link']})) {
                            $record->{$cfg['link']} = $res['url'];
                            $updated = true;
                        }
                    }
                }
            }

            if ($updated) {
                $record->save();
                $updatedRecordsCount++;
            }
        }

        // 2. Sync SKP Mahasiswa local files
        foreach (SkpKegiatan::whereNotNull('file_bukti')->get() as $skp) {
            $val = $skp->file_bukti;
            if (!empty($val) && !str_starts_with($val, 'http://') && !str_starts_with($val, 'https://')) {
                $cleanPath = str_contains($val, '/storage/') ? (explode('/storage/', $val)[1] ?? $val) : $val;
                $skpYear = $skp->tanggal_kegiatan ? $skp->tanggal_kegiatan->format('Y') : ($skp->created_at ? $skp->created_at->format('Y') : date('Y'));
                $res = $this->dropboxService->upload($cleanPath, 'skp_bukti', $skp->nama_mahasiswa ?: 'mahasiswa', null, $skpYear);

                if ($res['dropbox']) {
                    $syncedFilesCount++;
                    if (!empty($res['url']) && empty($skp->link_bukti)) {
                        $skp->link_bukti = $res['url'];
                        $skp->save();
                        $updatedRecordsCount++;
                    }
                }
            }
        }

        // 3. Sync Template LPJ local files
        foreach (\App\Models\TemplateLpj::whereNotNull('file_path')->get() as $tpl) {
            $val = $tpl->file_path;
            if (!empty($val) && !str_starts_with($val, 'http://') && !str_starts_with($val, 'https://')) {
                $res = $this->dropboxService->upload($val, 'template_lpj', 'admin');
                if ($res['dropbox']) {
                    $syncedFilesCount++;
                }
            }
        }

        // 4. Sync Logo Ormawa local files
        foreach (\App\Models\LogoProdi::whereNotNull('logo')->get() as $logo) {
            $val = $logo->logo;
            if (!empty($val) && !str_starts_with($val, 'http://') && !str_starts_with($val, 'https://')) {
                $res = $this->dropboxService->upload($val, 'logo_ormawa', 'admin');
                if ($res['dropbox']) {
                    $syncedFilesCount++;
                }
            }
        }

        // 5. Sync Beasiswa local files
        foreach (\App\Models\Beasiswa::whereNotNull('file_berkas')->get() as $beasiswa) {
            $val = $beasiswa->file_berkas;
            if (!empty($val) && !str_starts_with($val, 'http://') && !str_starts_with($val, 'https://')) {
                $cleanPath = str_contains($val, '/storage/') ? (explode('/storage/', $val)[1] ?? $val) : $val;
                $beasiswaYear = $beasiswa->tahun ?: date('Y');
                $subdir = 'Beasiswa/' . (\App\Models\Beasiswa::DROPBOX_FOLDER_MAP[$beasiswa->jenis_beasiswa] ?? 'Umum') . '/' . $beasiswaYear;
                $res = $this->dropboxService->upload($cleanPath, $subdir, $beasiswa->nama_mahasiswa ?: 'mahasiswa', null, $beasiswaYear);
                if ($res['dropbox']) {
                    $syncedFilesCount++;
                }
            }
        }

        // 6. Sync Beasiswa BAZNAS multi-file local records
        foreach (\App\Models\BeasiswaBaznas::all() as $baznas) {
            $updated = false;
            $tahun = $baznas->tahun ?: date('Y');
            foreach (\App\Models\BeasiswaBaznas::FILE_FIELDS as $field => $meta) {
                $items = is_array($baznas->{$field}) ? $baznas->{$field} : [];
                $changed = false;
                foreach ($items as $idx => $f) {
                    if (!empty($f['path']) && empty($f['dropbox_path'])) {
                        $subdir = "Beasiswa_BAZNAS/{$tahun}/{$meta['dropbox_folder']}";
                        $res = $this->dropboxService->upload($f['path'], $subdir, $baznas->nama ?: 'mahasiswa', $f['name'] ?? null, $tahun);
                        if ($res['dropbox']) {
                            $items[$idx]['dropbox_path'] = $res['path'];
                            $items[$idx]['dropbox_url'] = $res['url'];
                            $changed = true;
                            $syncedFilesCount++;
                        }
                    }
                }
                if ($changed) {
                    $baznas->{$field} = $items;
                    $updated = true;
                }
            }
            if ($updated) {
                $baznas->save();
                $updatedRecordsCount++;
            }
        }

        if ($syncedFilesCount > 0) {
            Alert::success(
                'Sinkronisasi Dropbox Berhasil',
                "Sebanyak {$syncedFilesCount} berkas berhasil disinkronkan ke folder {$this->dropboxService->getBaseFolder()} di Dropbox!"
            );
        } else {
            Alert::info('Tidak Ada Berkas Lokal Baru', 'Tidak ditemukan berkas lokal baru yang perlu disinkronkan ke Dropbox.');
        }

        return redirect()->back();
    }

    /**
     * Test uploading a small verification file directly to Dropbox.
     */
    public function testUpload(Request $request)
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['superadmin', 'adminbkak'])) {
            abort(403, 'Akses khusus administrator.');
        }

        if (!$this->dropboxService->isConnected()) {
            Alert::error('Dropbox Belum Terhubung', 'Silakan klik "Hubungkan Dropbox" terlebih dahulu.');
            return redirect()->back();
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'simawa_dropbox_test_');
        file_put_contents($tmpFile, 'Test koneksi upload SIMAWA UIS ke Dropbox pada ' . now()->toDateTimeString());

        try {
            $result = $this->dropboxService->upload($tmpFile, 'test', 'admin', 'test_koneksi_simawa.txt');
        } finally {
            @unlink($tmpFile);
        }

        if ($result['dropbox']) {
            Alert::success(
                'Test Upload Dropbox Berhasil!',
                "Berkas uji berhasil masuk ke Dropbox pada path: {$result['path']}"
            );
        } else {
            $errorDetail = $result['error'] ?? $this->dropboxService->getLastError() ?? 'Tidak diketahui. Periksa permission files.content.write di Dropbox App Console lalu Otorisasi Ulang.';
            Alert::error('Test Upload Dropbox Gagal', $errorDetail);
        }

        return redirect()->back();
    }

    /**
     * Disconnect Dropbox integration and remove stored tokens.
     */
    public function disconnect(Request $request)
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['superadmin', 'adminbkak'])) {
            abort(403, 'Akses khusus administrator.');
        }

        $this->dropboxService->disconnect();

        Alert::success('Dropbox Diputuskan', 'Koneksi Dropbox berhasil diputuskan dari SIMAWA.');
        return redirect()->back();
    }
}
