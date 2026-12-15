@extends('layouts.dashboard.template')

@section('content')
<div class="pagetitle">
    <h1>Edit Data Calon Beasiswa BAZNAS</h1>
    <nav>
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('beasiswa-baznas.index') }}">Beasiswa BAZNAS</a></li>
            <li class="breadcrumb-item active">Edit Data</li>
        </ol>
    </nav>
</div>

<section class="section">
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <h5 class="card-title fw-bold text-dark pt-0 mb-3">Perbarui Data Calon Beasiswa BAZNAS</h5>
            <form action="{{ route('beasiswa-baznas.update', $beasiswaBaznas->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('pages.beasiswa-baznas._form')

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('beasiswa-baznas.index') }}" class="btn btn-light border px-4">Batal</a>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold">
                        <i class="bi bi-save me-1"></i>Perbarui Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
