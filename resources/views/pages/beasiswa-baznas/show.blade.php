@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Detail Calon Beasiswa BAZNAS</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('beasiswa-baznas.index') }}">Beasiswa BAZNAS</a></li>
            <li class="breadcrumb-item active">Detail</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="card-title fw-bold text-dark m-0 p-0">{{ $beasiswaBaznas->nama }}</h5>
                    <small class="text-muted font-monospace">NPM: {{ $beasiswaBaznas->npm }}</small>
                </div>
                <span class="badge bg-success px-3 py-2">{{ $beasiswaBaznas->status }}</span>
            </div>

            <dl class="row mb-0">
                <dt class="col-sm-3 text-muted">Jurusan / Program Studi</dt>
                <dd class="col-sm-9 fw-medium">{{ $beasiswaBaznas->jurusan }}</dd>

                <dt class="col-sm-3 text-muted">Pekerjaan Orang Tua</dt>
                <dd class="col-sm-9">{{ $beasiswaBaznas->pekerjaan_orang_tua }}</dd>

                <dt class="col-sm-3 text-muted">Tahun Pendaftaran</dt>
                <dd class="col-sm-9">{{ $beasiswaBaznas->tahun }}</dd>

                <dt class="col-sm-3 text-muted">Pernyataan Kesiapan</dt>
                <dd class="col-sm-9">
                    <span class="badge {{ $beasiswaBaznas->pernyataan_siap === 'Ya Siap Mengikuti' ? 'bg-success' : 'bg-danger' }}">
                        {{ $beasiswaBaznas->pernyataan_siap }}
                    </span>
                </dd>

                <dt class="col-sm-3 text-muted">Saran / Tanggapan</dt>
                <dd class="col-sm-9">{{ $beasiswaBaznas->saran_tanggapan ?: '-' }}</dd>
            </dl>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h5 class="card-title fw-bold text-dark pt-0 mb-3">
                <i class="bi bi-folder2-open me-1 text-primary"></i> Berkas Persyaratan Terunggah
            </h5>

            <div class="row g-3">
                @foreach(\App\Models\BeasiswaBaznas::FILE_FIELDS as $field => $meta)
                    @php $files = is_array($beasiswaBaznas->{$field}) ? $beasiswaBaznas->{$field} : []; @endphp
                    <div class="col-md-6">
                        <div class="p-3 border rounded-3 h-100 bg-light-subtle">
                            <div class="fw-semibold text-dark small mb-2">{{ $meta['label'] }}</div>
                            @if(empty($files))
                                <span class="text-muted small fst-italic">Tidak ada berkas diunggah.</span>
                            @else
                                <ul class="list-unstyled mb-0 small d-flex flex-column gap-2">
                                    @foreach($files as $idx => $f)
                                        <li class="d-flex align-items-center justify-content-between bg-white border rounded px-2 py-1 gap-2">
                                            <span class="text-truncate" title="{{ $f['original'] ?? $f['name'] ?? '' }}">
                                                <i class="bi bi-file-earmark-check text-success me-1"></i>
                                                {{ $f['original'] ?? $f['name'] ?? 'Berkas #' . ($idx + 1) }}
                                            </span>
                                            <div class="d-flex gap-1 flex-shrink-0">
                                                <a href="{{ route('beasiswa-baznas.download', [$beasiswaBaznas->id, $field, $idx]) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" title="Unduh Berkas">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                                @if(!empty($f['dropbox_url']))
                                                    <a href="{{ $f['dropbox_url'] }}" target="_blank" class="btn btn-sm btn-outline-info py-0 px-2" title="Buka di Dropbox">
                                                        <i class="bi bi-dropbox"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('beasiswa-baznas.index') }}" class="btn btn-light border px-4">Kembali</a>
                @if(!in_array(auth()->user()->role, ['kabid', 'pimpinan', 'wadek1']))
                    <a href="{{ route('beasiswa-baznas.edit', $beasiswaBaznas->id) }}" class="btn btn-primary px-4">
                        <i class="bi bi-pencil-square me-1"></i>Edit Data
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
