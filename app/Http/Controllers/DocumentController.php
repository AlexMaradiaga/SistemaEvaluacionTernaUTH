<?php

namespace App\Http\Controllers;

use App\Models\Expedient;
use App\Services\InstitutionalDocuments;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class DocumentController extends Controller
{
    private const TYPES = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    public function download(Request $request, Expedient $expedient, string $role, string $format, InstitutionalDocuments $generator)
    {
        $this->authorizeDocument($request, $expedient, $role, $format);
        [$filename, $contents] = $generator->make($expedient, $role, $format);

        return response($contents, 200, [
            'Content-Type' => self::TYPES[$format],
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function publish(Request $request, Expedient $expedient, string $role, string $format, InstitutionalDocuments $generator)
    {
        $this->authorizeDocument($request, $expedient, $role, $format);
        abort_unless($request->user()->role === 'admin', 403);
        $tenant = config('services.sharepoint.tenant');
        $client = config('services.sharepoint.client');
        $secret = config('services.sharepoint.secret');
        $drive = config('services.sharepoint.drive');
        $folder = config('services.sharepoint.folder');
        if (! $tenant || ! $client || ! $secret || ! $drive || ! $folder) {
            throw ValidationException::withMessages(['publish' => 'Falta configurar la biblioteca institucional de SharePoint.']);
        }

        [$filename, $contents] = $generator->make($expedient, $role, $format);
        $filename = pathinfo($filename, PATHINFO_FILENAME).'-'.substr(hash('sha256', $contents), 0, 16).'.'.$format;
        $path = implode('/', array_map('rawurlencode', [...explode('/', trim($folder, '/')), $filename]));
        try {
            $token = Http::timeout(15)->asForm()->post('https://login.microsoftonline.com/'.rawurlencode($tenant).'/oauth2/v2.0/token', [
                'client_id' => $client, 'client_secret' => $secret, 'scope' => 'https://graph.microsoft.com/.default', 'grant_type' => 'client_credentials',
            ])->throw()->json('access_token');
            $item = Http::timeout(25)->withToken($token)->withBody($contents, self::TYPES[$format])
                ->put('https://graph.microsoft.com/v1.0/drives/'.rawurlencode($drive).'/root:/'.$path.':/content')
                ->throw()->json();
        } catch (ConnectionException|RequestException) {
            throw ValidationException::withMessages(['publish' => 'SharePoint no aceptó el archivo. Verifica la carpeta y los permisos de la aplicación.']);
        }
        DB::table('document_exports')->upsert([[
            'expedient_id' => $expedient->id, 'type' => $role.'-'.$format, 'filename' => $filename,
            'drive_item_id' => $item['id'], 'web_url' => $item['webUrl'], 'created_at' => now(), 'updated_at' => now(),
        ]], ['expedient_id', 'filename'], ['drive_item_id', 'web_url', 'updated_at']);

        return back()->with('notice', 'Documento guardado en SharePoint.');
    }

    private function authorizeDocument(Request $request, Expedient $expedient, string $role, string $format): void
    {
        abort_unless(in_array($role, Expedient::ROLES, true) && isset(self::TYPES[$format]), 404);
        abort_if($role === 'jury' && $format === 'docx', 404);
        abort_unless($request->user()->role === 'admin' || in_array($role, $expedient->rolesFor($request->user()), true), 403);
    }
}
