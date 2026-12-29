<?php

namespace App\Services;

use App\Models\Reply;
use App\Models\StaffNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class StaffNotificationService
{
    private const LOW_RATING = 2;

    /** Ticket mới => toàn bộ staff/admin đang hoạt động. */
    public function newTicket(Ticket $ticket): void
    {
        $this->push(
            $this->staffIds(),
            $ticket,
            'new_ticket',
            "Ticket mới {$ticket->track_id}: ".Str::limit($ticket->title, 60)
        );
    }

    /** Khách phản hồi => người đã xử lý ticket; chưa ai xử lý thì báo tất cả. */
    public function customerReplied(Ticket $ticket): void
    {
        $this->push(
            $this->handlerIds($ticket),
            $ticket,
            'customer_reply',
            "Khách hàng đã phản hồi ticket {$ticket->track_id}."
        );
    }

    /** Đánh giá => người đã xử lý; điểm thấp thì báo thêm admin. */
    public function rated(Ticket $ticket, int $stars): void
    {
        $ids = $this->handlerIds($ticket);

        if ($stars <= self::LOW_RATING) {
            $ids = $ids->merge($this->activeUsers(['admin']))->unique();
        }

        $this->push($ids, $ticket, 'rating', "Ticket {$ticket->track_id} được đánh giá {$stars} sao.");
    }

    public function ratingRemoved(Ticket $ticket): void
    {
        StaffNotification::where('ticket_id', $ticket->id)->where('type', 'rating')->delete();
    }

    /** Đã có người tiếp nhận => tắt báo "ticket mới" của mọi người. */
    public function handled(Ticket $ticket): void
    {
        StaffNotification::where('ticket_id', $ticket->id)
            ->where('type', 'new_ticket')
            ->update(['is_read' => true]);
    }

    public function ticketDeleted(Ticket $ticket): void
    {
        StaffNotification::where('ticket_id', $ticket->id)->delete();
    }

    public function markTicketRead(User $user, Ticket $ticket): void
    {
        StaffNotification::where('user_id', $user->id)
            ->where('ticket_id', $ticket->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function markAllRead(User $user): void
    {
        StaffNotification::where('user_id', $user->id)->where('is_read', false)->update(['is_read' => true]);
    }

    private function staffIds(): Collection
    {
        $roles = array_filter(Rbac::roles(), fn (string $role) => Rbac::roleHas($role, 'tickets.view_any'));

        return $this->activeUsers($roles);
    }

    private function activeUsers(array $roles): Collection
    {
        return User::whereIn('role', $roles)->where('is_blocked', false)->pluck('id');
    }

    private function handlerIds(Ticket $ticket): Collection
    {
        $staff = $this->staffIds();
        $handlers = Reply::where('ticket_id', $ticket->id)->whereIn('user_id', $staff)->distinct()->pluck('user_id');

        return $handlers->isNotEmpty() ? $handlers : $staff;
    }

    /** Gộp: thông báo chưa đọc cùng ticket, cùng loại được thay bằng bản mới nhất. */
    private function push(Collection $userIds, Ticket $ticket, string $type, string $message): void
    {
        if ($userIds->isEmpty()) {
            return;
        }

        StaffNotification::where('ticket_id', $ticket->id)
            ->where('type', $type)
            ->where('is_read', false)
            ->whereIn('user_id', $userIds)
            ->delete();

        $now = now();

        StaffNotification::insert($userIds->map(fn ($id) => [
            'user_id' => $id,
            'ticket_id' => $ticket->id,
            'type' => $type,
            'message' => $message,
            'is_read' => false,
            'created_at' => $now,
        ])->values()->all());
    }
}
