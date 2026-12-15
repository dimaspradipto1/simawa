@extends('layouts.dashboard.template')

@section('content')
    <div class="pagetitle">
        <h1>Prestasi Mandiri</h1>
        <nav>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Daftar Prestasi Mandiri</li>
            </ol>
        </nav>
        <p class="text-muted small">Semua prestasi mandiri, peserta mahasiswa, dan dosen pendamping.</p>
    </div><!-- End Page Title -->

    <section class="section">
        <style>
            #prestasimandiri-table_wrapper .dt-search {
                display: none !important;
            }
            .pm-toolbar {
                background-color: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 10px;
                padding: 12px 16px;
            }
            .pm-search-wrap {
                position: relative;
                flex: 1 1 280px;
                max-width: 420px;
            }
            .pm-search-wrap .pm-search-icon {
                position: absolute;
                left: 12px;
                top: 50%;
                transform: translateY(-50%);
                color: #64748b;
                pointer-events: none;
            }
            .pm-search-wrap .form-control {
                padding-left: 36px;
                padding-right: 34px;
                border-color: #cbd5e1;
                border-radius: 8px;
                height: 38px;
                font-size: 0.875rem;
            }
            .pm-search-wrap .form-control:focus {
                border-color: #046B26;
                box-shadow: 0 0 0 3px rgba(4, 107, 38, 0.12);
            }
            .pm-search-clear {
                position: absolute;
                right: 8px;
                top: 50%;
                transform: translateY(-50%);
                border: none;
                background: transparent;
                color: #94a3b8;
                padding: 2px 6px;
                line-height: 1;
                cursor: pointer;
                display: none;
            }
            .pm-search-clear:hover {
                color: #0f172a;
            }
            .pm-filter-select {
                border-color: #cbd5e1;
                border-radius: 8px;
                height: 38px;
                font-size: 0.875rem;
                min-width: 175px;
            }
            .pm-filter-select:focus {
                border-color: #046B26;
                box-shadow: 0 0 0 3px rgba(4, 107, 38, 0.12);
            }
        </style>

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
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                            <div>
                                <h5 class="card-title fw-bold m-0 p-0 text-dark">Daftar Prestasi Mandiri</h5>
                                <small class="text-muted">Kelola data prestasi mandiri, peserta mahasiswa, dan dosen pendamping dalam satu tempat.</small>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @php
                                    $templatesLpj = \App\Models\TemplateLpj::where('kategori', 'Prestasi Mandiri')
                                        ->where('is_active', true)
                                        ->get();
                                    if ($templatesLpj->isEmpty()) {
                                        $templatesLpj = \App\Models\TemplateLpj::where('kategori', 'Prestasi Mandiri')->get();
                                    }
                                @endphp

                                @if($templatesLpj->isEmpty())
                                    <a href="{{ route('prestasi-mandiri.template-lpj') }}" target="_blank" rel="noopener noreferrer"
                                        class="btn btn-outline-primary btn-sm px-3 rounded-2 shadow-sm d-inline-flex align-items-center"
                                        title="Download Template LPJ">
                                        <i class="bi bi-file-earmark-word me-1"></i> Download Template LPJ
                                    </a>
                                @elseif($templatesLpj->count() === 1)
                                    @php $tpl = $templatesLpj->first(); @endphp
                                    <a href="{{ $tpl->download_url }}" target="_blank" rel="noopener noreferrer"
                                        class="btn btn-outline-primary btn-sm px-3 rounded-2 shadow-sm d-inline-flex align-items-center"
                                        title="{{ $tpl->nama }}">
                                        <i class="bi {{ $tpl->tipe === 'link' ? 'bi-box-arrow-up-right' : 'bi-file-earmark-word' }} me-1"></i> {{ $tpl->nama }}
                                    </a>
                                @else
                                    <div class="dropdown">
                                        <button class="btn btn-outline-primary btn-sm px-3 rounded-2 shadow-sm d-inline-flex align-items-center dropdown-toggle" 
                                                type="button" id="dropdownIndexLpj" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Template ({{ $templatesLpj->count() }})
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-2" aria-labelledby="dropdownIndexLpj" style="min-width: 260px;">
                                            <li><h6 class="dropdown-header text-uppercase small fw-bold text-muted pb-1">Template Prestasi Mandiri</h6></li>
                                            @foreach($templatesLpj as $tpl)
                                                <li>
                                                    <a class="dropdown-item d-flex align-items-center py-2 px-3" href="{{ $tpl->download_url }}" target="_blank" rel="noopener noreferrer">
                                                        <i class="bi {{ $tpl->tipe === 'link' ? 'bi-link-45deg text-info' : 'bi-file-earmark-word text-primary' }} fs-5 me-2 flex-shrink-0"></i>
                                                        <div class="overflow-hidden">
                                                            <span class="d-block fw-semibold text-dark text-truncate" style="font-size: 0.82rem;" title="{{ $tpl->nama }}">{{ $tpl->nama }}</span>
                                                            <small class="text-muted d-block" style="font-size: 0.72rem;">{{ $tpl->tipe === 'link' ? 'Tautan Kustom' : 'File Dokumen' }}</small>
                                                        </div>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <!-- Unified Modern Search & Filter Toolbar -->
                        <div class="pm-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="pm-search-wrap">
                                <i class="bi bi-search pm-search-icon"></i>
                                <input type="text" id="filter-search" class="form-control bg-white"
                                    placeholder="Cari lomba, cabang, peringkat, atau tahun...">
                                <button type="button" id="btn-clear-search" class="pm-search-clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                    <i class="bi bi-x-circle-fill"></i>
                                </button>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <select id="filter-level" class="form-select pm-filter-select bg-white" aria-label="Filter Level">
                                    <option value="">Semua Level</option>
                                    <option value="Kabupaten/Kota">Kabupaten/Kota</option>
                                    <option value="Provinsi">Provinsi</option>
                                    <option value="Nasional">Nasional</option>
                                    <option value="Internasional">Internasional</option>
                                </select>
                                <button type="button" id="btn-reset-filter" class="btn btn-sm btn-outline-secondary d-none" style="height: 38px; border-radius: 8px;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                </button>
                            </div>
                        </div>

                        @if(!in_array(auth()->user()->role, ['kabid', 'pimpinan', 'wadek1']))
                                <a href="{{ route('prestasi-mandiri.create') }}"
                                    class="btn btn-dark btn-sm px-3 rounded-2 shadow-sm"
                                    style="background-color: #0f172a; border-color: #0f172a;">
                                    <i class="bi bi-plus-lg me-1"></i>Tambah Data
                                </a>
                                @endif
                            </div>
                        </div>

                        <!-- Unified Modern Search & Filter Toolbar -->
                        <div class="pm-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="pm-search-wrap">
                                <i class="bi bi-search pm-search-icon"></i>
                                <input type="text" id="filter-search" class="form-control bg-white"
                                    placeholder="Cari lomba, cabang, peringkat, atau tahun...">
                                <button type="button" id="btn-clear-search" class="pm-search-clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                    <i class="bi bi-x-circle-fill"></i>
                                </button>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <select id="filter-level" class="form-select pm-filter-select bg-white" aria-label="Filter Level">
                                    <option value="">Semua Level</option>
                                    <option value="Kabupaten/Kota">Kabupaten/Kota</option>
                                    <option value="Provinsi">Provinsi</option>
                                    <option value="Nasional">Nasional</option>
                                    <option value="Internasional">Internasional</option>
                                </select>
                                <button type="button" id="btn-reset-filter" class="btn btn-sm btn-outline-secondary d-none" style="height: 38px; border-radius: 8px;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                </button>
                            </div>
                        </div>

                        @if(!in_array(auth()->user()->role, ['kabid', 'pimpinan', 'wadek1']))
                        <div id="bulk-action-bar" class="d-none align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mb-3 rounded-2 border border-danger-subtle bg-danger-subtle">
                            <div class="d-flex align-items-center gap-2 text-danger fw-semibold small">
                                <i class="bi bi-check2-square fs-5"></i>
                                <span><strong id="selected-count">0</strong> data dipilih</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" id="btn-clear-selection" class="btn btn-sm btn-outline-secondary bg-white">
                                    <i class="bi bi-x-lg me-1"></i>Batal Pilih
                                </button>
                                <button type="button" id="btn-bulk-delete" class="btn btn-sm btn-danger shadow-sm">
                                    <i class="bi bi-trash me-1"></i>Hapus Terpilih (<span id="selected-count-btn">0</span>)
                                </button>
                            </div>
                        </div>
                        @endif

                        <div class="table-responsive">
                            {{ $dataTable->table([
                                'class' => 'table table-hover align-middle w-100',
                                'style' => 'width:100%; overflow-x: auto',
                            ]) }}
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <!-- SweetAlert2 -->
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
                text: "Data prestasi mandiri ini akan dihapus permanen!",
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

        // Multi-select & Bulk Delete Prestasi Mandiri
        (function () {
            const selectedIds = new Set();

            function syncBulkUI() {
                const count = selectedIds.size;
                $('#selected-count').text(count);
                $('#selected-count-btn').text(count);

                if (count > 0) {
                    $('#bulk-action-bar').removeClass('d-none').addClass('d-flex');
                } else {
                    $('#bulk-action-bar').removeClass('d-flex').addClass('d-none');
                }

                const $rowCheckboxes = $('#prestasimandiri-table tbody .row-checkbox');
                const totalVisible = $rowCheckboxes.length;
                let checkedVisible = 0;

                $rowCheckboxes.each(function () {
                    const id = String($(this).val());
                    const isChecked = selectedIds.has(id);
                    $(this).prop('checked', isChecked);
                    if (isChecked) checkedVisible++;
                });

                const selectAll = document.getElementById('select-all-prestasi');
                if (selectAll) {
                    selectAll.checked = totalVisible > 0 && checkedVisible === totalVisible;
                    selectAll.indeterminate = checkedVisible > 0 && checkedVisible < totalVisible;
                }
            }

            // Toggle Select All on current page
            $(document).on('change', '#select-all-prestasi', function () {
                const checked = $(this).is(':checked');
                $('#prestasimandiri-table tbody .row-checkbox').each(function () {
                    const id = String($(this).val());
                    if (checked) {
                        selectedIds.add(id);
                    } else {
                        selectedIds.delete(id);
                    }
                });
                syncBulkUI();
            });

            // Toggle individual row checkbox
            $(document).on('change', '#prestasimandiri-table tbody .row-checkbox', function () {
                const id = String($(this).val());
                if ($(this).is(':checked')) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }
                syncBulkUI();
            });

            // Clear all selected rows
            $(document).on('click', '#btn-clear-selection', function () {
                selectedIds.clear();
                syncBulkUI();
            });

            // Re-sync checkboxes when DataTable redraws (pagination, search, sort)
            $('#prestasimandiri-table').on('draw.dt', function () {
                syncBulkUI();
            });

            // Unified Search & Level Filter connected to DataTables
            let searchTimer = null;

            function getPrestasiTable() {
                if (window.LaravelDataTables && window.LaravelDataTables['prestasimandiri-table']) {
                    return window.LaravelDataTables['prestasimandiri-table'];
                }
                return $('#prestasimandiri-table').DataTable();
            }

            function updateFilterResetButton() {
                const hasSearch = ($('#filter-search').val() || '').trim().length > 0;
                const hasLevel = ($('#filter-level').val() || '').length > 0;
                $('#btn-clear-search').toggle(hasSearch);
                $('#btn-reset-filter').toggleClass('d-none', !(hasSearch || hasLevel));
            }

            $('#filter-search').on('input', function () {
                updateFilterResetButton();
                const val = $(this).val();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    getPrestasiTable().search(val).draw();
                }, 300);
            });

            $('#btn-clear-search').on('click', function () {
                $('#filter-search').val('').focus();
                updateFilterResetButton();
                getPrestasiTable().search('').draw();
            });

            $('#filter-level').on('change', function () {
                updateFilterResetButton();
                getPrestasiTable().ajax.reload();
            });

            $('#btn-reset-filter').on('click', function () {
                $('#filter-search').val('');
                $('#filter-level').val('');
                updateFilterResetButton();
                getPrestasiTable().search('').ajax.reload();
            });

            // Bulk Delete selected items
            $(document).on('click', '#btn-bulk-delete', function () {
                const ids = Array.from(selectedIds);
                if (ids.length === 0) return;

                Swal.fire({
                    title: `Hapus ${ids.length} Data Terpilih?`,
                    text: `Sebanyak ${ids.length} data Prestasi Mandiri beserta berkas terkait akan dihapus permanen dan tidak dapat dikembalikan!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: `Ya, Hapus (${ids.length})`,
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: "{{ route('prestasi-mandiri.bulk-destroy') }}",
                        type: 'POST',
                        data: {
                            _token: "{{ csrf_token() }}",
                            _method: 'DELETE',
                            ids: ids
                        },
                        success: function (res) {
                            selectedIds.clear();
                            syncBulkUI();

                            const dt = (window.LaravelDataTables && window.LaravelDataTables['prestasimandiri-table'])
                                ? window.LaravelDataTables['prestasimandiri-table']
                                : $('#prestasimandiri-table').DataTable();

                            dt.ajax.reload(function () {
                                const info = dt.page.info();
                                if (info.recordsDisplay > 0 && info.page >= info.pages) {
                                    dt.page(Math.max(0, info.pages - 1)).draw(false);
                                }
                            }, false);

                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Dihapus!',
                                text: res.message || 'Data terpilih berhasil dihapus.',
                                confirmButtonColor: '#046B26',
                                timer: 2500
                            });
                        },
                        error: function (xhr) {
                            const msg = (xhr.responseJSON && xhr.responseJSON.message)
                                ? xhr.responseJSON.message
                                : 'Terjadi kesalahan saat menghapus data terpilih.';
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menghapus',
                                text: msg,
                                confirmButtonColor: '#dc3545'
                            });
                        }
                    });
                });
            });
        })();
    </script>
@endpush
