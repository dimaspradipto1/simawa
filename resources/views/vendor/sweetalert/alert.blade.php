@if (config('sweetalert.alwaysLoadJS') === true || Session::has('alert.config') || Session::has('alert.delete'))
    @if (config('sweetalert.animation.enable'))
        <link rel="stylesheet" href="{{ config('sweetalert.animatecss') }}">
    @endif

    @if (config('sweetalert.theme') != 'default')
        <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-{{ config('sweetalert.theme') }}" rel="stylesheet">
    @endif

    @if (config('sweetalert.neverLoadJS') === false)
        <script src="{{ $cdn ?? asset('vendor/sweetalert/sweetalert.all.js') }}"></script>
    @endif

    @if (Session::has('alert.delete') || Session::has('alert.config'))
        @php
            $alertDeleteRaw = Session::has('alert.delete') ? json_decode(Session::pull('alert.delete'), true) : null;
            $alertDeleteCfg = is_array($alertDeleteRaw) ? ($alertDeleteRaw['config'] ?? $alertDeleteRaw) : null;

            $alertConfigRaw = Session::has('alert.config') ? json_decode(Session::pull('alert.config'), true) : null;
            $alertConfigCfg = is_array($alertConfigRaw) ? ($alertConfigRaw['config'] ?? $alertConfigRaw) : null;
            if (is_array($alertConfigCfg) && isset($alertConfigCfg['customClass']) && empty($alertConfigCfg['customClass'])) {
                unset($alertConfigCfg['customClass']);
            }
        @endphp
        <script>
            @if ($alertDeleteCfg)
            document.addEventListener('click', function(event) {
                var target = event.target;
                var confirmDeleteElement = target.closest('[data-confirm-delete]');

                if (confirmDeleteElement) {
                    event.preventDefault();
                    Swal.fire({!! json_encode($alertDeleteCfg) !!}).then(function(result) {
                        if (result.isConfirmed) {
                            var form = document.createElement('form');
                            form.action = confirmDeleteElement.href;
                            form.method = 'POST';
                            form.innerHTML = `
                            @csrf
                            @method('DELETE')
                        `;
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                }
            });
            @endif

            @if ($alertConfigCfg)
                document.addEventListener('DOMContentLoaded', function() {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({!! json_encode($alertConfigCfg) !!});
                    }
                });
            @endif
        </script>
    @endif
@endif
