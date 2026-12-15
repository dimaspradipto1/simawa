<?php

namespace App\DataTables;

use App\Models\Beasiswa;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class BeasiswaDataTable extends DataTable
{
    protected ?string $jenis = null;

    public function setJenis(string $jenis): self
    {
        $this->jenis = $jenis;
        return $this;
    }

    protected function isReadOnlyUser(): bool
    {
        $user = auth()->user();
        return $user && in_array($user->role, ['kabid', 'pimpinan', 'wadek1']);
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('checkbox', function (Beasiswa $item) {
                return '<input type="checkbox" class="form-check-input row-checkbox" value="' . e($item->id) . '" aria-label="Pilih data #' . e($item->id) . '">';
            })
            ->addColumn('mahasiswa_info', function (Beasiswa $item) {
                return '<div>
                    <div class="fw-semibold text-dark">' . e($item->nama_mahasiswa) . '</div>
                    <small class="text-muted font-monospace">' . e($item->nim) . '</small>
                </div>';
            })
            ->addColumn('prodi_fakultas', function (Beasiswa $item) {
                $prodi = $item->program_studi ?: '-';
                $fakultas = $item->fakultas ? '<small class="text-muted d-block">' . e($item->fakultas) . '</small>' : '';
                return '<div class="fw-medium text-dark">' . e($prodi) . '</div>' . $fakultas;
            })
            ->addColumn('semester_ipk', function (Beasiswa $item) {
                $sem = $item->semester ? 'Sem. ' . e($item->semester) : '-';
                $ipk = $item->ipk !== null ? '<small class="text-muted d-block">IPK: ' . number_format((float) $item->ipk, 2) . '</small>' : '';
                return '<div class="fw-medium text-dark">' . $sem . '</div>' . $ipk;
            })
            ->addColumn('tahun_periode', function (Beasiswa $item) {
                $periode = $item->periode ? '<small class="text-muted d-block">' . e($item->periode) . '</small>' : '';
                return '<span class="badge bg-light text-dark border">' . e($item->tahun) . '</span>' . $periode;
            })
            ->editColumn('nominal', function (Beasiswa $item) {
                if (empty($item->nominal)) {
                    return '<span class="text-muted">-</span>';
                }
                return '<span class="fw-semibold text-success">Rp ' . number_format((int) $item->nominal, 0, ',', '.') . '</span>';
            })
            ->editColumn('status', function (Beasiswa $item) {
                $status = $item->status ?? 'Submitted';
                $badge = match ($status) {
                    'Penerima Aktif', 'Terverifikasi' => 'bg-success text-white',
                    'Submitted'                        => 'bg-warning text-dark',
                    'Ditolak'                          => 'bg-danger text-white',
                    default                            => 'bg-secondary text-white',
                };
                return '<span class="badge ' . $badge . ' px-2 py-1">' . e($status) . '</span>';
            })
            ->addColumn('action', function (Beasiswa $item) {
                $showUrl = route('beasiswa.show', [$item->jenis_beasiswa, $item->id]);
                $html = '<div class="action-btn-group" role="group">
                    <a href="' . $showUrl . '" class="btn-action btn-action-view" title="Detail">
                        <i class="bi bi-eye"></i>
                    </a>';

                if (!$this->isReadOnlyUser()) {
                    $editUrl = route('beasiswa.edit', [$item->jenis_beasiswa, $item->id]);
                    $deleteUrl = route('beasiswa.destroy', [$item->jenis_beasiswa, $item->id]);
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
            ->rawColumns(['checkbox', 'mahasiswa_info', 'prodi_fakultas', 'semester_ipk', 'tahun_periode', 'nominal', 'status', 'action'])
            ->setRowId('id');
    }

    public function query(Beasiswa $model): QueryBuilder
    {
        $query = $model->newQuery();

        if ($this->jenis) {
            $query->where('jenis_beasiswa', $this->jenis);
        }

        $user = auth()->user();
        if ($user && $user->role === 'mahasiswa') {
            $query->where(function ($q) use ($user) {
                $q->where('user_id', $user->id);
                if (!empty($user->nim)) {
                    $q->orWhere('nim', $user->nim);
                }
            });
        }

        return $query->latest();
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('beasiswa-table')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->parameters([
                'order' => [],
                'scrollX' => true,
                'language' => [
                    'search' => 'Cari:',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'zeroRecords' => 'Belum ada data beasiswa.',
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
            Column::make('mahasiswa_info')->title('Mahasiswa')->name('nama_mahasiswa')->orderable(false),
            Column::make('prodi_fakultas')->title('Program Studi')->name('program_studi')->orderable(false),
            Column::make('semester_ipk')->title('Sem / IPK')->name('semester')->orderable(false),
            Column::make('tahun_periode')->title('Tahun / Periode')->name('tahun'),
            Column::make('nominal')->title('Nominal')->name('nominal'),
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
        return 'Beasiswa_' . ($this->jenis ?: 'All') . '_' . date('YmdHis');
    }
}
