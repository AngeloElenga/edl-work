<?php

namespace App\Http\Controllers\Api\V1\Organizations;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrganizationLogoController extends Controller
{
    public function store(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('update', $organization);

        $request->validate([
            'logo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.(int) config('edl.organizations.logo_max_kb'),
                'dimensions:min_width=64,min_height=64,max_width=5000,max_height=5000'],
        ], [], ['logo' => 'logo']);

        $file = $request->file('logo');
        $path = $file->storeAs('logos', Str::random(40).'.'.$file->extension(), 'public');

        $old = $organization->logo_path;
        $organization->forceFill(['logo_path' => $path])->save();

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return ApiResponse::success(['logo_url' => $organization->logoUrl()], 'Logo mis à jour.');
    }

    public function destroy(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize('update', $organization);

        if ($organization->logo_path) {
            Storage::disk('public')->delete($organization->logo_path);
            $organization->forceFill(['logo_path' => null])->save();
        }

        return ApiResponse::success(null, 'Logo supprimé.');
    }
}
