<?php

namespace App\Http\Controllers;

use App\DataTables\PrestasiMandiriDataTable;
use App\Http\Requests\PrestasiMandiriRequest;
use App\Models\PrestasiMandiri;
use App\Models\TemplateLpj;
use App\Services\DropboxService;
use App\Services\GoogleDriveService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PrestasiMandiriController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}
    /**
     * Helper to get dropdown options matching SIMKATMAWA specs
     */
    private function getFormOptions(): array
    {
        return [
            'levels' => [
                'Kabupaten/Kota' => 'Kabupaten/Kota',
                'Provinsi'       => 'Provinsi',
                'Nasional'       => 'Nasional',
                'Internasional'  => 'Internasional',
            ],
            'kategoris' => [
                'Seni dan Budaya'                      => 'Seni dan Budaya',
                'Olahraga'                             => 'Olahraga',
                'Sains, Teknologi dan Inovasi / SSI'   => 'Sains, Teknologi dan Inovasi / SSI',
                'Keagamaan'                            => 'Keagamaan',
                'Wirausaha'                            => 'Wirausaha',
                'Lainnya'                              => 'Lainnya',
            ],
            'peringkats' => [
                'Juara Umum'                                     => 'Juara Umum',
                'Juara I'                                        => 'Juara I',
                'Juara II'                                       => 'Juara II',
                'Juara III'                                      => 'Juara III',
                'Harapan I'                                      => 'Harapan I',
                'Harapan II'                                     => 'Harapan II',
                'Harapan III'                                    => 'Harapan III',
                'Apresiasi Kejuaraan'                            => 'Apresiasi Kejuaraan',
                'Penghargaan'                                    => 'Penghargaan',
                'Apresiasi Kejuaraan / Penghargaan / Juara Umum' => 'Apresiasi Kejuaraan / Penghargaan / Juara Umum',
                'Peserta / Finalis'                              => 'Peserta / Finalis',
            ],
            'kepesertaans' => [
                'Individu' => 'Individu',
                'Kelompok' => 'Kelompok',
            ],
            'bentuks' => [
                'Luring' => 'Luring',
                'Daring' => 'Daring',
                'Hybrid' => 'Hybrid',
            ],
        ];
    }

    /**
     * Download Template Dokumen LPJ (.docx / custom link) Prestasi Mandiri
     */
    public function downloadTemplateLpj()
    {
        $activeTemplate = TemplateLpj::getActiveTemplate('Prestasi Mandiri');

        if ($activeTemplate) {
            if ($activeTemplate->tipe === 'link' && !empty($activeTemplate->url_link)) {
                return redirect()->away($activeTemplate->url_link);
            }

            if (!empty($activeTemplate->file_path)) {
                if (Storage::disk('public')->exists($activeTemplate->file_path)) {
                    $downloadName = $activeTemplate->file_name ?? basename($activeTemplate->file_path);
                    return Storage::disk('public')->download($activeTemplate->file_path, $downloadName);
                }

                $publicPath = public_path($activeTemplate->file_path);
                if (file_exists($publicPath)) {
                    $downloadName = $activeTemplate->file_name ?? basename($publicPath);
                    return response()->download($publicPath, $downloadName);
                }
            }

            if (!empty($activeTemplate->url_link)) {
                return redirect()->away($activeTemplate->url_link);
            }
        }

        $fallbackPath = public_path('templates/template_lpj_prestasi_mandiri.docx');
        if (file_exists($fallbackPath)) {
            return response()->download($fallbackPath, 'Template_LPJ_Prestasi_Mandiri.docx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ]);
        }

        abort(404, 'File template LPJ tidak ditemukan.');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(PrestasiMandiriDataTable $dataTable)
    {
        return $dataTable->render('pages.prestasi-mandiri.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorizeManageAccess();
        $options = $this->getFormOptions();
        $prestasiMandiri = new PrestasiMandiri();
        $activeTemplateLpj = TemplateLpj::getActiveTemplate('Prestasi Mandiri');
        $activeTemplatesLpj = TemplateLpj::getActiveTemplates('Prestasi Mandiri');
        $isDriveReady = $this->driveService->isConfigured();
        $isDriveActive = $isDriveReady && $this->driveService->isTokenValid();
        $isDropboxActive = app(DropboxService::class)->isTokenValid();
        return view('pages.prestasi-mandiri.create', compact('options', 'prestasiMandiri', 'activeTemplateLpj', 'activeTemplatesLpj', 'isDriveReady', 'isDriveActive', 'isDropboxActive'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(PrestasiMandiriRequest $request)
    {
        $this->authorizeManageAccess();
        $validated = $request->validated();

        $mahasiswa = array_values(array_filter($request->input('data_mahasiswa', []), function ($item) {
            return !empty($item['nim']) || !empty($item['nama']);
        }));

        $dosen = array_values(array_filter($request->input('data_dosen', []), function ($item) {
            return !empty($item['nidn']) || !empty($item['nama']);
        }));

        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $hasCurrentStudent = false;
            foreach ($mahasiswa as $mhs) {
                if (!empty($mhs['nama']) && strcasecmp(trim($mhs['nama']), trim($user->name)) === 0) {
                    $hasCurrentStudent = true;
                    break;
                }
            }
            if (!$hasCurrentStudent) {
                $mahasiswa[] = [
                    'nama'  => $user->name,
                    'nim'   => $request->input('nim', ''),
                    'prodi' => 'Teknik Informatika'
                ];
            }
        }

        if (empty($mahasiswa)) {
            return back()->withInput()->withErrors(['data_mahasiswa' => 'Minimal satu data mahasiswa (NIM dan Nama) wajib diisi.']);
        }

        $submitterName = auth()->check() ? auth()->user()->name : ($user?->name ?? (!empty($mahasiswa[0]['nama']) ? $mahasiswa[0]['nama'] : 'user'));
        $uploadYear = !empty($validated['tanggal_sertifikat'])
            ? Carbon::parse($validated['tanggal_sertifikat'])->year
            : (int) date('Y');

        if ($request->hasFile('file_dokumen_sertifikat')) {
            $file = $request->file('file_dokumen_sertifikat');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_FILE_SERTIFIKAT', 'sertifikat', $submitterName, $uploadYear);
            $validated['file_dokumen_sertifikat'] = $upload['url'];
            if (empty($validated['link_dokumen_sertifikat'])) {
                $validated['link_dokumen_sertifikat'] = $upload['url'];
            }
        } elseif (!empty($validated['link_dokumen_sertifikat']) && empty($validated['file_dokumen_sertifikat'])) {
            $validated['file_dokumen_sertifikat'] = $validated['link_dokumen_sertifikat'];
        }

        if ($request->hasFile('file_dokumen_lpj')) {
            $file = $request->file('file_dokumen_lpj');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_FILE_LPJ', 'dokumen_lpj', $submitterName, $uploadYear);
            $validated['file_dokumen_lpj'] = $upload['url'];
            if (empty($validated['link_dokumen_lpj'])) {
                $validated['link_dokumen_lpj'] = $upload['url'];
            }
        } elseif (!empty($validated['link_dokumen_lpj']) && empty($validated['file_dokumen_lpj'])) {
            $validated['file_dokumen_lpj'] = $validated['link_dokumen_lpj'];
        }

        if ($request->hasFile('file_pengajuan_reward')) {
            $file = $request->file('file_pengajuan_reward');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_SURAT_PENGAJUAN_REWARD_PRESTASI', 'surat_reward', $submitterName, $uploadYear);
            $validated['file_pengajuan_reward'] = $upload['url'];
            if (empty($validated['link_pengajuan_reward'])) {
                $validated['link_pengajuan_reward'] = $upload['url'];
            }
        } elseif (!empty($validated['link_pengajuan_reward']) && empty($validated['file_pengajuan_reward'])) {
            $validated['file_pengajuan_reward'] = $validated['link_pengajuan_reward'];
        }

        if ($request->hasFile('file_ktm')) {
            $file = $request->file('file_ktm');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_KTM', 'ktm', $submitterName, $uploadYear);
            $validated['file_ktm'] = $upload['url'];
            if (empty($validated['link_ktm'])) {
                $validated['link_ktm'] = $upload['url'];
            }
        } elseif (!empty($validated['link_ktm']) && empty($validated['file_ktm'])) {
            $validated['file_ktm'] = $validated['link_ktm'];
        }

        if ($request->hasFile('file_surat_tugas')) {
            $file = $request->file('file_surat_tugas');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_SURAT_WRIII_ATAU_WDI', 'surat_tugas', $submitterName, $uploadYear);
            $validated['file_surat_tugas'] = $upload['url'];
            if (empty($validated['link_surat_tugas'])) {
                $validated['link_surat_tugas'] = $upload['url'];
            }
        } elseif (!empty($validated['link_surat_tugas']) && empty($validated['file_surat_tugas'])) {
            $validated['file_surat_tugas'] = $validated['link_surat_tugas'];
        }

        if ($request->hasFile('file_foto_upp')) {
            $file = $request->file('file_foto_upp');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_FOTO_UPP', 'foto_upp', $submitterName, $uploadYear);
            $validated['file_foto_upp'] = $upload['url'];
            if (empty($validated['link_foto_upp'])) {
                $validated['link_foto_upp'] = $upload['url'];
            }
        } elseif (!empty($validated['link_foto_upp']) && empty($validated['file_foto_upp'])) {
            $validated['file_foto_upp'] = $validated['link_foto_upp'];
        }

        $validated['data_mahasiswa'] = $mahasiswa;
        $validated['data_dosen'] = $dosen;
        $validated['tahun'] = !empty($validated['tanggal_sertifikat']) 
            ? Carbon::parse($validated['tanggal_sertifikat'])->year 
            : date('Y');
        $validated['pt'] = 'Universitas Ibnu Sina';
        $validated['status'] = (auth()->check() && in_array(auth()->user()->role, ['superadmin', 'adminbkak']))
            ? ($request->input('status', 'Terverifikasi'))
            : 'Submitted';

        PrestasiMandiri::ensureSchemaCompatibility();
        $existingColumns = Schema::getColumnListing('prestasi_mandiris');
        $dataToSave = array_intersect_key($validated, array_flip($existingColumns));

        if (app(\App\Services\DuplicateGuardService::class)->findDuplicatePrestasiMandiri(
            $validated['nama_kompetisi'],
            $validated['nama_cabang'],
            $validated['tahun'],
            $mahasiswa
        )) {
            $msg = 'Data Prestasi Mandiri dengan kompetisi, cabang, tahun, dan mahasiswa yang sama sudah terdaftar.';
            \RealRashid\SweetAlert\Facades\Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['nama_kompetisi' => $msg]);
        }

        PrestasiMandiri::create($dataToSave);

        return redirect()->route('prestasi-mandiri.index')
            ->with('success', 'Data Prestasi Mandiri terpadu berhasil disimpan.');
    }

    /**
     * Authorize that the current student owns or is a member of the record
     */
    private function authorizeStudentAccess(PrestasiMandiri $prestasiMandiri): void
    {
        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $studentName = strtolower(trim($user->name));
            $isOwner = false;
            if (!empty($prestasiMandiri->data_mahasiswa) && is_array($prestasiMandiri->data_mahasiswa)) {
                foreach ($prestasiMandiri->data_mahasiswa as $mhs) {
                    if (!empty($mhs['nama']) && str_contains(strtolower($mhs['nama']), $studentName)) {
                        $isOwner = true;
                        break;
                    }
                }
            }
            if (!$isOwner) {
                abort(403, 'Akses tidak diizinkan. Anda hanya dapat melihat dan mengelola data prestasi Anda sendiri.');
            }
        }
    }

    /**
     * Authorize that read-only roles (kabid, pimpinan, wadek1) cannot mutate data
     */
    private function authorizeManageAccess(): void
    {
        $user = auth()->user();
        if ($user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1'])) {
            abort(403, 'Akses Dibatasi: Kepala Bidang Kemahasiswaan dan Pimpinan hanya memiliki hak akses pemantauan (Read-Only) pada data prestasi.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(PrestasiMandiri $prestasiMandiri)
    {
        $this->authorizeStudentAccess($prestasiMandiri);
        return view('pages.prestasi-mandiri.show', compact('prestasiMandiri'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PrestasiMandiri $prestasiMandiri)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($prestasiMandiri);
        $options = $this->getFormOptions();
        $activeTemplateLpj = TemplateLpj::getActiveTemplate('Prestasi Mandiri');
        $activeTemplatesLpj = TemplateLpj::getActiveTemplates('Prestasi Mandiri');
        $isDriveReady = $this->driveService->isConfigured();
        $isDriveActive = $isDriveReady && $this->driveService->isTokenValid();
        $isDropboxActive = app(DropboxService::class)->isTokenValid();
        return view('pages.prestasi-mandiri.edit', compact('options', 'prestasiMandiri', 'activeTemplateLpj', 'activeTemplatesLpj', 'isDriveReady', 'isDriveActive', 'isDropboxActive'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(PrestasiMandiriRequest $request, PrestasiMandiri $prestasiMandiri)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($prestasiMandiri);

        $validated = $request->validated();

        $mahasiswa = array_values(array_filter($request->input('data_mahasiswa', []), function ($item) {
            return !empty($item['nim']) || !empty($item['nama']);
        }));

        $dosen = array_values(array_filter($request->input('data_dosen', []), function ($item) {
            return !empty($item['nidn']) || !empty($item['nama']);
        }));

        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $hasCurrentStudent = false;
            foreach ($mahasiswa as $mhs) {
                if (!empty($mhs['nama']) && str_contains(strtolower($mhs['nama']), strtolower(trim($user->name)))) {
                    $hasCurrentStudent = true;
                    break;
                }
            }
            if (!$hasCurrentStudent) {
                $mahasiswa[] = [
                    'nama'  => $user->name,
                    'nim'   => $request->input('nim', ''),
                    'prodi' => 'S1 - Teknik Informatika'
                ];
            }
        }

        if (empty($mahasiswa)) {
            return back()->withInput()->withErrors(['data_mahasiswa' => 'Minimal satu data mahasiswa (NIM dan Nama) wajib diisi.']);
        }

        $submitterName = auth()->check() ? auth()->user()->name : ($user?->name ?? (!empty($mahasiswa[0]['nama']) ? $mahasiswa[0]['nama'] : 'user'));

        if ($request->hasFile('file_dokumen_sertifikat')) {
            if ($prestasiMandiri->file_dokumen_sertifikat && str_contains($prestasiMandiri->file_dokumen_sertifikat, 'drive.google.com')) {
                $this->driveService->deleteFile($prestasiMandiri->file_dokumen_sertifikat);
            }
            $file = $request->file('file_dokumen_sertifikat');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_FILE_SERTIFIKAT', 'sertifikat', $submitterName);
            $validated['file_dokumen_sertifikat'] = $upload['url'];
            if (empty($validated['link_dokumen_sertifikat'])) {
                $validated['link_dokumen_sertifikat'] = $upload['url'];
            }
        } elseif (!empty($validated['link_dokumen_sertifikat']) && empty($validated['file_dokumen_sertifikat'])) {
            $validated['file_dokumen_sertifikat'] = $validated['link_dokumen_sertifikat'];
        }

        if ($request->hasFile('file_dokumen_lpj')) {
            if ($prestasiMandiri->file_dokumen_lpj && str_contains($prestasiMandiri->file_dokumen_lpj, 'drive.google.com')) {
                $this->driveService->deleteFile($prestasiMandiri->file_dokumen_lpj);
            }
            $file = $request->file('file_dokumen_lpj');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_FILE_LPJ', 'dokumen_lpj', $submitterName);
            $validated['file_dokumen_lpj'] = $upload['url'];
            if (empty($validated['link_dokumen_lpj'])) {
                $validated['link_dokumen_lpj'] = $upload['url'];
            }
        } elseif (!empty($validated['link_dokumen_lpj']) && empty($validated['file_dokumen_lpj'])) {
            $validated['file_dokumen_lpj'] = $validated['link_dokumen_lpj'];
        }

        if ($request->hasFile('file_pengajuan_reward')) {
            if ($prestasiMandiri->file_pengajuan_reward && str_contains($prestasiMandiri->file_pengajuan_reward, 'drive.google.com')) {
                $this->driveService->deleteFile($prestasiMandiri->file_pengajuan_reward);
            }
            $file = $request->file('file_pengajuan_reward');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_SURAT_PENGAJUAN_REWARD_PRESTASI', 'surat_reward', $submitterName);
            $validated['file_pengajuan_reward'] = $upload['url'];
            if (empty($validated['link_pengajuan_reward'])) {
                $validated['link_pengajuan_reward'] = $upload['url'];
            }
        } elseif (!empty($validated['link_pengajuan_reward']) && empty($validated['file_pengajuan_reward'])) {
            $validated['file_pengajuan_reward'] = $validated['link_pengajuan_reward'];
        }

        if ($request->hasFile('file_ktm')) {
            if ($prestasiMandiri->file_ktm && str_contains($prestasiMandiri->file_ktm, 'drive.google.com')) {
                $this->driveService->deleteFile($prestasiMandiri->file_ktm);
            }
            $file = $request->file('file_ktm');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_KTM', 'ktm', $submitterName);
            $validated['file_ktm'] = $upload['url'];
            if (empty($validated['link_ktm'])) {
                $validated['link_ktm'] = $upload['url'];
            }
        } elseif (!empty($validated['link_ktm']) && empty($validated['file_ktm'])) {
            $validated['file_ktm'] = $validated['link_ktm'];
        }

        if ($request->hasFile('file_surat_tugas')) {
            if ($prestasiMandiri->file_surat_tugas && str_contains($prestasiMandiri->file_surat_tugas, 'drive.google.com')) {
                $this->driveService->deleteFile($prestasiMandiri->file_surat_tugas);
            }
            $file = $request->file('file_surat_tugas');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_SURAT_WRIII_ATAU_WDI', 'surat_tugas', $submitterName);
            $validated['file_surat_tugas'] = $upload['url'];
            if (empty($validated['link_surat_tugas'])) {
                $validated['link_surat_tugas'] = $upload['url'];
            }
        } elseif (!empty($validated['link_surat_tugas']) && empty($validated['file_surat_tugas'])) {
            $validated['file_surat_tugas'] = $validated['link_surat_tugas'];
        }

        if ($request->hasFile('file_foto_upp')) {
            $oldFoto = $prestasiMandiri->file_foto_upp ?? $prestasiMandiri->link_foto_upp;
            if ($oldFoto && str_contains($oldFoto, 'drive.google.com')) {
                $this->driveService->deleteFile($oldFoto);
            }
            $file = $request->file('file_foto_upp');
            $upload = $this->driveService->upload($file, 'GOOGLE_DRIVE_UPLOAD_FOTO_UPP', 'foto_upp', $submitterName);
            $validated['file_foto_upp'] = $upload['url'];
            if (empty($validated['link_foto_upp'])) {
                $validated['link_foto_upp'] = $upload['url'];
            }
        } elseif (!empty($validated['link_foto_upp']) && empty($validated['file_foto_upp'])) {
            $validated['file_foto_upp'] = $validated['link_foto_upp'];
        }

        // If student name changed and no new file was uploaded, synchronize name on Google Drive
        $oldOwnerName = !empty($prestasiMandiri->data_mahasiswa[0]['nama']) ? $prestasiMandiri->data_mahasiswa[0]['nama'] : '';
        if (!empty($oldOwnerName) && strcasecmp(trim($oldOwnerName), trim($fileOwnerName)) !== 0) {
            $existingFields = [
                'file_dokumen_sertifikat' => 'sertifikat',
                'file_dokumen_lpj'        => 'lpj',
                'file_ktm'                => 'ktm',
                'file_pengajuan_reward'   => 'reward',
                'file_surat_tugas'        => 'surat_tugas',
                'file_foto_upp'           => 'foto_upp',
            ];

            foreach ($existingFields as $fld => $lbl) {
                $val = $prestasiMandiri->{$fld} ?? ($fld === 'file_foto_upp' ? $prestasiMandiri->link_foto_upp : null);
                if (!$request->hasFile($fld) && !empty($val) && str_contains($val, 'drive.google.com')) {
                    $this->driveService->renameExistingFile($val, $fileOwnerName, $lbl);
                }
            }
        }

        $validated['data_mahasiswa'] = $mahasiswa;
        $validated['data_dosen'] = $dosen;
        if (!empty($validated['tanggal_sertifikat'])) {
            $validated['tahun'] = Carbon::parse($validated['tanggal_sertifikat'])->year;
        }

        PrestasiMandiri::ensureSchemaCompatibility();
        $existingColumns = Schema::getColumnListing('prestasi_mandiris');
        $dataToSave = array_intersect_key($validated, array_flip($existingColumns));

        if (app(\App\Services\DuplicateGuardService::class)->findDuplicatePrestasiMandiri(
            $validated['nama_kompetisi'],
            $validated['nama_cabang'],
            $validated['tahun'],
            $mahasiswa,
            $prestasiMandiri->id
        )) {
            $msg = 'Data Prestasi Mandiri dengan kompetisi, cabang, tahun, dan mahasiswa yang sama sudah terdaftar.';
            \RealRashid\SweetAlert\Facades\Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['nama_kompetisi' => $msg]);
        }

        $prestasiMandiri->update($dataToSave);

        return redirect()->route('prestasi-mandiri.index')
            ->with('success', 'Data Prestasi Mandiri berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, PrestasiMandiri $prestasiMandiri)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($prestasiMandiri);

        if ($prestasiMandiri->file_dokumen_sertifikat) {
            $this->driveService->deleteFile($prestasiMandiri->file_dokumen_sertifikat);
        }
        if ($prestasiMandiri->file_dokumen_lpj) {
            $this->driveService->deleteFile($prestasiMandiri->file_dokumen_lpj);
        }
        if ($prestasiMandiri->file_pengajuan_reward) {
            $this->driveService->deleteFile($prestasiMandiri->file_pengajuan_reward);
        }
        if ($prestasiMandiri->file_ktm) {
            $this->driveService->deleteFile($prestasiMandiri->file_ktm);
        }
        if ($prestasiMandiri->file_surat_tugas) {
            $this->driveService->deleteFile($prestasiMandiri->file_surat_tugas);
        }
        $fotoUpp = $prestasiMandiri->file_foto_upp ?? $prestasiMandiri->link_foto_upp;
        if ($fotoUpp) {
            $this->driveService->deleteFile($fotoUpp);
        }

        $prestasiMandiri->delete();

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Data Prestasi Mandiri dan seluruh berkas di Google Drive berhasil dihapus.']);
        }

        return redirect()->route('prestasi-mandiri.index')
            ->with('success', 'Data Prestasi Mandiri dan seluruh berkas di Google Drive berhasil dihapus.');
    }

    /**
     * Bulk delete selected Prestasi Mandiri records and their uploaded files.
     */
    public function bulkDestroy(Request $request)
    {
        $this->authorizeManageAccess();

        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:prestasi_mandiris,id'],
        ]);

        $records = PrestasiMandiri::whereIn('id', $validated['ids'])->get();
        $deletedCount = 0;

        foreach ($records as $record) {
            $this->authorizeStudentAccess($record);

            if ($record->file_dokumen_sertifikat) {
                $this->driveService->deleteFile($record->file_dokumen_sertifikat);
            }
            if ($record->file_dokumen_lpj) {
                $this->driveService->deleteFile($record->file_dokumen_lpj);
            }
            if ($record->file_pengajuan_reward) {
                $this->driveService->deleteFile($record->file_pengajuan_reward);
            }
            if ($record->file_ktm) {
                $this->driveService->deleteFile($record->file_ktm);
            }
            if ($record->file_surat_tugas) {
                $this->driveService->deleteFile($record->file_surat_tugas);
            }
            $fotoUpp = $record->file_foto_upp ?? $record->link_foto_upp;
            if ($fotoUpp) {
                $this->driveService->deleteFile($fotoUpp);
            }

            $record->delete();
            $deletedCount++;
        }

        $message = "Sebanyak {$deletedCount} data Prestasi Mandiri berhasil dihapus.";

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'success'       => true,
                'deleted_count' => $deletedCount,
                'message'       => $message,
            ]);
        }

        return redirect()->route('prestasi-mandiri.index')->with('success', $message);
    }

    /**
     * Download uploaded LPJ file for Prestasi Mandiri
     */
    public function downloadUploadedLpj(PrestasiMandiri $prestasiMandiri)
    {
        return $this->downloadFile($prestasiMandiri, 'lpj');
    }

    /**
     * Download uploaded document files for Prestasi Mandiri
     */
    public function downloadFile(PrestasiMandiri $prestasiMandiri, string $type)
    {
        $this->authorizeStudentAccess($prestasiMandiri);

        $filePath = match($type) {
            'lpj'                  => $prestasiMandiri->file_dokumen_lpj ?: $prestasiMandiri->link_dokumen_lpj,
            'sertifikat'           => $prestasiMandiri->file_dokumen_sertifikat ?: $prestasiMandiri->link_dokumen_sertifikat,
            'reward'               => $prestasiMandiri->file_pengajuan_reward ?: $prestasiMandiri->link_pengajuan_reward,
            'ktm'                  => $prestasiMandiri->file_ktm ?: $prestasiMandiri->link_ktm,
            'surat-tugas'          => $prestasiMandiri->file_surat_tugas ?: $prestasiMandiri->link_surat_tugas,
            'foto-upp', 'foto_upp' => $prestasiMandiri->file_foto_upp ?: $prestasiMandiri->link_foto_upp,
            'undangan'             => $prestasiMandiri->link_dokumen_undangan,
            default                => null,
        };

        if ($filePath) {
            if (str_starts_with($filePath, 'http://') || str_starts_with($filePath, 'https://')) {
                return redirect()->away($filePath);
            }

            if (Storage::disk('public')->exists($filePath)) {
                return Storage::disk('public')->download($filePath);
            }

            $publicPath = public_path($filePath);
            if (file_exists($publicPath)) {
                return response()->download($publicPath);
            }
        }

        abort(404, 'Berkas dokumen tidak ditemukan.');
    }
}
