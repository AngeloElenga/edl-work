<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AvatarController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => [
                'required', 'file', 'image', 'mimes:jpg,jpeg,png,webp',
                'max:'.(int) config('edl.profile.avatar_max_kb'),
                'dimensions:min_width=100,min_height=100,max_width=5000,max_height=5000',
            ],
        ], [], ['avatar' => 'photo de profil']);

        $profile = $request->user()->profileOrCreate();
        $file = $request->file('avatar');

        // Nom aléatoire : la photo ne révèle ni le nom de l'utilisateur ni son identifiant.
        $path = $file->storeAs('avatars', Str::random(40).'.'.$file->extension(), 'public');

        $old = $profile->avatar_path;
        $profile->forceFill(['avatar_path' => $path])->save();

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return ApiResponse::success(['avatar_url' => $profile->avatarUrl()], 'Photo de profil mise à jour.');
    }

    public function destroy(Request $request): JsonResponse
    {
        $profile = $request->user()->profileOrCreate();

        if ($profile->avatar_path) {
            Storage::disk('public')->delete($profile->avatar_path);
            $profile->forceFill(['avatar_path' => null])->save();
        }

        return ApiResponse::success(null, 'Photo de profil supprimée.');
    }
}
