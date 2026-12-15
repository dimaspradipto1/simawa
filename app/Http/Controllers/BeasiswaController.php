<?php

namespace App\Http\Controllers;

use App\DataTables\BeasiswaDataTable;
use App\Models\Beasiswa;
use App\Services\DuplicateGuardService;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RealRashid\SweetAlert\Facades\Alert;

class BeasiswaController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService,
        protected DuplicateGuardService $duplicateGuard
    ) {}

    protected function validateJenis(string $jenis): string
    {
        if (!Beasiswa::isValidJenis($jenis)) {
            abort(404, 'Jenis beasiswa tidak ditemukan.');
        }

        return $jenis;
    }

    protected function authorizeManageAccess(): void
    {
        $user = auth()->user();
        if ($user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1'])) {
            abort(403, 'Akses ditolak. Peran Anda hanya memiliki izin monitoring (read-only).');
        }
    }

    protected function authorizeStudentAccess(Beasiswa $beasiswa): void
    {
        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $ownsById = $beasiswa->user_id && (int) $beasiswa->user_id === (int) $user->id;
            $ownsByNim = !empty($user->nim) && strcasecmp(trim((string) $beasiswa->nim), trim((string) $user->nim)) === 0;
            if (!$ownsById && !$ownsByNim) {
                abort(403, 'Anda hanya dapat mengakses data beasiswa milik Anda sendiri.');
            }
        }
    }

    public function index(string $jenis, BeasiswaDataTable $dataTable)
    {
        $jenis = $this->validateJenis($jenis);
        $jenisLabel = Beasiswa::getJenisLabel($jenis);

        return $dataTable->setJenis($jenis)->render('pages.beasiswa.index', compact('jenis', 'jenisLabel'));
    }

    public function create(string $jenis)
    {
        $this->authorizeManageAccess();
        $jenis = $this->validateJenis($jenis);
        $jenisLabel = Beasiswa::getJenisLabel($jenis);
        $beasiswa = new Beasiswa(['jenis_beasiswa' => $jenis, 'tahun' => date('Y')]);

        return view('pages.beasiswa.create', compact('jenis', 'jenisLabel', 'beasiswa'));
    }

    public function store(Request $request, string $jenis)
    {
        $this->authorizeManageAccess();
        $jenis = $this->validateJenis($jenis);
        $jenisLabel = Beasiswa::getJenisLabel($jenis);

        $validated = $request->validate([
            'nama_mahasiswa' => ['required', 'string', 'max:191'],
            'nim'            => ['required', 'string', 'max:50'],
            'program_studi'  => ['required', 'string', 'max:150'],
            'fakultas'       => ['nullable', 'string', 'max:150'],
            'semester'       => ['nullable', 'string', 'max:20'],
            'ipk'            => ['nullable', 'numeric', 'min:0', 'max:4'],
            'no_hp'          => ['nullable', 'string', 'max:30'],
            'tahun'          => ['required', 'integer', 'min:2015', 'max:2050'],
            'periode'        => ['nullable', 'string', 'max:50'],
            'nominal'        => ['nullable', 'integer', 'min:0'],
            'nomor_sk'       => ['nullable', 'string', 'max:150'],
            'link_berkas'    => ['nullable', 'string', 'max:255'],
            'file_berkas'    => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'status'         => ['nullable', 'string', 'max:50'],
            'keterangan'     => ['nullable', 'string'],
        ], [
            'nama_mahasiswa.required' => 'Nama Mahasiswa wajib diisi.',
            'nim.required'            => 'NIM wajib diisi.',
            'program_studi.required'  => 'Program Studi wajib dipilih/diisi.',
            'tahun.required'          => 'Tahun wajib diisi.',
            'file_berkas.max'         => 'Ukuran berkas maksimal 10 MB.',
        ]);

        if ($this->duplicateGuard->findDuplicateBeasiswa(
            $jenis,
            $validated['nim'],
            $validated['tahun'],
            $validated['periode'] ?? null
        )) {
            $msg = "Data {$jenisLabel} untuk NIM {$validated['nim']} pada tahun {$validated['tahun']}" . (!empty($validated['periode']) ? " ({$validated['periode']})" : '') . ' sudah terdaftar.';
            Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['nim' => $msg]);
        }

        $validated['jenis_beasiswa'] = $jenis;
        $validated['user_id'] = auth()->id();

        if (!auth()->check() || !in_array(auth()->user()->role, ['superadmin', 'adminbkak', 'staff'])) {
            $validated['status'] = 'Submitted';
        } else {
            $validated['status'] = !empty($validated['status']) ? $validated['status'] : 'Terverifikasi';
        }

        if ($request->hasFile('file_berkas')) {
            $dropboxSubdir = 'Beasiswa/' . (Beasiswa::DROPBOX_FOLDER_MAP[$jenis] ?? 'Umum') . '/' . $validated['tahun'];
            $upload = $this->driveService->upload(
                $request->file('file_berkas'),
                'GOOGLE_DRIVE_UPLOAD_FILE_SERTIFIKAT',
                $dropboxSubdir,
                $validated['nama_mahasiswa'],
                $validated['tahun']
            );
            $validated['file_berkas'] = $upload['url'];
            if (empty($validated['link_berkas']) && str_starts_with((string) $upload['url'], 'http')) {
                $validated['link_berkas'] = $upload['url'];
            }
        }

        Beasiswa::create($validated);

        Alert::success('Berhasil Disimpan', "Data {$jenisLabel} berhasil ditambahkan.");
        return redirect()->route('beasiswa.index', ['jenis' => $jenis]);
    }

    public function show(string $jenis, Beasiswa $beasiswa)
    {
        $jenis = $this->validateJenis($jenis);
        $this->authorizeStudentAccess($beasiswa);
        $jenisLabel = Beasiswa::getJenisLabel($jenis);

        return view('pages.beasiswa.show', compact('jenis', 'jenisLabel', 'beasiswa'));
    }

    public function edit(string $jenis, Beasiswa $beasiswa)
    {
        $this->authorizeManageAccess();
        $jenis = $this->validateJenis($jenis);
        $this->authorizeStudentAccess($beasiswa);
        $jenisLabel = Beasiswa::getJenisLabel($jenis);

        return view('pages.beasiswa.edit', compact('jenis', 'jenisLabel', 'beasiswa'));
    }

    public function update(Request $request, string $jenis, Beasiswa $beasiswa)
    {
        $this->authorizeManageAccess();
        $jenis = $this->validateJenis($jenis);
        $this->authorizeStudentAccess($beasiswa);
        $jenisLabel = Beasiswa::getJenisLabel($jenis);

        $validated = $request->validate([
            'nama_mahasiswa' => ['required', 'string', 'max:191'],
            'nim'            => ['required', 'string', 'max:50'],
            'program_studi'  => ['required', 'string', 'max:150'],
            'fakultas'       => ['nullable', 'string', 'max:150'],
            'semester'       => ['nullable', 'string', 'max:20'],
            'ipk'            => ['nullable', 'numeric', 'min:0', 'max:4'],
            'no_hp'          => ['nullable', 'string', 'max:30'],
            'tahun'          => ['required', 'integer', 'min:2015', 'max:2050'],
            'periode'        => ['nullable', 'string', 'max:50'],
            'nominal'        => ['nullable', 'integer', 'min:0'],
            'nomor_sk'       => ['nullable', 'string', 'max:150'],
            'link_berkas'    => ['nullable', 'string', 'max:255'],
            'file_berkas'    => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'status'         => ['nullable', 'string', 'max:50'],
            'keterangan'     => ['nullable', 'string'],
        ]);

        if ($this->duplicateGuard->findDuplicateBeasiswa(
            $jenis,
            $validated['nim'],
            $validated['tahun'],
            $validated['periode'] ?? null,
            $beasiswa->id
        )) {
            $msg = "Data {$jenisLabel} untuk NIM {$validated['nim']} pada tahun {$validated['tahun']}" . (!empty($validated['periode']) ? " ({$validated['periode']})" : '') . ' sudah terdaftar.';
            Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['nim' => $msg]);
        }

        if (!auth()->check() || !in_array(auth()->user()->role, ['superadmin', 'adminbkak', 'staff'])) {
            unset($validated['status']);
        }

        if ($request->hasFile('file_berkas')) {
            if ($beasiswa->file_berkas) {
                $this->driveService->deleteFile($beasiswa->file_berkas);
            }
            $dropboxSubdir = 'Beasiswa/' . (Beasiswa::DROPBOX_FOLDER_MAP[$jenis] ?? 'Umum') . '/' . $validated['tahun'];
            $upload = $this->driveService->upload(
                $request->file('file_berkas'),
                'GOOGLE_DRIVE_UPLOAD_FILE_SERTIFIKAT',
                $dropboxSubdir,
                $validated['nama_mahasiswa'],
                $validated['tahun']
            );
            $validated['file_berkas'] = $upload['url'];
            if (empty($validated['link_berkas']) && str_starts_with((string) $upload['url'], 'http')) {
                $validated['link_berkas'] = $upload['url'];
            }
        }

        $beasiswa->update($validated);

        Alert::success('Berhasil Diperbarui', "Data {$jenisLabel} berhasil diperbarui.");
        return redirect()->route('beasiswa.index', ['jenis' => $jenis]);
    }

    public function destroy(Request $request, string $jenis, Beasiswa $beasiswa)
    {
        $this->authorizeManageAccess();
        $this->validateJenis($jenis);
        $this->authorizeStudentAccess($beasiswa);

        if ($beasiswa->file_berkas) {
            $this->driveService->deleteFile($beasiswa->file_berkas);
        }

        $beasiswa->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Data beasiswa berhasil dihapus.']);
        }

        Alert::success('Berhasil Dihapus', 'Data beasiswa berhasil dihapus.');
        return redirect()->route('beasiswa.index', ['jenis' => $jenis]);
    }

    public function bulkDestroy(Request $request, string $jenis)
    {
        $this->authorizeManageAccess();
        $this->validateJenis($jenis);

        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:beasiswas,id'],
        ]);

        $records = Beasiswa::where('jenis_beasiswa', $jenis)
            ->whereIn('id', $validated['ids'])
            ->get();

        $deletedCount = 0;
        foreach ($records as $record) {
            $this->authorizeStudentAccess($record);
            if ($record->file_berkas) {
                $this->driveService->deleteFile($record->file_berkas);
            }
            $record->delete();
            $deletedCount++;
        }

        $message = "Sebanyak {$deletedCount} data Beasiswa berhasil dihapus.";
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'deleted_count' => $deletedCount, 'message' => $message]);
        }

        return redirect()->route('beasiswa.index', ['jenis' => $jenis])->with('success', $message);
    }

    public function downloadFile(string $jenis, Beasiswa $beasiswa)
    {
        $this->validateJenis($jenis);
        $this->authorizeStudentAccess($beasiswa);

        $filePath = $beasiswa->file_berkas ?: $beasiswa->link_berkas;
        if ($filePath) {
            if (str_starts_with($filePath, 'http://') || str_starts_with($filePath, 'https://')) {
                return redirect()->away($filePath);
            }
            if (Storage::disk('public')->exists($filePath)) {
                return Storage::disk('public')->download($filePath);
            }
        }

        abort(404, 'Berkas beasiswa tidak ditemukan.');
    }
}
