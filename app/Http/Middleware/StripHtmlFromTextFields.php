<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripHtmlFromTextFields
{
    /**
     * Textarea fields across all SIMAWA modules that should store clean plain text
     * without raw HTML tags (even when edited via TinyMCE).
     *
     * @var array<int, string>
     */
    protected array $fields = [
        'saran_tanggapan',
        'keterangan',
        'catatan_verifikator',
        'deskripsi',
        'alamat',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $cleaned = [];
            foreach ($this->fields as $field) {
                if ($request->has($field) && is_string($request->input($field))) {
                    $raw = $request->input($field);
                    // Convert block/line-break HTML tags to newlines before stripping remaining tags
                    $withBreaks = preg_replace('/<(\/p|\/div|\/li|br\s*\/?)>/i', "\n", $raw);
                    $plain = strip_tags((string) $withBreaks);
                    $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $plain = str_replace("\u{00A0}", ' ', $plain);
                    $plain = preg_replace("/\n{3,}/", "\n\n", $plain);
                    $cleaned[$field] = trim((string) $plain);
                }
            }

            if (!empty($cleaned)) {
                $request->merge($cleaned);
            }
        }

        return $next($request);
    }
}
