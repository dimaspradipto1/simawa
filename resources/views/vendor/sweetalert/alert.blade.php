@if (Session::has('alert.config') || Session::has('alert.delete'))
    @php
        $unwrapAlert = static function ($raw): ?array {
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
            } elseif (is_array($raw)) {
                $decoded = $raw;
            } else {
                return null;
            }

            if (!is_array($decoded)) {
                return null;
            }

            // Unwrap v8 payload wrapper: {"config": {...}, "type": "config"}
            while (isset($decoded['config']) && is_array($decoded['config'])) {
                $decoded = $decoded['config'];
            }

            if (isset($decoded['customClass']) && empty($decoded['customClass'])) {
                unset($decoded['customClass']);
            }

            // Ensure there is actual visible content so a blank modal can never render
            if (empty($decoded['title']) && empty($decoded['text']) && empty($decoded['html'])) {
                return null;
            }

            if (empty($decoded['confirmButtonColor'])) {
                $decoded['confirmButtonColor'] = '#046B26';
            }

            return $decoded;
        };

        $alertDeleteCfg = Session::has('alert.delete') ? $unwrapAlert(Session::pull('alert.delete')) : null;
        $alertConfigCfg = Session::has('alert.config') ? $unwrapAlert(Session::pull('alert.config')) : null;
        $jsonFlags = JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT;
    @endphp

    @if ($alertDeleteCfg || $alertConfigCfg)
        <script>
            (function() {
                function runWhenSwalReady(callback) {
                    if (typeof window.Swal !== 'undefined') {
                        callback();
                        return;
                    }

                    var script = document.createElement('script');
                    script.src = @json(asset('vendor/sweetalert/sweetalert.all.js'));
                    script.onload = callback;
                    document.head.appendChild(script);
                }

                @if ($alertDeleteCfg)
                document.addEventListener('click', function(event) {
                    var confirmDeleteElement = event.target.closest('[data-confirm-delete]');
                    if (!confirmDeleteElement) {
                        return;
                    }

                    event.preventDefault();
                    runWhenSwalReady(function() {
                        var deleteCfg = {!! json_encode($alertDeleteCfg, $jsonFlags) !!};
                        if (deleteCfg && deleteCfg.config && typeof deleteCfg.config === 'object') {
                            deleteCfg = deleteCfg.config;
                        }
                        if (!deleteCfg || (!deleteCfg.title && !deleteCfg.text && !deleteCfg.html)) {
                            return;
                        }
                        Swal.fire(deleteCfg).then(function(result) {
                            if (result.isConfirmed) {
                                var form = document.createElement('form');
                                form.action = confirmDeleteElement.href;
                                form.method = 'POST';
                                form.innerHTML = `@csrf @method('DELETE')`;
                                document.body.appendChild(form);
                                form.submit();
                            }
                        });
                    });
                });
                @endif

                @if ($alertConfigCfg)
                document.addEventListener('DOMContentLoaded', function() {
                    runWhenSwalReady(function() {
                        var cfg = {!! json_encode($alertConfigCfg, $jsonFlags) !!};
                        if (cfg && cfg.config && typeof cfg.config === 'object') {
                            cfg = cfg.config;
                        }
                        if (cfg && (cfg.title || cfg.text || cfg.html)) {
                            Swal.fire(cfg);
                        }
                    });
                });
                @endif
            })();
        </script>
    @endif
@endif
