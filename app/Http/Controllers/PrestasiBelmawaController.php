<?php

namespace App\Http\Controllers;

use App\DataTables\PrestasiBelmawaDataTable;
use App\Models\PrestasiBelmawa;
use Illuminate\Http\Request;

class PrestasiBelmawaController extends Controller
{
    /**
     * Options helper for dropdowns
     */
    private function getFormOptions(): array
    {
        return [
            'tingkats' => [
                'Nasional' => 'Nasional',
                'Wilayah/Regional' => 'Wilayah / Regional',
                'Internasional' => 'Internasional',
            ],
            'prestasis' => [
                'Juara 1 (Medali Emas)'                          => 'Juara 1 (Medali Emas)',
                'Juara 2 (Medali Perak)'                         => 'Juara 2 (Medali Perak)',
                'Juara 3 (Medali Perunggu)'                      => 'Juara 3 (Medali Perunggu)',
                'Juara Harapan 1'                                => 'Juara Harapan 1',
                'Juara Harapan 2'                                => 'Juara Harapan 2',
                'Juara Harapan 3'                                => 'Juara Harapan 3',
                'Juara Umum'                                     => 'Juara Umum',
                'Apresiasi Kejuaraan'                            => 'Apresiasi Kejuaraan',
                'Penghargaan'                                    => 'Penghargaan',
                'Apresiasi Kejuaraan / Penghargaan / Juara Umum' => 'Apresiasi Kejuaraan / Penghargaan / Juara Umum',
                'Finalis'                                        => 'Finalis',
                'Peserta Terpilih'                               => 'Peserta Terpilih',
            ],
            'statuses' => [
                'Terverifikasi' => 'Terverifikasi',
                'Pending'       => 'Pending',
                'Draft'         => 'Draft',
            ],
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(PrestasiBelmawaDataTable $dataTable)
    {
        return $dataTable->render('pages.prestasi-belmawa.index');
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
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->authorizeManageAccess();
        $options = $this->getFormOptions();
        $prestasiBelmawa = new PrestasiBelmawa();
        return view('pages.prestasi-belmawa.create', compact('options', 'prestasiBelmawa'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorizeManageAccess();
        $validated = $request->validate([
            'nama_lomba'          => ['required', 'string', 'max:255'],
            'kategori_lomba'      => ['nullable', 'string', 'max:255'],
            'tingkat'             => ['required', 'string'],
            'capaian_prestasi'    => ['required', 'string'],
            'tahun'               => ['required', 'digits:4', 'integer', 'min:2000', 'max:2099'],
            'kode_pt'             => ['required', 'string', 'max:50'],
            'nama_pt'             => ['required', 'string', 'max:255'],
            'nama_mahasiswa'      => ['nullable', 'string', 'max:255'],
            'nim'                 => ['nullable', 'string', 'max:100'],
            'program_studi'       => ['nullable', 'string', 'max:255'],
            'dosen_pembimbing'    => ['nullable', 'string', 'max:255'],
            'link_sk_kemendikbud' => ['nullable', 'url', 'max:255'],
            'link_sertifikat'     => ['nullable', 'url', 'max:255'],
            'keterangan'          => ['nullable', 'string'],
            'status'              => ['nullable', 'string'],
        ], [
            'nama_lomba.required'       => 'Nama Lomba / Kompetisi wajib diisi.',
            'capaian_prestasi.required' => 'Capaian Prestasi wajib dipilih.',
            'tahun.required'            => 'Tahun kegiatan wajib diisi.',
            'kode_pt.required'          => 'Kode PT wajib diisi.',
            'nama_pt.required'          => 'Nama Perguruan Tinggi wajib diisi.',
        ]);

        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            if (empty($validated['nama_mahasiswa'])) {
                $validated['nama_mahasiswa'] = $user->name;
            }
        }

        $validated['status'] = (auth()->check() && in_array(auth()->user()->role, ['superadmin', 'adminbkak']))
            ? ($request->input('status', 'Terverifikasi'))
            : 'Submitted';

        if (app(\App\Services\DuplicateGuardService::class)->findDuplicatePrestasiBelmawa(
            $validated['nama_lomba'],
            $validated['tahun'] ?? null,
            $validated['nim'] ?? null,
            $validated['nama_mahasiswa'] ?? null
        )) {
            $msg = 'Data Prestasi Belmawa untuk lomba, tahun, dan mahasiswa yang sama sudah terdaftar.';
            \RealRashid\SweetAlert\Facades\Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['nama_lomba' => $msg]);
        }

        PrestasiBelmawa::create($validated);

        return redirect()->route('prestasi-belmawa.index')
            ->with('success', 'Data Prestasi Belmawa berhasil ditambahkan.');
    }

    /**
     * Authorize student access
     */
    private function authorizeStudentAccess(PrestasiBelmawa $prestasiBelmawa): void
    {
        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $studentName = strtolower(trim($user->name));
            if (!str_contains(strtolower($prestasiBelmawa->nama_mahasiswa ?? ''), $studentName)) {
                abort(403, 'Akses tidak diizinkan. Anda hanya dapat melihat dan mengelola data prestasi Belmawa Anda sendiri.');
            }
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(PrestasiBelmawa $prestasiBelmawa)
    {
        $this->authorizeStudentAccess($prestasiBelmawa);
        return view('pages.prestasi-belmawa.show', compact('prestasiBelmawa'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PrestasiBelmawa $prestasiBelmawa)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($prestasiBelmawa);
        $options = $this->getFormOptions();
        return view('pages.prestasi-belmawa.edit', compact('options', 'prestasiBelmawa'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PrestasiBelmawa $prestasiBelmawa)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($prestasiBelmawa);

        $validated = $request->validate([
            'nama_lomba'          => ['required', 'string', 'max:255'],
            'kategori_lomba'      => ['nullable', 'string', 'max:255'],
            'tingkat'             => ['required', 'string'],
            'capaian_prestasi'    => ['required', 'string'],
            'tahun'               => ['required', 'digits:4', 'integer', 'min:2000', 'max:2099'],
            'kode_pt'             => ['required', 'string', 'max:50'],
            'nama_pt'             => ['required', 'string', 'max:255'],
            'nama_mahasiswa'      => ['nullable', 'string', 'max:255'],
            'nim'                 => ['nullable', 'string', 'max:100'],
            'program_studi'       => ['nullable', 'string', 'max:255'],
            'dosen_pembimbing'    => ['nullable', 'string', 'max:255'],
            'link_sk_kemendikbud' => ['nullable', 'url', 'max:255'],
            'link_sertifikat'     => ['nullable', 'url', 'max:255'],
            'keterangan'          => ['nullable', 'string'],
            'status'              => ['nullable', 'string'],
        ], [
            'nama_lomba.required'       => 'Nama Lomba / Kompetisi wajib diisi.',
            'capaian_prestasi.required' => 'Capaian Prestasi wajib dipilih.',
            'tahun.required'            => 'Tahun kegiatan wajib diisi.',
            'kode_pt.required'          => 'Kode PT wajib diisi.',
            'nama_pt.required'          => 'Nama Perguruan Tinggi wajib diisi.',
        ]);

        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $validated['nama_mahasiswa'] = $user->name;
        }

        if (app(\App\Services\DuplicateGuardService::class)->findDuplicatePrestasiBelmawa(
            $validated['nama_lomba'],
            $validated['tahun'] ?? null,
            $validated['nim'] ?? null,
            $validated['nama_mahasiswa'] ?? null,
            $prestasiBelmawa->id
        )) {
            $msg = 'Data Prestasi Belmawa untuk lomba, tahun, dan mahasiswa yang sama sudah terdaftar.';
            \RealRashid\SweetAlert\Facades\Alert::warning('Data Duplikat Terdeteksi!', $msg);
            return back()->withInput()->withErrors(['nama_lomba' => $msg]);
        }

        $prestasiBelmawa->update($validated);

        return redirect()->route('prestasi-belmawa.index')
            ->with('success', 'Data Prestasi Belmawa berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, PrestasiBelmawa $prestasiBelmawa)
    {
        $this->authorizeManageAccess();
        $this->authorizeStudentAccess($prestasiBelmawa);

        $prestasiBelmawa->delete();

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Data Prestasi Belmawa berhasil dihapus.']);
        }

        return redirect()->route('prestasi-belmawa.index')
            ->with('success', 'Data Prestasi Belmawa berhasil dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $this->authorizeManageAccess();

        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:prestasi_belmawas,id'],
        ]);

        $records = PrestasiBelmawa::whereIn('id', $validated['ids'])->get();
        $deletedCount = 0;

        foreach ($records as $record) {
            $this->authorizeStudentAccess($record);
            $record->delete();
            $deletedCount++;
        }

        $message = "Sebanyak {$deletedCount} data Prestasi Belmawa berhasil dihapus.";
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['success' => true, 'deleted_count' => $deletedCount, 'message' => $message]);
        }

        return redirect()->route('prestasi-belmawa.index')->with('success', $message);
    }
}
