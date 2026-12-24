<?php

namespace App\Http\Controllers\Api;

use EduKSX\Core\Http\ETag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class OpenApiController
{
    /** OpenAPI-Beschreibung mit der Adresse und Version dieser Instanz. */
    public function __invoke(Request $request): JsonResponse|Response
    {
        $spec = json_decode((string) file_get_contents(base_path('openapi/portal-v1.json')), true, flags: JSON_THROW_ON_ERROR);
        $spec['servers'] = [['url' => url('/'), 'description' => (string) config('app.name')]];
        $spec['info']['version'] = (string) config('portal.version');

        return ETag::publicJson($request, $spec, 300);
    }
}
