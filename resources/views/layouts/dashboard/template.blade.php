<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">

    <title>HOME - SIMAWA Dashboard</title>
    <meta content="" name="description">
    <meta content="" name="keywords">

    <!-- Favicons -->
    <link href="{{ asset('assets/img/logo_uis.png') }}" rel="icon">
    <link href="{{ asset('assets/img/logo_uis.png') }}" rel="apple-touch-icon">

    <!-- Google Fonts -->
    <link href="https://fonts.gstatic.com" rel="preconnect">
    <link
        href="https://fonts.googleapis.com/css?family=Open+Sans:300,300i,400,400i,600,600i,700,700i|Nunito:300,300i,400,400i,600,600i,700,700i|Poppins:300,300i,400,400i,500,500i,600,600i,700,700i"
        rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/boxicons/css/boxicons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/quill/quill.snow.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/quill/quill.bubble.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/remixicon/remixicon.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/simple-datatables/style.css') }}" rel="stylesheet">

    <!-- Template Main CSS File (with cache buster) -->
    <link href="{{ asset('assets/css/style.css') }}?v={{ file_exists(public_path('assets/css/style.css')) ? filemtime(public_path('assets/css/style.css')) : time() }}" rel="stylesheet">

    {{--  datatables CSS  --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.4/css/dataTables.bootstrap5.css">

    <!-- Global Layout High-Contrast Border & Elevation Shadow -->
    <style>
        body {
            background-color: #f1f5f9 !important;
        }

        #main {
            background-color: #f1f5f9 !important;
            min-height: calc(100vh - 120px);
        }

        /* Header Border & Elevation Shadow (High contrast on all laptop monitors) */
        .header {
            background-color: #ffffff !important;
            border-bottom: 1.5px solid #cbd5e1 !important;
            box-shadow: 0 4px 16px rgba(1, 41, 112, 0.12), 0 2px 4px rgba(1, 41, 112, 0.08) !important;
        }

        /* Sidebar Border & Elevation Shadow (High contrast on all laptop monitors) */
        .sidebar {
            background-color: #ffffff !important;
            border-right: 1.5px solid #cbd5e1 !important;
            box-shadow: 4px 0 20px rgba(1, 41, 112, 0.12), 2px 0 6px rgba(1, 41, 112, 0.06) !important;
        }

        /* Footer Background, Border & Shadow */
        .footer {
            background-color: #ffffff !important;
            border-top: 1.5px solid #cbd5e1 !important;
            box-shadow: 0px -4px 16px rgba(1, 41, 112, 0.08) !important;
            padding: 20px 0 !important;
        }

        /* High-Contrast Card Container (Timbul & Garis Tepi Jelas) */
        .card {
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 8px !important;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08), 0 2px 4px rgba(15, 23, 42, 0.04) !important;
            margin-bottom: 25px;
        }

        .card.shadow-sm,
        .card.border-0 {
            border: 1.5px solid #cbd5e1 !important;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.08), 0 2px 4px rgba(15, 23, 42, 0.04) !important;
        }

        /* High-Contrast DataTables & Table Grid Lines */
        .table,
        table.dataTable {
            border-collapse: separate !important;
            border-spacing: 0 !important;
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 6px !important;
            overflow: hidden !important;
            width: 100% !important;
            margin-top: 8px !important;
            margin-bottom: 16px !important;
        }

        /* Header DataTables */
        .table thead th,
        table.dataTable thead th {
            background-color: #f1f5f9 !important;
            color: #1e293b !important;
            font-weight: 700 !important;
            font-size: 0.82rem !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            border-bottom: 2px solid #cbd5e1 !important;
            border-right: 1px solid #e2e8f0 !important;
            padding: 12px 14px !important;
            vertical-align: middle !important;
        }

        .table thead th:last-child,
        table.dataTable thead th:last-child {
            border-right: none !important;
        }

        /* Body & Grid Cell DataTables */
        .table tbody td,
        table.dataTable tbody td {
            border-bottom: 1px solid #e2e8f0 !important;
            border-right: 1px solid #f1f5f9 !important;
            padding: 11px 14px !important;
            color: #334155 !important;
            vertical-align: middle !important;
            background-color: #ffffff;
        }

        .table tbody td:last-child,
        table.dataTable tbody td:last-child {
            border-right: none !important;
        }

        .table tbody tr:hover td,
        table.dataTable tbody tr:hover td {
            background-color: #f8fafc !important;
        }

        /* DataTables Controls (Search, Length, Pagination) */
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            border: 1.5px solid #cbd5e1 !important;
            border-radius: 6px !important;
            padding: 5px 10px !important;
            background-color: #ffffff !important;
            color: #1e293b !important;
            font-size: 0.85rem !important;
        }

        .dataTables_wrapper .dataTables_filter input:focus,
        .dataTables_wrapper .dataTables_length select:focus {
            border-color: #2563eb !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15) !important;
            outline: none !important;
        }

        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            font-size: 0.85rem !important;
            color: #475569 !important;
            padding-top: 10px !important;
        }

        .dataTables_wrapper .pagination .page-item .page-link {
            border: 1px solid #cbd5e1 !important;
            color: #334155 !important;
            font-size: 0.85rem !important;
            border-radius: 4px !important;
            margin: 0 2px !important;
        }

        .dataTables_wrapper .pagination .page-item.active .page-link {
            background-color: #2563eb !important;
            border-color: #2563eb !important;
            color: #ffffff !important;
        }

        /* Always align DataTables pagination flush right across all modules */
        .dt-container .dt-layout-end,
        .dt-container .dt-paging,
        .dataTables_wrapper .dataTables_paginate {
            display: flex !important;
            justify-content: flex-end !important;
            margin-left: auto !important;
        }

        .dt-container .dt-paging ul.pagination,
        .dataTables_wrapper .dataTables_paginate ul.pagination {
            justify-content: flex-end !important;
            margin-bottom: 0 !important;
        }

        .dt-container > .row:last-child,
        .dataTables_wrapper > .row:last-child {
            align-items: center !important;
            justify-content: space-between !important;
            width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }

        .dt-container > .row:last-child > div:last-child,
        .dataTables_wrapper > .row:last-child > div:last-child {
            margin-left: auto !important;
            display: flex !important;
            justify-content: flex-end !important;
        }
    </style>

</head>

<body>

    @include('layouts.dashboard.header')
    @include('layouts.dashboard.sidebar')

    <main id="main" class="main">
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center shadow-sm border-0 mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2 flex-shrink-0"></i>
                <div class="flex-grow-1">
                    <strong>Peringatan:</strong> {{ session('error') }}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main><!-- End #main -->

    @include('layouts.dashboard.footer')


    <a href="#" class="back-to-top d-flex align-items-center justify-content-center"><i
            class="bi bi-arrow-up-short"></i></a>

    <!-- Vendor JS Files -->
    <script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/chart.js/chart.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/echarts/echarts.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/quill/quill.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/simple-datatables/simple-datatables.js') }}"></script>
    <script src="{{ asset('assets/vendor/tinymce/tinymce.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/php-email-form/validate.js') }}"></script>

    <!-- Template Main JS File -->
    <script src="{{ asset('assets/js/main.js') }}"></script>
    {{-- datatables --}}
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.datatables.net/2.3.4/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.3.4/js/dataTables.bootstrap5.js"></script>

    <!-- SweetAlert2 Global -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @php $hadSessionSwalAlert = Session::has('alert.config'); @endphp
    @include('sweetalert::alert')

    @if($errors->any() && !$hadSessionSwalAlert)
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const errors = @json($errors->all());
                if (typeof Swal !== 'undefined' && errors.length > 0) {
                    const listHtml = '<ul class="text-start mb-0 ps-3 small">' +
                        errors.map(function (msg) {
                            const div = document.createElement('div');
                            div.textContent = msg;
                            return '<li class="mb-1">' + div.innerHTML + '</li>';
                        }).join('') +
                        '</ul>';

                    Swal.fire({
                        icon: 'warning',
                        title: 'Periksa Kembali Input Anda!',
                        html: '<p class="small text-muted mb-2">Terdapat beberapa kolom wajib atau format yang belum sesuai:</p>' + listHtml,
                        confirmButtonColor: '#046B26',
                        confirmButtonText: 'Baik, Saya Perbaiki'
                    }).then(function () {
                        const firstInvalid = document.querySelector('#main .is-invalid');
                        if (firstInvalid) {
                            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            firstInvalid.focus({ preventScroll: true });
                        }
                    });
                }
            });
        </script>
    @endif

    <!-- Global Client-Side File Size Validator -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function resolveMaxFileSizeMB(input) {
                if (input.dataset && input.dataset.maxSize) {
                    const parsed = parseFloat(input.dataset.maxSize);
                    if (!isNaN(parsed) && parsed > 0) return parsed;
                }

                const name = (input.name || '').toLowerCase();
                if (name === 'file_sql' || name === 'file_zip') {
                    return 100;
                }
                if (name.includes('dokumen') || name.includes('document') || name.includes('pengajuan_reward') || name.includes('surat_tugas')) {
                    return 20;
                }
                if (name.includes('foto_upp') || name.includes('ktm') || name.includes('file_bukti')) {
                    return 10;
                }
                if (name === 'file') {
                    return 5;
                }

                return 2;
            }

            // 1. Validasi saat user memilih file (mendukung single & multi-file)
            document.addEventListener('change', function (e) {
                if (!e.target || e.target.type !== 'file') return;
                const input = e.target;
                if (!input.files || input.files.length === 0) return;

                const maxMB = resolveMaxFileSizeMB(input);
                const maxBytes = maxMB * 1024 * 1024;
                let oversizedFile = null;
                for (let f of input.files) {
                    if (f.size > maxBytes) {
                        oversizedFile = f;
                        break;
                    }
                }

                if (oversizedFile) {
                    const file = oversizedFile;
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    const actualMB = (file.size / (1024 * 1024)).toFixed(2);
                    input.value = ''; // Batalkan file yang dipilih

                    // Reset preview gambar jika ada
                    const previewImg = document.getElementById('logo-preview') || 
                                       document.querySelector('[data-preview-target]') ||
                                       document.getElementById('live-card-body');
                    if (previewImg) {
                        if (previewImg.dataset && previewImg.dataset.defaultSrc) {
                            previewImg.src = previewImg.dataset.defaultSrc;
                        }
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Ukuran File Terlalu Besar!',
                            html: `File yang Anda pilih berukuran <strong>${actualMB} MB</strong>.<br>Batas maksimal ukuran file adalah <strong>${maxMB} MB</strong>.<br><br><span class="text-secondary small">Silakan pilih file dengan ukuran lebih kecil atau kompres terlebih dahulu.</span>`,
                            confirmButtonColor: '#046B26',
                            confirmButtonText: 'Baik, Saya Mengerti'
                        });
                    } else {
                        alert(`Ukuran file terlalu besar (${actualMB} MB)! Batas maksimal yang diizinkan adalah ${maxMB} MB.`);
                    }
                }
            }, true);

            // 2. Pengaman saat submit form
            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!form || !form.querySelectorAll) return;
                const fileInputs = form.querySelectorAll('input[type="file"]');
                for (let input of fileInputs) {
                    if (!input.files || input.files.length === 0) continue;

                    const maxMB = resolveMaxFileSizeMB(input);
                    let oversizedFile = null;
                    for (let f of input.files) {
                        if (f.size > maxMB * 1024 * 1024) {
                            oversizedFile = f;
                            break;
                        }
                    }

                    if (oversizedFile) {
                        const file = oversizedFile;
                        e.preventDefault();
                        const actualMB = (file.size / (1024 * 1024)).toFixed(2);
                        input.value = '';
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Gagal Mengunggah',
                                text: `Ukuran file (${actualMB} MB) melebihi batas maksimal ${maxMB} MB. Harap pilih file yang lebih kecil.`,
                                confirmButtonColor: '#046B26'
                            });
                        } else {
                            alert(`Ukuran file melebihi batas maksimal ${maxMB} MB.`);
                        }
                        return false;
                    }
                }
            }, true);

            // 3. Global Client-Side Required / Validity Warning (untuk semua form berbintang merah *)
            let invalidBatch = [];
            let invalidTimer = null;

            function getFieldLabel(el) {
                if (el.id) {
                    const explicitLabel = document.querySelector('label[for="' + CSS.escape(el.id) + '"]');
                    if (explicitLabel) {
                        return explicitLabel.textContent.replace(/\*/g, '').trim();
                    }
                }
                const wrapper = el.closest('.mb-3, .mb-4, .col-md-6, .col-md-4, .col-md-12, .col-12, .form-group');
                if (wrapper) {
                    const lbl = wrapper.querySelector('label');
                    if (lbl) {
                        return lbl.textContent.replace(/\*/g, '').trim();
                    }
                }
                return el.getAttribute('placeholder') || el.name || 'Kolom wajib';
            }

            document.addEventListener('invalid', function (e) {
                const el = e.target;
                const form = el && el.form;
                if (!form || !el.closest('#main')) return;
                if ((form.method || 'get').toLowerCase() === 'get' || form.hasAttribute('data-no-swal-validate')) return;

                e.preventDefault();
                el.classList.add('is-invalid');
                invalidBatch.push(el);

                if (!invalidTimer) {
                    invalidTimer = setTimeout(function () {
                        const fields = invalidBatch.slice();
                        invalidBatch = [];
                        invalidTimer = null;

                        if (fields.length === 0) return;

                        const firstEl = fields[0];
                        const seen = new Set();
                        const items = [];

                        fields.forEach(function (f) {
                            const label = getFieldLabel(f);
                            const reason = f.validity.valueMissing
                                ? 'wajib diisi'
                                : (f.validity.typeMismatch ? 'format tidak valid' : (f.validationMessage || 'belum sesuai'));
                            const key = label + '|' + reason;
                            if (!seen.has(key)) {
                                seen.add(key);
                                items.push({ label: label, reason: reason });
                            }
                        });

                        const maxShow = 6;
                        const shown = items.slice(0, maxShow);
                        const extra = items.length - shown.length;

                        let html = '<p class="small text-muted mb-2">Mohon lengkapi kolom wajib bertanda bintang merah (<span class="text-danger fw-bold">*</span>) berikut:</p>';
                        html += '<ul class="text-start mb-0 ps-3 small">';
                        shown.forEach(function (it) {
                            const d1 = document.createElement('div');
                            d1.textContent = it.label;
                            const d2 = document.createElement('div');
                            d2.textContent = it.reason;
                            html += '<li class="mb-1"><strong>' + d1.innerHTML + '</strong> — ' + d2.innerHTML + '</li>';
                        });
                        if (extra > 0) {
                            html += '<li class="text-muted">... dan ' + extra + ' kolom lainnya.</li>';
                        }
                        html += '</ul>';

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Form Belum Lengkap!',
                                html: html,
                                confirmButtonColor: '#046B26',
                                confirmButtonText: 'Baik, Saya Lengkapi'
                            }).then(function () {
                                firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                firstEl.focus({ preventScroll: true });
                            });
                        } else {
                            firstEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            firstEl.focus();
                        }
                    }, 0);
                }
            }, true);

            // Hapus highlight merah otomatis saat pengguna mulai mengisi/memperbaiki input
            document.addEventListener('input', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('is-invalid') && e.target.checkValidity()) {
                    e.target.classList.remove('is-invalid');
                }
            }, true);
            document.addEventListener('change', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('is-invalid') && e.target.checkValidity()) {
                    e.target.classList.remove('is-invalid');
                }
            }, true);

            // 4. Global TinyMCE untuk seluruh <textarea> di semua menu (otomatis hilangkan tag HTML saat submit)
            function initTinyMceOnContainer(container) {
                if (typeof tinymce === 'undefined') return;
                const textareas = (container || document).querySelectorAll('#main textarea:not([data-no-tinymce]):not(.no-tinymce):not([readonly]):not([disabled])');
                textareas.forEach(function (ta) {
                    if (ta.dataset.tinymceInitialized === '1') return;
                    // Tunda inisialisasi jika berada di dalam modal yang masih tertutup
                    const parentModal = ta.closest('.modal');
                    if (parentModal && !parentModal.classList.contains('show')) return;

                    if (!ta.id) {
                        ta.id = 'tiny_ta_' + Math.random().toString(36).slice(2, 10);
                    }
                    ta.dataset.tinymceInitialized = '1';

                    tinymce.init({
                        target: ta,
                        menubar: false,
                        statusbar: false,
                        branding: false,
                        height: 180,
                        plugins: 'lists wordcount',
                        toolbar: 'bold italic underline | bullist numlist | undo redo | removeformat',
                        content_style: 'body { font-family: "Open Sans", sans-serif; font-size: 14px; color: #1e293b; margin: 10px 12px; }',
                        setup: function (editor) {
                            editor.on('change keyup blur', function () {
                                const plainText = editor.getContent({ format: 'text' }).replace(/\u00A0/g, ' ').trim();
                                ta.value = plainText;
                            });
                        }
                    });
                });
            }

            initTinyMceOnContainer(document);

            // Inisialisasi TinyMCE saat modal dibuka (misal modal verifikasi SKP)
            document.addEventListener('shown.bs.modal', function (e) {
                if (e.target) {
                    initTinyMceOnContainer(e.target);
                }
            });

            // Pastikan seluruh textarea TinyMCE dikonversi ke teks bersih (tanpa tag HTML) sebelum form dikirim
            document.addEventListener('submit', function (e) {
                if (typeof tinymce === 'undefined') return;
                const form = e.target;
                if (!form || !form.querySelectorAll) return;
                form.querySelectorAll('textarea').forEach(function (ta) {
                    const editor = ta.id ? tinymce.get(ta.id) : null;
                    if (editor) {
                        ta.value = editor.getContent({ format: 'text' }).replace(/\u00A0/g, ' ').trim();
                    }
                });
            }, true);
        });

        // Reusable Multi-Select & Bulk Delete Helper for all DataTables
        window.initDataTableBulkDelete = function (options) {
            const tableId = options.tableId;
            const deleteUrl = options.deleteUrl;
            const label = options.label || 'data';
            const csrfToken = options.csrfToken;
            const $bar = $('#bulk-action-bar-' + tableId);
            const tableSelector = '#' + tableId;
            const selectedIds = new Set();

            if (!$bar.length) return;

            function getDt() {
                if (window.LaravelDataTables && window.LaravelDataTables[tableId]) {
                    return window.LaravelDataTables[tableId];
                }
                return $(tableSelector).DataTable();
            }

            function syncUI() {
                const count = selectedIds.size;
                $bar.find('.bulk-selected-count').text(count);
                $bar.find('.bulk-selected-count-btn').text(count);

                if (count > 0) {
                    $bar.removeClass('d-none').addClass('d-flex');
                } else {
                    $bar.removeClass('d-flex').addClass('d-none');
                }

                const $rows = $(tableSelector + ' tbody .row-checkbox');
                const totalVisible = $rows.length;
                let checkedVisible = 0;

                $rows.each(function () {
                    const id = String($(this).val());
                    const checked = selectedIds.has(id);
                    $(this).prop('checked', checked);
                    if (checked) checkedVisible++;
                });

                const selectAll = document.querySelector('#' + tableId + '_wrapper .select-all-checkbox') ||
                                  document.querySelector(tableSelector + ' .select-all-checkbox');
                if (selectAll) {
                    selectAll.checked = totalVisible > 0 && checkedVisible === totalVisible;
                    selectAll.indeterminate = checkedVisible > 0 && checkedVisible < totalVisible;
                }
            }

            $(document).on('change', '#' + tableId + '_wrapper .select-all-checkbox, ' + tableSelector + ' .select-all-checkbox', function () {
                const checked = $(this).is(':checked');
                $(tableSelector + ' tbody .row-checkbox').each(function () {
                    const id = String($(this).val());
                    if (checked) {
                        selectedIds.add(id);
                    } else {
                        selectedIds.delete(id);
                    }
                });
                syncUI();
            });

            $(document).on('change', tableSelector + ' tbody .row-checkbox', function () {
                const id = String($(this).val());
                if ($(this).is(':checked')) {
                    selectedIds.add(id);
                } else {
                    selectedIds.delete(id);
                }
                syncUI();
            });

            $bar.on('click', '.btn-bulk-clear', function () {
                selectedIds.clear();
                syncUI();
            });

            $(tableSelector).on('draw.dt', function () {
                syncUI();
            });

            $bar.on('click', '.btn-bulk-delete-trigger', function () {
                const ids = Array.from(selectedIds);
                if (ids.length === 0) return;

                Swal.fire({
                    title: `Hapus ${ids.length} ${label} terpilih?`,
                    text: `Sebanyak ${ids.length} ${label} akan dihapus permanen dan tidak dapat dikembalikan!`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: `Ya, Hapus (${ids.length})`,
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: deleteUrl,
                        type: 'POST',
                        data: {
                            _token: csrfToken,
                            _method: 'DELETE',
                            ids: ids
                        },
                        success: function (res) {
                            selectedIds.clear();
                            syncUI();

                            const dt = getDt();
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
        };
    </script>

    @stack('scripts')

</body>

</html>
