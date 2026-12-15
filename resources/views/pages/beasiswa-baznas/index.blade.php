@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Beasiswa BAZNAS</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
            <li class="breadcrumb-item">Beasiswa</li>
            <li class="breadcrumb-item active">Beasiswa BAZNAS</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="row">
        <div class="col-12">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="card-title fw-bold m-0 p-0 text-dark">Data Calon Beasiswa BAZNAS</h5>
                            <small class="text-muted">Kelola pendaftaran, berkas persyaratan (multi-file), dan verifikasi Calon Beasiswa BAZNAS UIS.</small>
                        </div>
                        @if(!in_array(auth()->user()->role, ['kabid', 'pimpinan', 'wadek1']))
                            <a href="{{ route('beasiswa-baznas.create') }}"
                               class="btn btn-dark btn-sm px-3 rounded-2 shadow-sm d-inline-flex align-items-center"
                               style="height: 38px; background-color: #0f172a; border-color: #0f172a;">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Data
                            </a>
                        @endif
                    </div>

                    @if(!in_array(auth()->user()->role, ['kabid', 'pimpinan', 'wadek1']))
                        <x-bulk-delete-bar table-id="beasiswa-baznas-table" :delete-url="route('beasiswa-baznas.bulk-destroy')" label="data Beasiswa BAZNAS" />
                    @endif

                    <div class="table-responsive">
                        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100', 'style' => 'width:100%; overflow-x: auto']) }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
    @if (app()->environment('production'))
        {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
    @else
        {!! $dataTable->scripts() !!}
    @endif
    <script>
        $(document).on('click', '.btn-delete', function(e) {
            e.preventDefault();
            const form = $(this).closest('form');
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Data Calon Beasiswa BAZNAS beserta seluruh berkasnya akan dihapus permanen!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    </script>
@endpush
