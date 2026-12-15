<?php

namespace App\DataTables;

use App\Models\BeasiswaBaznas;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class BeasiswaBaznasDataTable extends DataTable
{
    protected function isReadOnlyUser(): bool
    {
        $user = auth()->user();
        return $user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1']);
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('checkbox', function (BeasiswaBaznas $item) {
                return '<input type="checkbox" class="form-check-input row-checkbox" value="' . e($item->id) . '" aria-label="Pilih data #' . e($item->id) . '">';
            })
            ->addColumn('mahasiswa_info', function (BeasiswaBaznas $item) {
                return '<div>
                    <div class="fw-semibold text-dark">' . e($item->nama) . '</div>
                    <small class="text-muted font-monospace">' . e($item->npm) . '</small>
                </div>';
            })
            ->editColumn('jurusan', function (BeasiswaBaznas $item) {
                return '<span class="fw-medium text-dark">' . e($item->jurusan) . '</span>';
            })
            ->editColumn('pekerjaan_orang_tua', function (BeasiswaBaznas $item) {
                return '<span class="text-secondary small">' . e($item->pekerjaan_orang_tua) . '</span>';
            })
            ->addColumn('berkas_summary', function (BeasiswaBaznas $item) {
                $utama = $item->getFileCount('dokumen_pendukung_utama');
                $transkrip = $item->getFileCount('dokumen_transkrip_foto');
                $rumah = $item->getFileCount('dokumen_foto_rumah');
                $video = $item->getFileCount('video_kondisi_rumah');
                $total = $utama + $transkrip + $rumah + $video;

                return '<div class="d-flex flex-wrap gap-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" title="Dokumen Utama (KTP/KK/SKTM/UKT)">PDF Utama: ' . $utama . '</span>
                    <span class="badge bg-info-subtle text-info border border-info-subtle" title="Transkrip & Pas Foto">Transkrip: ' . $transkrip . '</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle" title="Foto Rumah">Foto: ' . $rumah . '</span>
                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle" title="Video Kondisi Rumah">Video: ' . $video . '</span>
                </div>
                <small class="text-muted d-block mt-1">Total ' . $total . ' berkas</small>';
            })
            ->editColumn('pernyataan_siap', function (BeasiswaBaznas $item) {
                $isReady = $item->pernyataan_siap === 'Ya Siap Mengikuti';
                $cls = $isReady ? 'bg-success-subtle text-success border-success-subtle' : 'bg-danger-subtle text-danger border-danger-subtle';
                $icon = $isReady ? 'bi-check-circle-fill' : 'bi-x-circle-fill';
                return '<span class="badge border ' . $cls . ' px-2 py-1"><i class="bi ' . $icon . ' me-1"></i>' . e($item->pernyataan_siap) . '</span>';
            })
            ->editColumn('tahun', function (BeasiswaBaznas $item) {
                return '<span class="badge bg-light text-dark border">' . e($item->tahun) . '</span>';
            })
            ->editColumn('status', function (BeasiswaBaznas $item) {
                $status = $item->status ?? 'Submitted';
                $badge = match ($status) {
                    'Penerima Aktif', 'Terverifikasi' => 'bg-success text-white',
                    'Submitted'                        => 'bg-warning text-dark',
                    'Ditolak'                          => 'bg-danger text-white',
                    default                            => 'bg-secondary text-white',
                };
                return '<span class="badge ' . $badge . ' px-2 py-1">' . e($status) . '</span>';
            })
            ->addColumn('action', function (BeasiswaBaznas $item) {
                $showUrl = route('beasiswa-baznas.show', $item->id);
                $html = '<div class="action-btn-group" role="group">
                    <a href="' . $showUrl . '" class="btn-action btn-action-view" title="Detail">
                        <i class="bi bi-eye"></i>
                    </a>';

                if (!$this->isReadOnlyUser()) {
                    $editUrl = route('beasiswa-baznas.edit', $item->id);
                    $deleteUrl = route('beasiswa-baznas.destroy', $item->id);
                    $csrf = csrf_field();
                    $method = method_field('DELETE');

                    $html .= '
                    <a href="' . $editUrl . '" class="btn-action btn-action-edit" title="Edit">
                        <i class="bi bi-pencil-square"></i>
                    </a>
                    <form action="' . $deleteUrl . '" method="POST" class="d-inline m-0 p-0 delete-form">
                        ' . $csrf . '
                        ' . $method . '
                        <button type="button" class="btn-action btn-action-delete btn-delete" title="Hapus">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>';
                }

                $html .= '</div>';
                return $html;
            })
            ->rawColumns(['checkbox', 'mahasiswa_info', 'jurusan', 'pekerjaan_orang_tua', 'berkas_summary', 'pernyataan_siap', 'tahun', 'status', 'action'])
            ->setRowId('id');
    }

    public function query(BeasiswaBaznas $model): QueryBuilder
    {
        $query = $model->newQuery();

        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->nim)) {
                    $q->orWhere('npm', $user->nim);
                }
            });
        }

        if ($tahun = request('tahun')) {
            $query->where('tahun', $tahun);
        }

        return $query->latest();
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('beasiswa-baznas-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->parameters([
                'order' => [],
                'scrollX' => true,
                'language' => [
                    'search' => 'Cari:',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'zeroRecords' => 'Belum ada data Calon Beasiswa BAZNAS.',
                    'info' => 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    'infoEmpty' => 'Tidak ada data tersedia',
                    'paginate' => [
                        'first' => '<i class="bi bi-chevron-double-left" title="Awal"></i>',
                        'last' => '<i class="bi bi-chevron-double-right" title="Akhir"></i>',
                        'next' => '<i class="bi bi-chevron-right" title="Selanjutnya"></i>',
                        'previous' => '<i class="bi bi-chevron-left" title="Sebelumnya"></i>',
                    ],
                ],
            ]);
    }

    public function getColumns(): array
    {
        $columns = [];

        if (!$this->isReadOnlyUser()) {
            $columns[] = Column::computed('checkbox')
                ->title('<input type="checkbox" class="form-check-input select-all-checkbox" title="Pilih semua di halaman ini" aria-label="Pilih semua">')
                ->orderable(false)
                ->searchable(false)
                ->exportable(false)
                ->printable(false)
                ->width(35)
                ->addClass('text-center');
        }

        return array_merge($columns, [
            Column::make('DT_RowIndex')->title('No')->orderable(false)->searchable(false)->width(40)->addClass('text-center'),
            Column::make('mahasiswa_info')->title('Mahasiswa')->name('nama')->orderable(false),
            Column::make('jurusan')->title('Jurusan')->name('jurusan'),
            Column::make('pekerjaan_orang_tua')->title('Pekerjaan Orang Tua')->name('pekerjaan_orang_tua'),
            Column::computed('berkas_summary')->title('Kelengkapan Berkas')->orderable(false)->searchable(false),
            Column::make('pernyataan_siap')->title('Pernyataan')->name('pernyataan_siap')->addClass('text-center'),
            Column::make('tahun')->title('Tahun')->name('tahun')->addClass('text-center'),
            Column::make('status')->title('Status')->name('status')->addClass('text-center'),
            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->width(105)
                ->addClass('text-center'),
        ]);
    }

    protected function filename(): string
    {
        return 'BeasiswaBaznas_' . date('YmdHis');
    }
}
