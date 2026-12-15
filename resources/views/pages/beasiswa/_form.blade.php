@php
    $user = auth()->user();
    $isAdmin = $user && in_array($user->role, ['superadmin', 'adminbkak', 'staff']);
    $isMahasiswa = $user && $user->role === 'mahasiswa';
    $defaultNama = old('nama_mahasiswa', $beasiswa->nama_mahasiswa ?: ($isMahasiswa ? $user->name : ''));
    $defaultNim = old('nim', $beasiswa->nim ?: ($isMahasiswa ? $user->nim : ''));
    $defaultProdi = old('program_studi', $beasiswa->program_studi ?: ($isMahasiswa ? $user->program_studi : ''));
    $defaultFakultas = old('fakultas', $beasiswa->fakultas ?: ($isMahasiswa ? $user->fakultas : ''));
    $defaultHp = old('no_hp', $beasiswa->no_hp ?: ($isMahasiswa ? $user->no_hp : ''));
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label for="nama_mahasiswa" class="form-label fw-semibold">Nama Mahasiswa <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('nama_mahasiswa') is-invalid @enderror" id="nama_mahasiswa" name="nama_mahasiswa" value="{{ $defaultNama }}" required placeholder="Masukkan nama lengkap mahasiswa">
        @error('nama_mahasiswa')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="nim" class="form-label fw-semibold">NIM <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('nim') is-invalid @enderror" id="nim" name="nim" value="{{ $defaultNim }}" required placeholder="Contoh: 201055201001">
        @error('nim')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="program_studi" class="form-label fw-semibold">Program Studi <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('program_studi') is-invalid @enderror" id="program_studi" name="program_studi" value="{{ $defaultProdi }}" required placeholder="Contoh: S1 - Teknik Informatika">
        @error('program_studi')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="fakultas" class="form-label fw-semibold">Fakultas</label>
        <input type="text" class="form-control @error('fakultas') is-invalid @enderror" id="fakultas" name="fakultas" value="{{ $defaultFakultas }}" placeholder="Contoh: Fakultas Teknik">
        @error('fakultas')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label for="semester" class="form-label fw-semibold">Semester</label>
        <input type="text" class="form-control @error('semester') is-invalid @enderror" id="semester" name="semester" value="{{ old('semester', $beasiswa->semester) }}" placeholder="Contoh: 5">
        @error('semester')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-3">
        <label for="ipk" class="form-label fw-semibold">IPK Terakhir</label>
        <input type="number" step="0.01" min="0" max="4" class="form-control @error('ipk') is-invalid @enderror" id="ipk" name="ipk" value="{{ old('ipk', $beasiswa->ipk) }}" placeholder="3.75">
        @error('ipk')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="no_hp" class="form-label fw-semibold">No. HP / WhatsApp</label>
        <input type="text" class="form-control @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ $defaultHp }}" placeholder="08xxxxxxxxxx">
        @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="tahun" class="form-label fw-semibold">Tahun <span class="text-danger">*</span></label>
        <input type="number" min="2015" max="2050" class="form-control @error('tahun') is-invalid @enderror" id="tahun" name="tahun" value="{{ old('tahun', $beasiswa->tahun ?: date('Y')) }}" required>
        @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="periode" class="form-label fw-semibold">Periode / Semester Akademik</label>
        <input type="text" class="form-control @error('periode') is-invalid @enderror" id="periode" name="periode" value="{{ old('periode', $beasiswa->periode) }}" placeholder="Contoh: Ganjil 2026/2027">
        @error('periode')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label for="nominal" class="form-label fw-semibold">Nominal Bantuan (Rp)</label>
        <input type="number" min="0" class="form-control @error('nominal') is-invalid @enderror" id="nominal" name="nominal" value="{{ old('nominal', $beasiswa->nominal) }}" placeholder="Contoh: 2500000">
        @error('nominal')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="nomor_sk" class="form-label fw-semibold">Nomor SK / Surat Penetapan</label>
        <input type="text" class="form-control @error('nomor_sk') is-invalid @enderror" id="nomor_sk" name="nomor_sk" value="{{ old('nomor_sk', $beasiswa->nomor_sk) }}" placeholder="Opsional">
        @error('nomor_sk')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @if($isAdmin)
    <div class="col-md-6">
        <label for="status" class="form-label fw-semibold">Status</label>
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
            @foreach(['Penerima Aktif', 'Terverifikasi', 'Submitted', 'Ditolak'] as $st)
                <option value="{{ $st }}" {{ old('status', $beasiswa->status ?: 'Terverifikasi') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @endif

    <div class="col-md-6">
        <label for="file_berkas" class="form-label fw-semibold">Upload Berkas / SK / Bukti Beasiswa</label>
        <input type="file" class="form-control @error('file_berkas') is-invalid @enderror" id="file_berkas" name="file_berkas" data-max-size="10" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
        <div class="form-text small">Format: .pdf, .jpg, .jpeg, .png, .doc, .docx (Maks. 10 MB).</div>
        @if(!empty($beasiswa->file_berkas))
            <div class="small mt-1">
                <a href="{{ route('beasiswa.download', [$jenis, $beasiswa->id]) }}" target="_blank" class="text-primary">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i>Lihat berkas saat ini
                </a>
            </div>
        @endif
        @error('file_berkas')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="link_berkas" class="form-label fw-semibold">Atau Tautan Berkas (URL)</label>
        <input type="text" class="form-control @error('link_berkas') is-invalid @enderror" id="link_berkas" name="link_berkas" value="{{ old('link_berkas', $beasiswa->link_berkas) }}" placeholder="https://...">
        @error('link_berkas')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <label for="keterangan" class="form-label fw-semibold">Keterangan Tambahan</label>
        <textarea name="keterangan" id="keterangan" rows="3" class="form-control @error('keterangan') is-invalid @enderror" placeholder="Catatan tambahan (opsional)">{{ old('keterangan', $beasiswa->keterangan) }}</textarea>
        @error('keterangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
