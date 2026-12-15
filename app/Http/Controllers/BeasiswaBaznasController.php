<?php

namespace App\Http\Controllers;

use App\DataTables\BeasiswaBaznasDataTable;
use App\Http\Requests\BeasiswaBaznasRequest;
use App\Models\BeasiswaBaznas;
use App\Services\DropboxService;
use App\Services\DuplicateGuardService;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RealRashid\SweetAlert\Facades\Alert;
use Throwable;

class BeasiswaBaznasController extends Controller
{
    public function __construct(
        protected DropboxService $dropboxService,
        protected DuplicateGuardService $duplicateGuard,
        protected GoogleDriveService $driveService
    ) {}

    protected function authorizeManageAccess(): void
    {
        $user = auth()->user();
        if ($user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1'])) {
            abort(403, 'Akses ditolak. Peran Anda hanya memiliki izin monitoring (read-only).');
        }
    }

    protected function authorizeStudentAccess(BeasiswaBaznas $record): void
    {
        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $ownsById = $record->user_id && (int) $record->user_id === (int) $user->id;
            $ownsByNpm = !empty($user->nim) && strcasecmp(trim((string) $record->npm), trim((string) $user->nim)) === 0;
            if (!$ownsById && !$ownsByNpm) {
                abort(403, 'Anda hanya dapat mengakses data Beasiswa BAZNAS milik Anda sendiri.');
            }
        }
    }

    /**
     * Store multiple uploaded files locally and mirror each to Dropbox under
     * /SIMAWA/Beasiswa_BAZNAS/{tahun}/{dropbox_folder}/{formatted_name}.
     *
     * @param array<int, array<string, mixed>> $existingFiles
     * @return array<int, array<string, mixed>>
     */
    protected function handleMultiFileUpload(
        Request $request,
        string $field,
        string $ownerName,
        int $tahun,
        array $existingFiles = []
    ): array {
        $config = BeasiswaBaznas::FILE_FIELDS[$field];
        $files = $request->file($field, []);
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }

        $stored = $existingFiles;
        $dropboxSubdir = "Beasiswa_BAZNAS/{$tahun}/{$config['dropbox_folder']}";

        foreach ($files as $uploadedFile) {
            if (!$uploadedFile || !$uploadedFile->isValid()) {
                continue;
            }

            $originalName = $uploadedFile->getClientOriginalName();
            $safeFilename = $this->driveService->formatFileName($originalName, $ownerName);
            $localPath = $uploadedFile->storeAs($config['local_subdir'] . '/' . $tahun, $safeFilename, 'public');

            $dropboxPath = null;
            $dropboxUrl = null;
            try {
                if ($this->dropboxService->isConnected()) {
                    $res = $this->dropboxService->upload($localPath, $dropboxSubdir, $ownerName, $safeFilename, $tahun);
                    if ($res['dropbox']) {
                        $dropboxPath = $res['path'];
                        $dropboxUrl = $res['url'];
                    }
                }
            } catch (Throwable $e) {
                Log::warning("Beasiswa BAZNAS Dropbox sync skipped ({$field}): " . $e->getMessage());
            }

            $stored[] = [
                'name'         => $safeFilename,
                'original'     => $originalName,
                'path'         => $localPath,
                'dropbox_path' => $dropboxPath,
                'dropbox_url'  => $dropboxUrl,
            ];
        }

        return array_values($stored);
    }

    protected function deleteAllRecordFiles(BeasiswaBaznas $record): void
    {
        foreach (array_keys(BeasiswaBaznas::FILE_FIELDS) as $field) {
            $items = $record->{$field};
            if (!is_array($items)) {
                continue;
            }

            foreach ($items as $fileItem) {
                $localPath = $fileItem['path'] ?? null;
                if ($localPath && Storage::disk('public')->exists($localPath)) {
                    Storage::disk('public')->delete($localPath);
                }
                $dropboxPath = $fileItem['dropbox_path'] ?? null;
                if ($dropboxPath && $this->dropboxService->isConnected()) {
                    $this->dropboxService->deleteFile($dropboxPath);
                }
            }
        }
    }

    public function index(BeasiswaBaznasDataTable $dataTable)
    {
        return $dataTable->render('pages.beasiswa-baznas.index');
    }

    public function create()
    {
        $this->authorizeManageAccess();
        $beasiswaBaznas = new BeasiswaBaznas([
            'tahun'           => (int) date('Y'),
            'pernyataan_siap' => 'Ya Siap Mengikuti',
        ]);

        return view('pages.beasiswa-baznas.create', compact('beasiswaBaznas'));
    }

    public function store(BeasiswaBaznasRequest $request)
    {
        $validated = $request->validated();

        if ($this->duplicateGuard->findDuplicateBeasiswaBaznas($validated['npm'], $validated['tahun'])) {
            $msg = "Data Calon Beasiswa BAZNAS untuk NPM {$validated['npm']} pada tahun {$validated['tahun']} sudah terdaftar.";
            Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['npm' => $msg]);
        }

        $ownerName = $validated['nama'];
        $tahun = (int) $validated['tahun'];

        $data = [
            'user_id'             => auth()->id(),
            'nama'                => $validated['nama'],
            'npm'                 => $validated['npm'],
            'jurusan'             => $validated['jurusan'],
            'pekerjaan_orang_tua' => $validated['pekerjaan_orang_tua'],
            'tahun'               => $tahun,
            'saran_tanggapan'     => $validated['saran_tanggapan'] ?? null,
            'pernyataan_siap'     => $validated['pernyataan_siap'] ?? 'Ya Siap Mengikuti',
            'status'              => (auth()->check() && in_array(auth()->user()->role, ['superadmin', 'adminbkak', 'staff']))
                ? (!empty($validated['status']) ? $validated['status'] : 'Terverifikasi')
                : 'Submitted',
        ];

        foreach (array_keys(BeasiswaBaznas::FILE_FIELDS) as $field) {
            $data[$field] = $this->handleMultiFileUpload($request, $field, $ownerName, $tahun);
        }

        BeasiswaBaznas::create($data);

        Alert::success('Berhasil Disimpan', 'Data Calon Beasiswa BAZNAS dan seluruh berkas berhasil disimpan.');
        return redirect()->route('beasiswa-baznas.index');
    }

    public function show(BeasiswaBaznas $beasiswaBaznas)
    {
        $this->authorizeStudentAccess($beasiswaBaznas);
        return view('pages.beasiswa-baznas.show', compact('beasiswaBaznas'));
    }

    public function edit(BeasiswaBaznas $beasiswaBaznas)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($beasiswaBaznas);

        return view('pages.beasiswa-baznas.edit', compact('beasiswaBaznas'));
    }

    public function update(BeasiswaBaznasRequest $request, BeasiswaBaznas $beasiswaBaznas)
    {
        $this->authorizeStudentAccess($beasiswaBaznas);
        $validated = $request->validated();

        if ($this->duplicateGuard->findDuplicateBeasiswaBaznas($validated['npm'], $validated['tahun'], $beasiswaBaznas->id)) {
            $msg = "Data Calon Beasiswa BAZNAS untuk NPM {$validated['npm']} pada tahun {$validated['tahun']} sudah terdaftar.";
            Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['npm' => $msg]);
        }

        $ownerName = $validated['nama'];
        $tahun = (int) $validated['tahun'];

        $data = [
            'nama'                => $validated['nama'],
            'npm'                 => $validated['npm'],
            'jurusan'             => $validated['jurusan'],
            'pekerjaan_orang_tua' => $validated['pekerjaan_orang_tua'],
            'tahun'               => $tahun,
            'saran_tanggapan'     => $validated['saran_tanggapan'] ?? null,
            'pernyataan_siap'     => $validated['pernyataan_siap'] ?? 'Ya Siap Mengikuti',
        ];

        if (auth()->check() && in_array(auth()->user()->role, ['superadmin', 'adminbkak', 'staff']) && !empty($validated['status'])) {
            $data['status'] = $validated['status'];
        }

        foreach (array_keys(BeasiswaBaznas::FILE_FIELDS) as $field) {
            $existing = is_array($beasiswaBaznas->{$field}) ? $beasiswaBaznas->{$field} : [];

            // Remove specific existing files if user checked "hapus" on edit form
            $removeIndices = $request->input("remove_{$field}", []);
            if (is_array($removeIndices) && !empty($removeIndices)) {
                $kept = [];
                foreach ($existing as $idx => $fileItem) {
                    if (in_array((string) $idx, array_map('strval', $removeIndices), true)) {
                        if (!empty($fileItem['path']) && Storage::disk('public')->exists($fileItem['path'])) {
                            Storage::disk('public')->delete($fileItem['path']);
                        }
                        if (!empty($fileItem['dropbox_path']) && $this->dropboxService->isConnected()) {
                            $this->dropboxService->deleteFile($fileItem['dropbox_path']);
                        }
                    } else {
                        $kept[] = $fileItem;
                    }
                }
                $existing = $kept;
            }

            $data[$field] = $this->handleMultiFileUpload($request, $field, $ownerName, $tahun, $existing);
        }

        $beasiswaBaznas->update($data);

        Alert::success('Berhasil Diperbarui', 'Data Calon Beasiswa BAZNAS berhasil diperbarui.');
        return redirect()->route('beasiswa-baznas.index');
    }

    public function destroy(Request $request, BeasiswaBaznas $beasiswaBaznas)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($beasiswaBaznas);

        $this->deleteAllRecordFiles($beasiswaBaznas);
        $beasiswaBaznas->delete();

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Data Beasiswa BAZNAS berhasil dihapus.']);
        }

        Alert::success('Berhasil Dihapus', 'Data Beasiswa BAZNAS berhasil dihapus.');
        return redirect()->route('beasiswa-baznas.index');
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeManageAccess();

        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:beasiswa_baznas,id'],
        ]);

        $records = BeasiswaBaznas::whereIn('id', $validated['ids'])->get();
        $deletedCount = 0;

        foreach ($records as $record) {
            $this->authorizeStudentAccess($record);
            $this->deleteAllRecordFiles($record);
            $record->delete();
            $deletedCount++;
        }

        $message = "Sebanyak {$deletedCount} data Beasiswa BAZNAS berhasil dihapus.";
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'deleted_count' => $deletedCount, 'message' => $message]);
        }

        return redirect()->route('beasiswa-baznas.index')->with('success', $message);
    }

    public function downloadFile(BeasiswaBaznas $beasiswaBaznas, string $field, int $index)
    {
        $this->authorizeStudentAccess($beasiswaBaznas);

        if (!array_key_exists($field, BeasiswaBaznas::FILE_FIELDS)) {
            abort(404, 'Kategori berkas tidak valid.');
        }

        $files = $beasiswaBaznas->{$field};
        if (!is_array($files) || !isset($files[$index])) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $item = $files[$index];
        $localPath = $item['path'] ?? null;
        if ($localPath && Storage::disk('public')->exists($localPath)) {
            return Storage::disk('public')->download($localPath, $item['name'] ?? basename($localPath));
        }

        if (!empty($item['dropbox_url'])) {
            return redirect()->away($item['dropbox_url']);
        }

        abort(404, 'Berkas fisik tidak ditemukan.');
    }
}
