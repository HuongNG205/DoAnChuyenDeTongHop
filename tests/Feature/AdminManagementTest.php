<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Quản Trị', 'email' => 'admin@example.com']);
        $this->actingAs($this->admin);
    }

    #[TestDox('Tìm người dùng theo tên')]
    public function test_search_users(): void
    {
        User::factory()->create(['name' => 'Trần Bình', 'email' => 'binh@example.com']);

        $users = $this->get('/admin/users?q=binh@')->assertOk()->viewData('users');

        $this->assertSame(['binh@example.com'], $this->ghiNhan('Kết quả tìm', $users->pluck('email')->all()));
    }

    #[TestDox('Khóa rồi mở khóa tài khoản, lý do được lưu và xóa đúng')]
    public function test_block_and_unblock(): void
    {
        $user = User::factory()->create();

        $this->put("/admin/users/{$user->id}", ['is_blocked' => 1, 'blocked_reason' => 'Spam'])->assertRedirect();
        $this->assertTrue($user->fresh()->is_blocked);
        $this->assertSame('Spam', $this->ghiNhan('Lý do', $user->fresh()->blocked_reason));

        $this->put("/admin/users/{$user->id}", ['is_blocked' => 0])->assertRedirect();
        $this->assertFalse($user->fresh()->is_blocked);
        $this->assertNull($user->fresh()->blocked_reason);
        $this->assertDatabaseHas('activities', ['action' => 'unblock_user', 'notify_user_id' => $user->id]);
    }

    #[TestDox('Không được đổi email trùng người khác')]
    public function test_email_must_be_unique(): void
    {
        $user = User::factory()->create();

        $this->put("/admin/users/{$user->id}", ['email' => 'ADMIN@example.com'])->assertSessionHasErrors('email');
    }

    #[TestDox('Xóa người dùng là xóa mềm')]
    public function test_delete_user(): void
    {
        $user = User::factory()->create();

        $this->delete("/admin/users/{$user->id}")->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    #[TestDox('Admin không tự khóa hoặc tự xóa chính mình')]
    public function test_admin_cannot_block_or_delete_self(): void
    {
        $this->put("/admin/users/{$this->admin->id}", ['is_blocked' => 1])->assertSessionHasErrors('is_blocked');
        $this->delete("/admin/users/{$this->admin->id}")->assertSessionHasErrors('user');

        $this->assertNotSoftDeleted('users', ['id' => $this->admin->id]);
    }

    #[TestDox('Xem và xóa một dòng lịch sử hoạt động')]
    public function test_activity_log(): void
    {
        $activity = Activity::factory()->create(['action' => 'login', 'notify_user_id' => $this->admin->id]);

        $this->get('/admin/activities')->assertOk();
        $this->delete("/admin/activities/{$activity->id}")->assertRedirect();

        $this->assertSoftDeleted('activities', ['id' => $activity->id]);
    }
}
