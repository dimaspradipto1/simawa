@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Detail {{ $jenisLabel }}</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('beasiswa.index', ['jenis' => $jenis]) }}">{{ $jenisLabel }}</a></li>
            <li class="breadcrumb-item active">Detail</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title fw-bold text-dark m-0 p-0">{{ $beasiswa->nama_mahasiswa }}</h5>
                <span class="badge bg-success px-3 py-2">{{ $beasiswa->status }}</span>
            </div>

            <dl class="row mb-0">
                <dt class="col-sm-3 text-muted">Jenis Beasiswa</dt>
                <dd class="col-sm-9 fw-semibold">{{ $jenisLabel }}</dd>

                <dt class="col-sm-3 text-muted">NIM</dt>
                <dd class="col-sm-9 font-monospace">{{ $beasiswa->nim }}</dd>

                <dt class="col-sm-3 text-muted">Program Studi / Fakultas</dt>
                <dd class="col-sm-9">{{ $beasiswa->program_studi ?: '-' }} {{ $beasiswa->fakultas ? '— ' . $beasiswa->fakultas : '' }}</dd>

                <dt class="col-sm-3 text-muted">Semester / IPK</dt>
                <dd class="col-sm-9">{{ $beasiswa->semester ? 'Semester ' . $beasiswa->semester : '-' }} / IPK: {{ $beasiswa->ipk !== null ? number_format((float) $beasiswa->ipk, 2) : '-' }}</dd>

                <dt class="col-sm-3 text-muted">No. HP / WhatsApp</dt>
                <dd class="col-sm-9">{{ $beasiswa->no_hp ?: '-' }}</dd>

                <dt class="col-sm-3 text-muted">Tahun / Periode</dt>
                <dd class="col-sm-9">{{ $beasiswa->tahun }} {{ $beasiswa->periode ? '(' . $beasiswa->periode . ')' : '' }}</dd>

                <dt class="col-sm-3 text-muted">Nominal Bantuan</dt>
                <dd class="col-sm-9 fw-semibold text-success">{{ $beasiswa->nominal ? 'Rp ' . number_format((int) $beasiswa->nominal, 0, ',', '.') : '-' }}</dd>

                <dt class="col-sm-3 text-muted">Nomor SK</dt>
                <dd class="col-sm-9">{{ $beasiswa->nomor_sk ?: '-' }}</dd>

                <dt class="col-sm-3 text-muted">Berkas / Bukti</dt>
                <dd class="col-sm-9">
                    @if($beasiswa->file_berkas || $beasiswa->link_berkas)
                        <a href="{{ route('beasiswa.download', [$jenis, $beasiswa->id]) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i>Lihat / Unduh Berkas
                        </a>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </dd>

                <dt class="col-sm-3 text-muted">Keterangan</dt>
                <dd class="col-sm-9">{{ $beasiswa->keterangan ?: '-' }}</dd>
            </dl>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('beasiswa.index', ['jenis' => $jenis]) }}" class="btn btn-light border px-4">Kembali</a>
                @if(!in_array(auth()->user()->role, ['kabid', 'pimpinan', 'wadek1']))
                    <a href="{{ route('beasiswa.edit', [$jenis, $beasiswa->id]) }}" class="btn btn-primary px-4">
                        <i class="bi bi-pencil-square me-1"></i>Edit Data
                    </a>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
