<?php

namespace Tests\Unit;

use App\Models\Activity;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Unit test mức service (có database): quản lý tài khoản của admin. */
class UserServiceTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Đổi vai trò ghi rõ người đổi, vai trò cũ và mới')]
    public function test_changing_a_role_is_audited_with_actor_and_old_and_new_role_labels(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Quản Trị Một']);
        $target = User::factory()->create(); // customer

        $updated = app(UserService::class)->update($target, ['role' => 'staff'], $admin);

        // Vai trò mới được lưu (role không mass-assignable nhưng service gán tường minh).
        $this->assertSame('staff', $updated->fresh()->role);

        // Ghi lịch sử riêng "Đổi vai trò" (không gộp vào "Cập nhật tài khoản"), nêu rõ ai đổi, từ gì sang gì.
        $audit = Activity::where('action', 'change_role')->where('notify_user_id', $target->id)->first();
        $this->assertNotNull($audit);
        $this->ghiNhan('Thông báo đổi vai trò', $audit->message);
        $this->assertStringContainsString('Quản Trị Một', $audit->message);
        $this->assertStringContainsString(config('helpdesk.roles.customer'), $audit->message);
        $this->assertStringContainsString(config('helpdesk.roles.staff'), $audit->message);
        $this->assertDatabaseMissing('activities', ['action' => 'update_account', 'notify_user_id' => $target->id]);

        // Gửi lại đúng vai trò hiện tại thì không có gì thay đổi => không ghi thêm dòng lịch sử.
        app(UserService::class)->update($target->fresh(), ['role' => 'staff'], $admin);
        $this->assertSame(1, Activity::where('action', 'change_role')->count());
    }
}
