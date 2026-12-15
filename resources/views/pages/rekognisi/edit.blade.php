@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Rekognisi</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('rekognisi.index') }}">Rekognisi</a></li>
            <li class="breadcrumb-item active">Edit Rekognisi</li>
        </ol>
    </nav>
</div><!-- End Page Title -->

<section class="section">
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h6 class="fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i> Terdapat kesalahan input data:</h6>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form action="{{ route('rekognisi.update', $rekognisi->id) }}" method="POST">
        @csrf
        @method('PUT')

        <!-- Card 1: Data Rekognisi -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="p-2 rounded-circle bg-primary-subtle text-primary me-3">
                        <i class="bi bi-award fs-4"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Data Rekognisi</h5>
                        <small class="text-muted">Informasi rekognisi, mitra penyelenggara, dan dokumen bukti.</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="level" class="form-label fw-medium">Level<span class="text-danger">*</span></label>
                        <select class="form-select @error('level') is-invalid @enderror" id="level" name="level" required>
                            <option value="" disabled {{ old('level', $rekognisi->level) ? '' : 'selected' }}>Pilih Level</option>
                            @foreach($options['levels'] as $key => $label)
                                <option value="{{ $key }}" {{ old('level', $rekognisi->level) == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="nama_rekognisi" class="form-label fw-medium">Nama Rekognisi<span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-box"></i></span>
                            <input type="text" class="form-control @error('nama_rekognisi') is-invalid @enderror" id="nama_rekognisi" name="nama_rekognisi" value="{{ old('nama_rekognisi', $rekognisi->nama_rekognisi) }}" placeholder="Nama Rekognisi" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="jenis" class="form-label fw-medium">Jenis<span class="text-danger">*</span></label>
                        <select class="form-select @error('jenis') is-invalid @enderror" id="jenis" name="jenis" required>
                            <option value="" disabled {{ old('jenis', $rekognisi->jenis) ? '' : 'selected' }}>Pilih Jenis</option>
                            @foreach($options['jenises'] as $key => $label)
                                <option value="{{ $key }}" {{ old('jenis', $rekognisi->jenis) == $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="nama_penyelenggara" class="form-label fw-medium">Nama Penyelenggara/Mitra<span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-building"></i></span>
                            <input type="text" class="form-control @error('nama_penyelenggara') is-invalid @enderror" id="nama_penyelenggara" name="nama_penyelenggara" value="{{ old('nama_penyelenggara', $rekognisi->nama_penyelenggara) }}" placeholder="Penyelenggara/Mitra" required>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="url_rekognisi" class="form-label fw-medium">URL Rekognisi<span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-link-45deg"></i></span>
                            <input type="url" class="form-control @error('url_rekognisi') is-invalid @enderror" id="url_rekognisi" name="url_rekognisi" value="{{ old('url_rekognisi', $rekognisi->url_rekognisi) }}" placeholder="URL Rekognisi">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="link_dokumen_sertifikat" class="form-label fw-medium">Link Dokumen Sertifikat<span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-link-45deg"></i></span>
                            <input type="url" class="form-control @error('link_dokumen_sertifikat') is-invalid @enderror" id="link_dokumen_sertifikat" name="link_dokumen_sertifikat" value="{{ old('link_dokumen_sertifikat', $rekognisi->link_dokumen_sertifikat) }}" placeholder="URL Sertifikat">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="tanggal_sertifikat" class="form-label fw-medium">Tanggal Sertifikat<span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-calendar-event"></i></span>
                            <input type="date" class="form-control @error('tanggal_sertifikat') is-invalid @enderror" id="tanggal_sertifikat" name="tanggal_sertifikat" value="{{ old('tanggal_sertifikat', $rekognisi->tanggal_sertifikat ? $rekognisi->tanggal_sertifikat->format('Y-m-d') : '') }}">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="link_foto_kegiatan" class="form-label fw-medium">Link Foto Kegiatan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-link-45deg"></i></span>
                            <input type="url" class="form-control @error('link_foto_kegiatan') is-invalid @enderror" id="link_foto_kegiatan" name="link_foto_kegiatan" value="{{ old('link_foto_kegiatan', $rekognisi->link_foto_kegiatan) }}" placeholder="URL Foto Kegiatan">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="link_dokumen_undangan" class="form-label fw-medium">Link Dokumen/Undangan/Bukti Lain</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-link-45deg"></i></span>
                            <input type="url" class="form-control @error('link_dokumen_undangan') is-invalid @enderror" id="link_dokumen_undangan" name="link_dokumen_undangan" value="{{ old('link_dokumen_undangan', $rekognisi->link_dokumen_undangan) }}" placeholder="URL Dokumen">
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="keterangan" class="form-label fw-medium">Keterangan</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-secondary"><i class="bi bi-card-text"></i></span>
                            <input type="text" class="form-control @error('keterangan') is-invalid @enderror" id="keterangan" name="keterangan" value="{{ old('keterangan', $rekognisi->keterangan) }}" placeholder="Keterangan tambahan">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Data Mahasiswa -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center">
                        <div class="p-2 rounded-circle bg-primary-subtle text-primary me-3">
                            <i class="bi bi-person fs-4"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Data Mahasiswa</h5>
                            <small class="text-muted">Minimal satu mahasiswa wajib diisi sebelum data dapat disimpan.</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btn-add-mahasiswa">
                        <i class="bi bi-plus-lg me-1"></i> Tambah
                    </button>
                </div>

                <div id="container-mahasiswa">
                    @php
                        $mahasiswaList = old('data_mahasiswa', $rekognisi->data_mahasiswa ?? [['nim' => '', 'nama' => '']]);
                        if (empty($mahasiswaList)) {
                            $mahasiswaList = [['nim' => '', 'nama' => '']];
                        }
                    @endphp

                    @foreach($mahasiswaList as $index => $mhs)
                        <div class="row g-3 align-items-end mb-2 row-mahasiswa">
                            <div class="col-md-5">
                                <label class="form-label small fw-medium text-secondary mb-1">NIM <span class="text-danger">*</span></label>
                                <input type="text" name="data_mahasiswa[{{ $index }}][nim]" class="form-control form-control-sm" placeholder="NIM" value="{{ $mhs['nim'] ?? '' }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-medium text-secondary mb-1">Nama Mahasiswa <span class="text-danger">*</span></label>
                                <input type="text" name="data_mahasiswa[{{ $index }}][nama]" class="form-control form-control-sm" placeholder="Nama Mahasiswa" value="{{ $mhs['nama'] ?? '' }}">
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" style="padding: 4px 10px;">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Card 3: Data Dosen Pendamping -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center">
                        <div class="p-2 rounded-circle bg-primary-subtle text-primary me-3">
                            <i class="bi bi-person-badge fs-4"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Data Dosen Pendamping</h5>
                            <small class="text-muted">Isi dosen pendamping beserta tautan surat tugasnya.</small>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btn-add-dosen">
                        <i class="bi bi-plus-lg me-1"></i> Tambah
                    </button>
                </div>

                <div id="container-dosen">
                    @php
                        $dosenList = old('data_dosen', $rekognisi->data_dosen ?? [['nidn' => '', 'nama' => '', 'url_surat' => '']]);
                        if (empty($dosenList)) {
                            $dosenList = [['nidn' => '', 'nama' => '', 'url_surat' => '']];
                        }
                    @endphp

                    @foreach($dosenList as $index => $dsn)
                        <div class="row g-3 align-items-end mb-2 row-dosen">
                            <div class="col-md-3">
                                <label class="form-label small fw-medium text-secondary mb-1">NIDN/NUPTK</label>
                                <input type="text" name="data_dosen[{{ $index }}][nidn]" class="form-control form-control-sm" placeholder="NIDN/NUPTK" value="{{ $dsn['nidn'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-medium text-secondary mb-1">Nama Dosen</label>
                                <input type="text" name="data_dosen[{{ $index }}][nama]" class="form-control form-control-sm" placeholder="Nama Dosen" value="{{ $dsn['nama'] ?? '' }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-medium text-secondary mb-1">URL Surat Tugas</label>
                                <input type="text" name="data_dosen[{{ $index }}][url_surat]" class="form-control form-control-sm" placeholder="URL Surat Tugas" value="{{ $dsn['url_surat'] ?? '' }}">
                            </div>
                            <div class="col-md-1 text-end">
                                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" style="padding: 4px 10px;">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Action Footer -->
        <div class="d-flex justify-content-between align-items-center mb-5">
            <a href="{{ route('rekognisi.index') }}" class="btn btn-light border px-4 shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Kembali
            </a>
            <button type="submit" class="btn btn-dark px-4 shadow-sm" style="background-color: #0f172a; border-color: #0f172a;">
                <i class="bi bi-save me-1"></i> Perbarui Data
            </button>
        </div>
    </form>
</section>

<!-- Dynamic Rows JS -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    let mhsIndex = {{ count($mahasiswaList) }};
    let dsnIndex = {{ count($dosenList) }};

    // Add Mahasiswa Row
    document.getElementById('btn-add-mahasiswa').addEventListener('click', function () {
        const container = document.getElementById('container-mahasiswa');
        const row = document.createElement('div');
        row.className = 'row g-3 align-items-end mb-2 row-mahasiswa';
        row.innerHTML = `
            <div class="col-md-5">
                <label class="form-label small fw-medium text-secondary mb-1">NIM <span class="text-danger">*</span></label>
                <input type="text" name="data_mahasiswa[${mhsIndex}][nim]" class="form-control form-control-sm" placeholder="NIM">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-medium text-secondary mb-1">Nama Mahasiswa <span class="text-danger">*</span></label>
                <input type="text" name="data_mahasiswa[${mhsIndex}][nama]" class="form-control form-control-sm" placeholder="Nama Mahasiswa">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" style="padding: 4px 10px;">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(row);
        mhsIndex++;
    });

    // Add Dosen Row
    document.getElementById('btn-add-dosen').addEventListener('click', function () {
        const container = document.getElementById('container-dosen');
        const row = document.createElement('div');
        row.className = 'row g-3 align-items-end mb-2 row-dosen';
        row.innerHTML = `
            <div class="col-md-3">
                <label class="form-label small fw-medium text-secondary mb-1">NIDN/NUPTK</label>
                <input type="text" name="data_dosen[${dsnIndex}][nidn]" class="form-control form-control-sm" placeholder="NIDN/NUPTK">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium text-secondary mb-1">Nama Dosen</label>
                <input type="text" name="data_dosen[${dsnIndex}][nama]" class="form-control form-control-sm" placeholder="Nama Dosen">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium text-secondary mb-1">URL Surat Tugas</label>
                <input type="text" name="data_dosen[${dsnIndex}][url_surat]" class="form-control form-control-sm" placeholder="URL Surat Tugas">
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" style="padding: 4px 10px;">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        container.appendChild(row);
        dsnIndex++;
    });

    // Delegate Remove Row
    document.addEventListener('click', function (e) {
        if (e.target.closest('.btn-remove-row')) {
            const row = e.target.closest('.row-mahasiswa') || e.target.closest('.row-dosen');
            if (row) {
                row.remove();
            }
        }
    });
});
</script>
@endsection
