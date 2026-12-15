<?php

namespace App\DataTables;

use App\Models\PrestasiMandiri;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PrestasiMandiriDataTable extends DataTable
{
    protected function isReadOnlyUser(): bool
    {
        $user = auth()->user();
        return $user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1']);
    }

    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder<PrestasiMandiri> $query Results from query() method.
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
            ->addColumn('lomba_kompetisi', function ($item) {
                return '<div>
                    <div class="fw-bold text-primary">' . e($item->nama_kompetisi) . '</div>
                    <small class="text-muted">' . e($item->level) . ' &bull; ' . e($item->kategori) . '</small>
                </div>';
            })
            ->editColumn('nama_cabang', function ($item) {
                return '<span class="text-dark">' . e($item->nama_cabang) . '</span>';
            })
            ->editColumn('peringkat', function ($item) {
                return '<span class="fw-medium">' . e($item->peringkat) . '</span>';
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

                $showUrl = route('prestasi-mandiri.show', $item->id);
                $html = '
                    <div class="action-btn-group" role="group">
                        <a href="' . $showUrl . '" class="btn-action btn-action-view" title="Detail">
                            <i class="bi bi-eye"></i>
                        </a>';

                if (!$isReadOnly) {
                    $editUrl = route('prestasi-mandiri.edit', $item->id);
                    $deleteUrl = route('prestasi-mandiri.destroy', $item->id);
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
            ->rawColumns(['checkbox', 'mahasiswa_info', 'lomba_kompetisi', 'nama_cabang', 'peringkat', 'pt', 'status', 'action'])
            ->setRowId('id');
    }

    /**
     * Get the query source of dataTable.
     *
     * @return QueryBuilder<PrestasiMandiri>
     */
    public function query(PrestasiMandiri $model): QueryBuilder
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
        if ($level = request('level')) {
            $query->where('level', $level);
        }

        return $query->latest();
    }

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
                    ->setTableId('prestasimandiri-table')
                    ->columns($this->getColumns())
                    ->minifiedAjax('', 'data.level = $("#filter-level").val();')
                    ->parameters([
                        'order' => [],
                        'scrollX' => true,
                        'language' => [
                            'search' => 'Cari:',
                            'lengthMenu' => 'Tampilkan _MENU_ data',
                            'zeroRecords' => 'Belum ada data prestasi mandiri',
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
                ->title('<input type="checkbox" class="form-check-input" id="select-all-prestasi" title="Pilih semua di halaman ini" aria-label="Pilih semua">')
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
            Column::make('lomba_kompetisi')->title('Lomba/Kompetisi')->name('nama_kompetisi'),
            Column::make('nama_cabang')->title('Cabang')->name('nama_cabang'),
            Column::make('peringkat')->title('Peringkat')->name('peringkat'),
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
        return 'PrestasiMandiri_' . date('YmdHis');
    }
}
