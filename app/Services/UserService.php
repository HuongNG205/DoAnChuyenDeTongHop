<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Quản lý tài khoản của admin: cập nhật (thông tin, vai trò, chặn / bỏ chặn) và xóa. */
class UserService
{
    public function __construct(private ActivityService $activities)
    {
    }

    /**
     * @param  array{name?: string, email?: string, role?: string, is_blocked?: bool|int|string, blocked_reason?: ?string}  $data
     * @param  User|null  $actor  Quản trị viên thực hiện (để ghi rõ "ai đổi vai trò cho ai" vào lịch sử)
     */
    public function update(User $user, array $data, ?User $actor = null): User
    {
        $user->fill(Arr::only($data, ['name', 'email']));

        // role / is_blocked không nằm trong $fillable (chống nâng quyền qua mass-assignment) nên gán tường minh.
        // Dữ liệu đã được UpdateUserRequest kiểm tra: chỉ admin (users.manage), vai trò nằm trong danh sách hợp lệ.
        if (array_key_exists('role', $data)) {
            $user->role = $data['role'];
        }
        if (array_key_exists('is_blocked', $data)) {
            $user->is_blocked = $data['is_blocked'];
        }

        if ($user->is_blocked) {
            if (array_key_exists('blocked_reason', $data)) {
                $user->blocked_reason = $data['blocked_reason'];
            }
        } else {
            $user->blocked_reason = null; // bỏ chặn thì xóa lý do
        }

        if (! $user->isDirty()) {
            return $user;
        }

        return DB::transaction(function () use ($user, $actor) {
            $blockChanged = $user->isDirty('is_blocked');
            $roleChanged = $user->isDirty('role');
            $oldRole = $user->getOriginal('role');
            $profileChanged = $user->isDirty(['name', 'email']);

            $user->save();

            if ($blockChanged) {
                $this->activities->record($user->is_blocked ? 'block_user' : 'unblock_user', null, $user);

                if ($user->is_blocked) {
                    $this->revokeSessions($user); // đang đăng nhập thì bị đăng xuất ngay
                }
            }

            if ($profileChanged) {
                $this->activities->record('update_account', null, $user);
            }

            // Đổi vai trò là thay đổi quyền => luôn ghi lại (ai đổi, đổi từ gì sang gì). Quyền mới có hiệu lực ngay
            // ở request kế tiếp vì vai trò được đọc từ database mỗi lần.
            if ($roleChanged) {
                $this->activities->record('change_role', null, $user, $this->roleChangeMessage($actor, $oldRole, $user->role));
            }

            return $user;
        });
    }

    /** Xóa mềm tài khoản (ticket, phản hồi, đánh giá của user được giữ lại). */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->activities->record('delete_user', null, $user);

            $user->delete();
            $this->revokeSessions($user);
        });
    }

    private function roleChangeMessage(?User $actor, ?string $from, string $to): string
    {
        $fromLabel = config("helpdesk.roles.{$from}", (string) $from);
        $toLabel = config("helpdesk.roles.{$to}", $to);
        $who = $actor ? "Quản trị viên {$actor->name}" : 'Quản trị viên';

        return "{$who} đã đổi vai trò của bạn từ “{$fromLabel}” sang “{$toLabel}”.";
    }

    /** Hủy mọi phiên đăng nhập của user (chỉ có tác dụng khi SESSION_DRIVER=database). */
    private function revokeSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
