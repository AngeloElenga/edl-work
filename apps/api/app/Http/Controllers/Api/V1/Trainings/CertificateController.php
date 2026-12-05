<?php

namespace App\Http\Controllers\Api\V1\Trainings;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Trainings\CertificateResource;
use App\Http\Responses\ApiResponse;
use App\Models\Certificate;
use Illuminate\Http\JsonResponse;

/** Vérification publique d'une attestation par son code ou son QR (§D.8). */
class CertificateController extends Controller
{
    public function verify(string $code): JsonResponse
    {
        $certificate = Certificate::where('code', Certificate::normalizeCode($code))->with('organization')->first()
            ?? throw new ApiException('Aucune attestation ne correspond à ce code. Vérifiez la saisie.', 'not_found', 404);

        return ApiResponse::success(new CertificateResource($certificate));
    }
}
