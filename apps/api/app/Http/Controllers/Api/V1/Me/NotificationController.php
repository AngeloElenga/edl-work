<?php

namespace App\Http\Controllers\Api\V1\Me;

use App\Enums\NotificationCategory;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\NotificationPreference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;

/**
 * Cloche de notifications, historique et préférences (cahier §I.2).
 */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'unread' => ['nullable', 'boolean'],
            'category' => ['nullable', Rule::enum(NotificationCategory::class)],
        ]);

        $notifications = $request->user()->notifications()
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->when($request->filled('category'), fn ($q) => $q->where('data->category', $request->string('category')))
            ->paginate(20);

        return response()->json([
            'data' => collect($notifications->items())->map(fn (DatabaseNotification $n) => $this->present($n))->values(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'total' => $notifications->total(),
                'unread' => $request->user()->unreadNotifications()->count(),
            ],
        ]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return ApiResponse::success(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return ApiResponse::success(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return ApiResponse::success(['unread' => 0], 'Toutes les notifications sont lues.');
    }

    public function destroy(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->delete();

        return ApiResponse::success(null, 'Notification supprimée.');
    }

    public function preferences(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success(collect(NotificationCategory::cases())->map(fn (NotificationCategory $category) => [
            'category' => $category->value,
            'label' => $category->label(),
            'locked' => $category->isLocked(),
            'in_app' => true,
            'mail' => NotificationPreference::wants($user, $category, 'mail'),
            'sms' => NotificationPreference::wants($user, $category, 'sms'),
        ])->values());
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $request->validate([
            'preferences' => ['required', 'array', 'min:1'],
            'preferences.*.category' => ['required', Rule::enum(NotificationCategory::class)],
            'preferences.*.channel' => ['required', Rule::in(NotificationPreference::CHANNELS)],
            'preferences.*.enabled' => ['required', 'boolean'],
        ]);

        foreach ($request->input('preferences') as $item) {
            $category = NotificationCategory::from($item['category']);

            if ($category->isLocked()) {
                continue; // les alertes de sécurité restent actives
            }

            NotificationPreference::updateOrCreate(
                ['user_id' => $request->user()->id, 'category' => $category->value, 'channel' => $item['channel']],
                ['enabled' => (bool) $item['enabled']],
            );
        }

        return $this->preferences($request);
    }

    private function present(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'category' => $notification->data['category'] ?? null,
            'title' => $notification->data['title'] ?? '',
            'body' => $notification->data['body'] ?? '',
            'link' => $notification->data['link'] ?? null,
            'meta' => $notification->data['meta'] ?? [],
            'read' => $notification->read_at !== null,
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
