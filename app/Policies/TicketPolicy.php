<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

/**
 * Quy ước: Policy KHÔNG so sánh tên vai trò. Hai lớp kiểm tra:
 *   1) Quyền theo vai trò  -> $user->hasPermission('...')   (khai báo ở config/rbac.php)
 *   2) Ràng buộc theo bản ghi (chủ ticket? trạng thái?) -> viết tại đây (row-level)
 */
class TicketPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Xem chi tiết ticket. $user có thể null (khách chưa đăng nhập).
     * - Ticket đã đóng: công khai, ai cũng xem được (chỉ xem, không tương tác).
     * - Ticket chưa đóng: người có quyền xem mọi ticket, hoặc chủ ticket có quyền xem ticket của mình.
     */
    public function view(?User $user, Ticket $ticket): bool
    {
        if ($ticket->status === 'closed') {
            return true;
        }

        return $user !== null && ($user->hasPermission('tickets.view_any') || $this->owns($user, 'tickets.view_own', $ticket));
    }

    /**
     * Tạo ticket (theo config/rbac.php, chỉ customer: staff/admin xử lý ticket, không tạo).
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('tickets.create');
    }

    /**
     * Trả lời ticket: ticket chưa đóng, và (có quyền phản hồi mọi ticket, hoặc là chủ ticket có quyền phản hồi ticket của mình).
     */
    public function reply(User $user, Ticket $ticket): bool
    {
        return $ticket->status !== 'closed'
            && ($user->hasPermission('tickets.reply_any') || $this->owns($user, 'tickets.reply_own', $ticket));
    }

    /**
     * Cập nhật ticket (trạng thái, mức ưu tiên): quyền tickets.update (staff/admin).
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission('tickets.update');
    }

    /**
     * Sửa tiêu đề / nội dung ticket: nhân viên (staff) bị cấm vì đó là nội dung của khách hàng;
     * chỉ vai trò có quyền tickets.update_content (admin) được sửa.
     */
    public function updateContent(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission('tickets.update_content');
    }

    /**
     * Đánh giá ticket (thêm / sửa / xóa): chủ ticket có quyền tickets.rate_own,
     * và ticket đang giải quyết, đã giải quyết hoặc đã đóng (ticket mới chưa được đánh giá).
     * Đánh giá khi ticket đang giải quyết sẽ chuyển ticket sang "đã giải quyết" (xem TicketService::rate).
     */
    public function rate(User $user, Ticket $ticket): bool
    {
        return $this->owns($user, 'tickets.rate_own', $ticket)
            && in_array($ticket->status, ['in_progress', 'solved', 'closed'], true);
    }

    /**
     * Xóa ticket: có quyền xóa mọi ticket, hoặc là chủ ticket có quyền xóa ticket của mình.
     * (Muốn customer không được tự xóa ticket: bỏ 'tickets.delete_own' khỏi vai trò customer trong config/rbac.php.)
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission('tickets.delete_any') || $this->owns($user, 'tickets.delete_own', $ticket);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /** Có quyền $permission VÀ là chủ ticket (ràng buộc theo từng bản ghi). */
    private function owns(User $user, string $permission, Ticket $ticket): bool
    {
        return $user->hasPermission($permission) && $user->id === $ticket->customer_id;
    }
}
