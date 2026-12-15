@props([
    'tableId',
    'deleteUrl',
    'label' => 'data',
])

<div id="bulk-action-bar-{{ $tableId }}"
     class="d-none align-items-center justify-content-between flex-wrap gap-2 px-3 py-2 mb-3 rounded-2 border border-danger-subtle bg-danger-subtle">
    <div class="d-flex align-items-center gap-2 text-danger fw-semibold small">
        <i class="bi bi-check2-square fs-5"></i>
        <span><strong class="bulk-selected-count">0</strong> {{ $label }} dipilih</span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-sm btn-outline-secondary bg-white btn-bulk-clear">
            <i class="bi bi-x-lg me-1"></i>Batal Pilih
        </button>
        <button type="button" class="btn btn-sm btn-danger shadow-sm btn-bulk-delete-trigger">
            <i class="bi bi-trash me-1"></i>Hapus Terpilih (<span class="bulk-selected-count-btn">0</span>)
        </button>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.initDataTableBulkDelete === 'function') {
        window.initDataTableBulkDelete({
            tableId: @json($tableId),
            deleteUrl: @json($deleteUrl),
            label: @json($label),
            csrfToken: @json(csrf_token())
        });
    }
});
</script>
@endpush
