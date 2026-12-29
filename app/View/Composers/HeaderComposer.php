<?php

namespace App\View\Composers;

use App\Models\Activity;
use App\Models\StaffNotification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Dữ liệu chuông thông báo cho partial.header.
 * Mọi user: bảng activities. Staff/admin: thêm bảng staff_notifications.
 */
class HeaderComposer
{
    private const LIMIT = 10;

    public function compose(View $view): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return;
        }

        $sources = [Activity::where('notify_user_id', $user->id)->whereNotNull('message')];

        if ($user->isStaff()) {
            $sources[] = StaffNotification::where('user_id', $user->id);
        }

        $unread = 0;
        $items = collect();

        foreach ($sources as $query) {
            $unread += (clone $query)->where('is_read', false)->count();
            // concat (không dùng merge): hai bảng có thể trùng id.
            $items = $items->concat(
                $query->with('ticket')->latest('created_at')->latest('id')->limit(self::LIMIT)->get()->all()
            );
        }

        $view->with([
            'unreadCount' => $unread,
            'headerNotifications' => $items->sortByDesc('created_at')->take(self::LIMIT)->values(),
        ]);
    }
}
