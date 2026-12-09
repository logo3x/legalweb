<?php

namespace App\Http\Controllers;

use App\Services\SocialCardRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Imagen de una publicacion para redes. La URL va firmada y con vencimiento (la genera
 * /n8n/publicaciones/imagen), asi nadie puede crear imagenes con la marca de LegalWeb.
 * Debe ser publica porque Instagram y Telegram la descargan desde sus servidores.
 */
class SocialCardController extends Controller
{
    public function __invoke(Request $request, SocialCardRenderer $renderer): Response
    {
        abort_unless(SocialCardRenderer::isAvailable(), 503, 'El servidor no puede generar imagenes (falta GD con FreeType).');

        $jpeg = $renderer->render(
            (string) $request->query('t', ''),
            $request->filled('s') ? (string) $request->query('s') : null,
            $request->filled('e') ? (string) $request->query('e') : null,
            (string) $request->query('v', 'claro'),
            (string) $request->query('f', 'post'),
        );

        // Content-Length explicito: sin el, LiteSpeed responde por partes (chunked) y
        // Telegram rechaza la descarga ("failed to get HTTP URL content").
        return response($jpeg, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => (string) strlen($jpeg),
            'Cache-Control' => 'public, max-age=86400',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
