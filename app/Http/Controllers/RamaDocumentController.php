<?php

namespace App\Http\Controllers;

use App\Services\TybaService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descarga un documento publicado por la Rama Judicial pasando por LegalWeb: si la Rama no lo
 * entrega (archivo caido o inexistente), el abogado ve una explicacion en lugar del JSON de error.
 */
class RamaDocumentController extends Controller
{
    public function __invoke(string $documentId, TybaService $tyba): Response|View
    {
        try {
            $response = Http::timeout(45)->get($tyba->documentDownloadUrl($documentId));
        } catch (ConnectionException) {
            return $this->unavailable('La Rama Judicial no respondió. Intente de nuevo en unos minutos.');
        }

        $contentType = (string) $response->header('Content-Type');

        if (! $response->successful() || str_contains($contentType, 'json') || $response->body() === '') {
            $message = $response->json('Message');

            return $this->unavailable(is_string($message) && $message !== ''
                ? 'La Rama Judicial dice: «'.$message.'»'
                : 'La Rama Judicial no entregó el archivo en este momento.');
        }

        $disposition = (string) $response->header('Content-Disposition');

        return response($response->body(), 200, [
            'Content-Type' => $contentType !== '' ? $contentType : 'application/octet-stream',
            'Content-Disposition' => $disposition !== '' ? $disposition : 'attachment; filename="documento-rama-'.$documentId.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function unavailable(string $reason): View
    {
        return view('rama-document-unavailable', ['reason' => $reason]);
    }
}
