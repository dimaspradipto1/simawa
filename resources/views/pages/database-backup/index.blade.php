@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Backup Database &amp; Storage</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Home</a></li>
            <li class="breadcrumb-item">Pengaturan</li>
            <li class="breadcrumb-item active">Backup Database &amp; Storage</li>
        </ol>
    </nav>
</div>

<section class="section">
    <style>
        .backup-icon {
            width: 48px;
            height: 48px;
        }
    </style>

    <div class="row g-4">
        <!-- Card Database -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0 backup-icon">
                            <i class="bi bi-server fs-4" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Ekspor &amp; Impor Database</h5>
                            <p class="text-muted mb-0 small">Unduh atau pulihkan struktur tabel dan data database aplikasi sebagai berkas SQL.</p>
                        </div>
                    </div>

                    <dl class="row mb-4">
                        <dt class="col-sm-4 text-muted">Koneksi</dt>
                        <dd class="col-sm-8"><span class="badge bg-light text-dark border">{{ strtoupper($databaseDriver) }}</span></dd>
                        <dt class="col-sm-4 text-muted">Database</dt>
                        <dd class="col-sm-8"><code class="text-danger fw-bold">{{ $databaseName ?: '-' }}</code></dd>
                        <dt class="col-sm-4 text-muted">Isi backup</dt>
                        <dd class="col-sm-8">Struktur dan data semua tabel MySQL</dd>
                    </dl>

                    @if($databaseDriver === 'mysql')
                        <div class="alert alert-info small mt-auto" role="alert">
                            <i class="bi bi-shield-lock-fill me-1" aria-hidden="true"></i>
                            Hanya administrator yang dapat mengunduh dan memulihkan database. Simpan berkas SQL di lokasi aman karena berisi seluruh data aplikasi.
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 pt-2">
                            <a href="{{ route('database-backup.export') }}" class="btn btn-success d-inline-flex align-items-center gap-2">
                                <i class="bi bi-download"></i>
                                Unduh Backup SQL
                            </a>
                            <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalImportDatabase">
                                <i class="bi bi-upload"></i>
                                Import / Pulihkan Database
                            </button>
                        </div>
                    @else
                        <div class="alert alert-warning mt-auto mb-0" role="alert">
                            Ekspor &amp; Impor SQL membutuhkan koneksi database MySQL. Koneksi aktif saat ini adalah
                            <strong>{{ strtoupper($databaseDriver) }}</strong>.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Card Storage -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-start gap-3 mb-4">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0 backup-icon">
                            <i class="bi bi-folder-symlink fs-4" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Backup &amp; Impor Storage Public</h5>
                            <p class="text-muted mb-0 small">Arsipkan atau pulihkan semua file pada folder <code>storage/app/public</code> ke dalam berkas ZIP.</p>
                        </div>
                    </div>

                    <div class="alert alert-warning small mt-auto" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1 text-warning"></i>
                        Backup storage memuat seluruh berkas lampiran, SK, dan dokumen publik aplikasi.
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 pt-2">
                        <a href="{{ route('database-backup.storage-public') }}" class="btn btn-success d-inline-flex align-items-center gap-2">
                            <i class="bi bi-download"></i>
                            Unduh Backup Storage ZIP
                        </a>
                        <button type="button" class="btn btn-outline-success d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalImportStorage">
                            <i class="bi bi-upload"></i>
                            Import / Pulihkan Storage
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Sinkronisasi Cloud Storage: Dropbox -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0 backup-icon">
                            <i class="bi bi-dropbox fs-4" aria-hidden="true"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <h5 class="fw-bold mb-1">Sinkronisasi Cloud Dropbox</h5>
                                @if(!empty($isDropboxActive))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Terhubung</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Belum Terhubung</span>
                                @endif
                            </div>
                            <p class="text-muted mb-0 small">Sinkronkan berkas prestasi dan SKP secara otomatis ke akun Dropbox sebagai penyimpanan cloud tambahan.</p>
                        </div>
                    </div>

                    <dl class="row mb-3 small">
                        <dt class="col-sm-4 text-muted">Folder Tujuan</dt>
                        <dd class="col-sm-8"><code>{{ $dropboxBaseFolder ?? '/SIMAWA' }}</code></dd>
                        @if(!empty($dropboxAccount))
                            <dt class="col-sm-4 text-muted">Akun Terhubung</dt>
                            <dd class="col-sm-8 fw-semibold text-dark">{{ $dropboxAccount['name'] ?? '-' }} ({{ $dropboxAccount['email'] ?? '-' }})</dd>
                        @endif
                    </dl>

                    @if(!empty($dropboxLastError))
                        <div class="alert alert-danger small py-2 mb-3">
                            <strong>Error Terakhir:</strong> {{ $dropboxLastError }}
                        </div>
                    @endif

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-auto pt-2">
                        <a href="{{ route('dropbox.connect') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                            <i class="bi bi-dropbox"></i>
                            {{ !empty($isDropboxActive) ? 'Otorisasi Ulang Dropbox' : 'Hubungkan Dropbox' }}
                        </a>
                        @if(!empty($isDropboxActive))
                            <form action="{{ route('dropbox.test-upload') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-info d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-check2-circle"></i>
                                    Test Upload
                                </button>
                            </form>
                            <form action="{{ route('dropbox.sync-local') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    Sinkronkan Berkas Lokal
                                </button>
                            </form>
                            <form action="{{ route('dropbox.disconnect') }}" method="POST" class="d-inline" onsubmit="return confirm('Putuskan koneksi Dropbox dari SIMAWA?')">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-x-circle"></i>
                                    Putuskan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Sinkronisasi Cloud Storage: Google Drive -->
        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4 d-flex flex-column">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center flex-shrink-0 backup-icon">
                            <i class="bi bi-google fs-4" aria-hidden="true"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                <h5 class="fw-bold mb-1">Sinkronisasi Cloud Google Drive</h5>
                                @if(!empty($isDriveActive))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Terhubung</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Perlu Otorisasi</span>
                                @endif
                            </div>
                            <p class="text-muted mb-0 small">Penyimpanan utama berkas sertifikat, LPJ, KTM, dan dokumen prestasi pada Google Drive.</p>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 mt-auto pt-2">
                        <a href="{{ route('google-drive.auth') }}" class="btn btn-success d-inline-flex align-items-center gap-2">
                            <i class="bi bi-google"></i>
                            {{ !empty($isDriveActive) ? 'Otorisasi Ulang Google Drive' : 'Hubungkan Google Drive' }}
                        </a>
                        @if(!empty($isDriveActive))
                            <form action="{{ route('google-drive.sync-local') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-outline-success d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-cloud-arrow-up"></i>
                                    Sinkronkan Berkas Lokal
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Import Database -->
<div class="modal fade" id="modalImportDatabase" tabindex="-1" aria-labelledby="modalImportDatabaseLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="modalImportDatabaseLabel">
                    <i class="bi bi-database-up me-2"></i> Import / Pulihkan Database
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('database-backup.import') }}" method="POST" enctype="multipart/form-data" id="formImportDatabase">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-warning d-flex align-items-start gap-2 mb-3" role="alert">
                        <i class="bi bi-exclamation-triangle-fill fs-5 text-warning flex-shrink-0 mt-1"></i>
                        <div class="small">
                            <strong>Perhatian:</strong> Mengimpor database akan memulihkan data sistem sesuai dengan berkas SQL yang diunggah. Pastikan Anda telah mengunduh cadangan (backup) database saat ini terlebih dahulu!
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark mb-1">Pilih Berkas Backup SQL (.sql)</label>
                        <input type="file" name="file_sql" class="form-control" accept=".sql" required>
                        <div class="form-text small">Unggah berkas backup SQL resmi dari SIMAWA atau MySQL dump.</div>
                    </div>

                    <div class="p-3 bg-light rounded border mb-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="wipe_before_import" value="1" id="wipeBeforeImport" checked>
                            <label class="form-check-label fw-semibold text-dark" for="wipeBeforeImport">
                                Sinkronkan Total (Bersihkan tabel lama sebelum impor)
                            </label>
                        </div>
                        <div class="text-muted small mt-1 ms-4">
                            Data lama akan dibersihkan terlebih dahulu sehingga seluruh sistem 100% sinkron dan identik dengan data pada berkas backup yang baru.
                        </div>
                    </div>

                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="confirmDbRestore" required>
                        <label class="form-check-label small text-secondary" for="confirmDbRestore">
                            Saya yakin dan menyetujui pemulihan database dengan data baru dari berkas ini.
                        </label>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold" id="btnSubmitDbImport">
                        <i class="bi bi-upload me-1"></i> Mulai Impor Database
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import Storage -->
<div class="modal fade" id="modalImportStorage" tabindex="-1" aria-labelledby="modalImportStorageLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="modalImportStorageLabel">
                    <i class="bi bi-folder-symlink me-2"></i> Import / Pulihkan Storage Public
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('database-backup.storage-public.import') }}" method="POST" enctype="multipart/form-data" id="formImportStorage">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-info d-flex align-items-start gap-2 mb-3" role="alert">
                        <i class="bi bi-info-circle-fill fs-5 text-primary flex-shrink-0 mt-1"></i>
                        <div class="small">
                            Berkas ZIP akan diekstrak langsung ke folder <code>storage/app/public</code>. Berkas dokumen/lampiran yang ada akan disesuaikan dan ditimpa dengan berkas terbaru dari arsip ZIP.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark mb-1">Pilih Berkas Backup Storage (.zip)</label>
                        <input type="file" name="file_zip" class="form-control" accept=".zip" required>
                        <div class="form-text small">Unggah berkas ZIP cadangan storage public.</div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold text-white" id="btnSubmitStorageImport">
                        <i class="bi bi-upload me-1"></i> Ekstrak &amp; Pulihkan Storage
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formDb = document.getElementById('formImportDatabase');
    if (formDb) {
        formDb.addEventListener('submit', function (e) {
            const btn = document.getElementById('btnSubmitDbImport');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Memproses Pemulihan...';
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Memulihkan Database...',
                    text: 'Mohon tunggu, proses sedang menyinkronkan data database baru.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }
        });
    }

    const formStorage = document.getElementById('formImportStorage');
    if (formStorage) {
        formStorage.addEventListener('submit', function (e) {
            const btn = document.getElementById('btnSubmitStorageImport');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Mengekstrak Berkas...';
            }
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Mengekstrak Storage...',
                    text: 'Mohon tunggu, berkas arsip sedang diekstrak dan disinkronkan.',
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }
        });
    }
});
</script>
@endpush

