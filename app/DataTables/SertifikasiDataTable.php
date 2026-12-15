<?php

namespace App\DataTables;

use App\Models\Sertifikasi;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class SertifikasiDataTable extends DataTable
{
    protected function isReadOnlyUser(): bool
    {
        $user = auth()->user();
        return $user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1']);
    }

    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder<Sertifikasi> $query Results from query() method.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('checkbox', function ($item) {
                return '<input type="checkbox" class="form-check-input row-checkbox" value="' . e($item->id) . '" aria-label="Pilih data #' . e($item->id) . '">';
            })
            ->addColumn('mahasiswa_info', function ($item) {
                $list = is_array($item->data_mahasiswa) ? array_values($item->data_mahasiswa) : [];
                if (empty($list)) {
                    return '<span class="text-muted small">-</span>';
                }

                $first = $list[0];
                $nama = trim((string) ($first['nama'] ?? '-'));
                $nim = trim((string) ($first['nim'] ?? '-'));
                $extraCount = count($list) - 1;

                $extraBadge = '';
                if ($extraCount > 0) {
                    $allNames = collect($list)
                        ->map(fn ($m) => trim(($m['nama'] ?? '-') . (!empty($m['nim']) ? ' (' . $m['nim'] . ')' : '')))
                        ->implode(', ');
                    $extraBadge = ' <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" style="font-size: 0.7rem;" title="' . e($allNames) . '">+' . $extraCount . ' lainnya</span>';
                }

                return '<div>
                    <div class="fw-semibold text-dark">' . e($nama ?: '-') . $extraBadge . '</div>
                    <small class="text-muted font-monospace">' . e($nim ?: '-') . '</small>
                </div>';
            })
            ->editColumn('nama_sertifikasi', function ($item) {
                return '<span class="fw-bold text-primary">' . e($item->nama_sertifikasi) . '</span>';
            })
            ->editColumn('nama_penyelenggara', function ($item) {
                return '<span class="text-dark">' . e($item->nama_penyelenggara) . '</span>';
            })
            ->editColumn('level', function ($item) {
                return '<span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">' . e($item->level) . '</span>';
            })
            ->addColumn('tahun_display', function ($item) {
                return $item->tahun ?? ($item->created_at ? $item->created_at->format('Y') : date('Y'));
            })
            ->editColumn('pt', function ($item) {
                return '<span class="small text-secondary">' . e($item->pt ?? 'Universitas Ibnu Sina') . '</span>';
            })
            ->editColumn('status', function ($item) {
                $status = $item->status ?? 'Terverifikasi';
                $badgeClass = 'bg-success text-white';
                if ($status === 'Submitted') {
                    $badgeClass = 'bg-warning text-dark';
                } elseif ($status === 'Draft') {
                    $badgeClass = 'bg-secondary text-white';
                } elseif ($status === 'Ditolak') {
                    $badgeClass = 'bg-danger text-white';
                }
                return '<span class="badge ' . $badgeClass . ' px-2 py-1">' . e($status) . '</span>';
            })
            ->addColumn('action', function ($item) {
                $user = auth()->user();
                $isReadOnly = $user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1']);

                $showUrl = route('sertifikasi.show', $item->id);
                $html = '
                    <div class="action-btn-group" role="group">
                        <a href="' . $showUrl . '" class="btn-action btn-action-view" title="Detail">
                            <i class="bi bi-eye"></i>
                        </a>';

                if (!$isReadOnly) {
                    $editUrl = route('sertifikasi.edit', $item->id);
                    $deleteUrl = route('sertifikasi.destroy', $item->id);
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
            ->rawColumns(['checkbox', 'mahasiswa_info', 'nama_sertifikasi', 'nama_penyelenggara', 'level', 'pt', 'status', 'action'])
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     *
     * @return QueryBuilder<Sertifikasi>
     */
    public function query(Sertifikasi $model): QueryBuilder
    {
        $query = $model->newQuery();
        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $name = trim($user->name);
            $query->where(function ($q) use ($name) {
                $q->where('data_mahasiswa', 'LIKE', '%' . $name . '%')
                  ->orWhere('data_mahasiswa', 'LIKE', '%' . strtolower($name) . '%')
                  ->orWhere('data_mahasiswa', 'LIKE', '%' . strtoupper($name) . '%')
                  ->orWhere('data_mahasiswa', 'LIKE', '%' . ucwords(strtolower($name)) . '%');
            });
        }
        return $query->latest();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('sertifikasi-table')
                    ->columns($this->getColumns())
                    ->minifiedAjax()
                    ->parameters([
                        'order' => [],
                        'scrollX' => true,
                        'language' => [
                            'search' => 'Cari:',
                            'lengthMenu' => 'Tampilkan _MENU_ data',
                            'zeroRecords' => 'Belum ada data sertifikasi yang cocok.',
                            'info' => 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                            'infoEmpty' => 'Tidak ada data tersedia',
                            'paginate' => [
                                'first' => '<i class="bi bi-chevron-double-left" title="Awal"></i>',
                                'last' => '<i class="bi bi-chevron-double-right" title="Akhir"></i>',
                                'next' => '<i class="bi bi-chevron-right" title="Selanjutnya"></i>',
                                'previous' => '<i class="bi bi-chevron-left" title="Sebelumnya"></i>'
                            ]
                        ]
                    ]);
    }

    /**
     * Get the dataTable columns definition.
     */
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
            Column::make('DT_RowIndex')->title('No')->orderable(false)->searchable(false)->width(40),
            Column::make('mahasiswa_info')->title('Mahasiswa')->name('data_mahasiswa')->orderable(false),
            Column::make('nama_sertifikasi')->title('Nama Sertifikasi')->name('nama_sertifikasi'),
            Column::make('nama_penyelenggara')->title('Penyelenggara')->name('nama_penyelenggara'),
            Column::make('level')->title('Level')->name('level'),
            Column::make('tahun_display')->title('Tahun')->name('tahun'),
            Column::make('pt')->title('PT')->name('pt'),
            Column::make('status')->title('Status')->name('status'),
            Column::computed('action')
                  ->title('Aksi')
                  ->exportable(false)
                  ->printable(false)
                  ->width(100)
                  ->addClass('text-center'),
        ]);
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'Sertifikasi_' . date('YmdHis');
    }
}
