@php
    $user = auth()->user();
    $isEdit = isset($beasiswaBaznas) && $beasiswaBaznas->exists;
    $isAdmin = $user && in_array($user->role, ['superadmin', 'adminbkak', 'staff']);
    $isMahasiswa = $user && $user->role === 'mahasiswa';

    $defaultNama = old('nama', $beasiswaBaznas->nama ?: ($isMahasiswa ? $user->name : ''));
    $defaultNpm = old('npm', $beasiswaBaznas->npm ?: ($isMahasiswa ? $user->nim : ''));
    $defaultJurusan = old('jurusan', $beasiswaBaznas->jurusan ?: ($isMahasiswa ? $user->program_studi : ''));
    $defaultPekerjaan = old('pekerjaan_orang_tua', $beasiswaBaznas->pekerjaan_orang_tua ?? '');
    $defaultTahun = old('tahun', $beasiswaBaznas->tahun ?: date('Y'));
    $defaultSaran = old('saran_tanggapan', $beasiswaBaznas->saran_tanggapan ?? '');
    $defaultStatus = old('status', $beasiswaBaznas->status ?: 'Terverifikasi');

    $uploadConfigs = [
        [
            'field'    => 'dokumen_pendukung_utama',
            'title'    => 'Dokumen Pendukung Dalam PDF (KTP, KK, Surat Aktif Kuliah, SKTM, Bukti Pembayaran UKT Terakhir)',
            'required' => !$isEdit,
            'accept'   => '.pdf,application/pdf',
            'hint'     => 'Multi-file PDF. Maks. 10 MB per file.',
            'icon'     => 'bi-file-earmark-pdf text-danger',
        ],
        [
            'field'    => 'dokumen_transkrip_foto',
            'title'    => 'Dokumen Pendukung Dalam PDF (Transkrip Nilai dan Pas Foto 4x6)',
            'required' => false,
            'accept'   => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
            'hint'     => 'Multi-file PDF, JPG, JPEG, PNG. Maks. 10 MB per file.',
            'icon'     => 'bi-file-earmark-person text-primary',
        ],
        [
            'field'    => 'dokumen_foto_rumah',
            'title'    => 'Dokumen Pendukung Foto Rumah Dalam PDF (Depan Rumah, Ruang Tengah, Ruang Tamu, Kamar, Dapur)',
            'required' => !$isEdit,
            'accept'   => '.pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png',
            'hint'     => 'Multi-file PDF, JPG, JPEG, PNG. Maks. 10 MB per file.',
            'icon'     => 'bi-house-door text-success',
        ],
        [
            'field'    => 'video_kondisi_rumah',
            'title'    => 'Video Kondisi Rumah (Depan Rumah, Ruang Tengah, Ruang Tamu, Kamar, Dapur)',
            'required' => !$isEdit,
            'accept'   => '.mp4,.mov,.avi,.mkv,.webm,.3gp,video/*',
            'hint'     => 'Multi-file MP4, MOV, AVI, MKV, WEBM. Maks. 10 MB per file.',
            'icon'     => 'bi-camera-video text-warning',
        ],
    ];
@endphp

<div class="row g-3">
    <!-- Bagian 1: Identitas Calon Penerima (2 Kolom Kiri - Kanan) -->
    <div class="col-12">
        <h6 class="fw-bold text-dark border-bottom pb-2 mb-1">
            <i class="bi bi-person-vcard me-1 text-primary"></i> Identitas Calon Penerima Beasiswa
        </h6>
    </div>

    <div class="col-md-6">
        <label for="nama" class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ $defaultNama }}" required placeholder="Masukkan nama lengkap">
        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="npm" class="form-label fw-semibold">NPM <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('npm') is-invalid @enderror" id="npm" name="npm" value="{{ $defaultNpm }}" required placeholder="Contoh: 201055201001">
        @error('npm')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="jurusan" class="form-label fw-semibold">Jurusan / Program Studi <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('jurusan') is-invalid @enderror" id="jurusan" name="jurusan" value="{{ $defaultJurusan }}" required placeholder="Contoh: S1 - Teknik Informatika">
        @error('jurusan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="pekerjaan_orang_tua" class="form-label fw-semibold">Pekerjaan Orang Tua <span class="text-danger">*</span></label>
        <input type="text" class="form-control @error('pekerjaan_orang_tua') is-invalid @enderror" id="pekerjaan_orang_tua" name="pekerjaan_orang_tua" value="{{ $defaultPekerjaan }}" required placeholder="Contoh: Buruh Harian / Wiraswasta / Petani">
        @error('pekerjaan_orang_tua')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="tahun" class="form-label fw-semibold">Tahun Pendaftaran <span class="text-danger">*</span></label>
        <input type="number" min="2020" max="2050" class="form-control @error('tahun') is-invalid @enderror" id="tahun" name="tahun" value="{{ $defaultTahun }}" required>
        @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    @if($isAdmin)
    <div class="col-md-6">
        <label for="status" class="form-label fw-semibold">Status Verifikasi</label>
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
            @foreach(['Submitted', 'Terverifikasi', 'Penerima Aktif', 'Ditolak'] as $st)
                <option value="{{ $st }}" {{ $defaultStatus === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @endif

    <!-- Bagian 2: Upload Multi-File Dokumen Pendukung (2 Kolom Kiri - Kanan) -->
    <div class="col-12 mt-4">
        <h6 class="fw-bold text-dark border-bottom pb-2 mb-1">
            <i class="bi bi-cloud-arrow-up me-1 text-success"></i> Dokumen Pendukung &amp; Video (Multi-File — Otomatis Sinkron ke Dropbox)
        </h6>
    </div>

    @foreach($uploadConfigs as $cfg)
        @php
            $field = $cfg['field'];
            $existingList = $isEdit && is_array($beasiswaBaznas->{$field}) ? $beasiswaBaznas->{$field} : [];
            $hasFieldError = $errors->has($field) || $errors->has($field . '.*');
        @endphp
        <div class="col-md-6">
            <div class="p-3 rounded-3 border bg-light-subtle h-100 d-flex flex-column {{ $hasFieldError ? 'border-danger' : '' }}">
                <label for="{{ $field }}" class="form-label fw-semibold text-dark small mb-2">
                    <i class="bi {{ $cfg['icon'] }} me-1"></i>
                    {{ $cfg['title'] }}
                    @if($cfg['required']) <span class="text-danger">*</span> @endif
                </label>

                <input type="file"
                       class="form-control form-control-sm baznas-multifile mt-auto @if($hasFieldError) is-invalid @endif"
                       id="{{ $field }}"
                       name="{{ $field }}[]"
                       multiple
                       data-max-size="10"
                       data-preview-list="#preview-{{ $field }}"
                       accept="{{ $cfg['accept'] }}"
                       @if($cfg['required']) required @endif>

                <div class="form-text small">{{ $cfg['hint'] }}</div>

                @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @error($field . '.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror

                <!-- Live Preview of Newly Selected Files -->
                <ul id="preview-{{ $field }}" class="list-unstyled small mt-2 mb-0 d-none"></ul>

                <!-- Existing Uploaded Files (Edit Mode) -->
                @if(!empty($existingList))
                    <div class="mt-2 pt-2 border-top">
                        <div class="small fw-semibold text-secondary mb-1">Berkas terunggah ({{ count($existingList) }}):</div>
                        <div class="d-flex flex-column gap-1">
                            @foreach($existingList as $idx => $f)
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white border rounded px-2 py-1 small">
                                    <a href="{{ route('beasiswa-baznas.download', [$beasiswaBaznas->id, $field, $idx]) }}" target="_blank" class="text-decoration-none text-primary text-truncate" style="max-width: 65%;">
                                        <i class="bi bi-paperclip me-1"></i>{{ $f['original'] ?? $f['name'] ?? 'Berkas #' . ($idx + 1) }}
                                    </a>
                                    <div class="form-check form-check-inline mb-0">
                                        <input class="form-check-input" type="checkbox" name="remove_{{ $field }}[]" value="{{ $idx }}" id="rm_{{ $field }}_{{ $idx }}">
                                        <label class="form-check-label text-danger small" for="rm_{{ $field }}_{{ $idx }}">Hapus</label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    <!-- Bagian 3: Saran / Tanggapan -->
    <div class="col-12 mt-4">
        <h6 class="fw-bold text-dark border-bottom pb-2 mb-1">
            <i class="bi bi-chat-square-text me-1 text-info"></i> Saran / Tanggapan
        </h6>
    </div>

    <div class="col-12">
        <label for="saran_tanggapan" class="form-label fw-semibold">Saran / Tanggapan</label>
        <textarea name="saran_tanggapan" id="saran_tanggapan" rows="4" class="form-control @error('saran_tanggapan') is-invalid @enderror" placeholder="Tuliskan saran atau tanggapan Anda (opsional)">{{ $defaultSaran }}</textarea>
        @error('saran_tanggapan')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.baznas-multifile').forEach(function (input) {
        input.addEventListener('change', function () {
            const listEl = document.querySelector(input.dataset.previewList);
            if (!listEl) return;

            listEl.innerHTML = '';
            const files = input.files;
            if (!files || files.length === 0) {
                listEl.classList.add('d-none');
                return;
            }

            listEl.classList.remove('d-none');
            Array.from(files).forEach(function (file) {
                const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
                const li = document.createElement('li');
                li.className = 'text-success mb-1';
                li.innerHTML = '<i class="bi bi-check-circle me-1"></i>' +
                    $('<div>').text(file.name).html() +
                    ' <span class="text-muted">(' + sizeMB + ' MB)</span>';
                listEl.appendChild(li);
            });
        });
    });
});
</script>
@endpush
