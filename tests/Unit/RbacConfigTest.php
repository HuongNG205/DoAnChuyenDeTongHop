<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Kiểm tra bản thân bảng phân quyền (config/rbac.php): không cần database.
 * Bắt các lỗi hay gặp: gõ sai tên quyền, thiếu vai trò, vô tình cấp thừa quyền cho customer.
 */
class RbacConfigTest extends TestCase
{
    private function userWith(string $role, bool $blocked = false): User
    {
        return (new User)->forceFill(['role' => $role, 'is_blocked' => $blocked]);
    }

    #[TestDox('Vai trò khớp giữa hai file cấu hình')]
    public function test_roles_in_rbac_match_role_labels_in_helpdesk_config(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(config('helpdesk.roles')), $this->ghiNhan('Các vai trò', Rbac::roles()));
    }

    #[TestDox('Mọi quyền được gán đều đã khai báo')]
    public function test_every_assigned_permission_is_declared_in_catalog(): void
    {
        $catalog = array_keys(Rbac::catalog());

        foreach (config('rbac.roles') as $role => $definition) {
            foreach ($definition['permissions'] ?? [] as $permission) {
                $this->assertContains($permission, $catalog, "Vai trò {$role} dùng quyền chưa khai báo: {$permission}");
            }
        }
    }

    #[TestDox('Kế thừa trỏ tới vai trò có thật')]
    public function test_every_extends_points_to_an_existing_role(): void
    {
        foreach (config('rbac.roles') as $role => $definition) {
            foreach ($definition['extends'] ?? [] as $parent) {
                $this->assertArrayHasKey($parent, config('rbac.roles'), "Vai trò {$role} kế thừa vai trò không tồn tại: {$parent}");
            }
        }
    }

    #[TestDox('Admin có đủ quyền của nhân viên')]
    public function test_admin_has_every_permission_of_staff(): void
    {
        foreach (Rbac::permissionsOf('staff') as $permission) {
            $this->assertTrue(Rbac::roleHas('admin', $permission), "Admin thiếu quyền của staff: {$permission}");
        }
    }

    #[TestDox('Khách hàng không có quyền quản lý')]
    public function test_customer_has_no_management_permission(): void
    {
        $management = [
            'tickets.view_any', 'tickets.reply_any', 'tickets.update', 'tickets.update_content',
            'tickets.delete_any', 'stats.view', 'users.manage', 'activities.manage',
        ];

        foreach ($management as $permission) {
            $this->assertFalse(Rbac::roleHas('customer', $permission), "Customer không được có quyền {$permission}");
        }
    }

    #[TestDox('Nhân viên không có quyền sửa nội dung và quản lý người dùng')]
    public function test_staff_cannot_edit_ticket_content_or_manage_users(): void
    {
        foreach (['tickets.update_content', 'users.manage', 'activities.manage', 'tickets.create'] as $permission) {
            $this->assertFalse(Rbac::roleHas('staff', $permission), "Staff không được có quyền {$permission}");
        }
    }

    #[TestDox('Vai trò lạ không có quyền')]
    public function test_unknown_or_missing_role_has_no_permission(): void
    {
        $this->assertSame([], Rbac::permissionsOf(null));
        $this->assertSame([], Rbac::permissionsOf('hacker'));
        $this->assertFalse($this->userWith('hacker')->hasPermission('tickets.create'));
    }

    #[TestDox('Tài khoản bị khóa không có quyền nào')]
    public function test_blocked_user_has_no_permission_even_if_role_is_admin(): void
    {
        $blockedAdmin = $this->userWith('admin', blocked: true);

        foreach (array_keys(Rbac::catalog()) as $permission) {
            $this->assertFalse($blockedAdmin->hasPermission($permission), "Tài khoản bị chặn vẫn có quyền {$permission}");
        }
    }

    #[TestDox('Gate đúng bảng phân quyền và từ chối khách')]
    public function test_gate_follows_the_permission_map_and_denies_guests(): void
    {
        $this->assertTrue(Gate::forUser($this->userWith('admin'))->allows('users.manage'));
        $this->assertFalse(Gate::forUser($this->userWith('staff'))->allows('users.manage'));
        $this->assertTrue(Gate::forUser($this->userWith('customer'))->allows('tickets.create'));
        $this->assertFalse(Gate::forUser($this->userWith('admin'))->allows('tickets.create'));
        $this->assertFalse(Gate::allows('users.manage')); // khách chưa đăng nhập
    }

    #[TestDox('Không gán được vai trò qua mass assignment')]
    public function test_role_cannot_be_set_through_mass_assignment(): void
    {
        $user = (new User)->fill(['name' => 'A', 'role' => 'admin', 'is_blocked' => true]);

        $this->assertSame('customer', $this->ghiNhan('Vai trò sau khi fill', $user->role));
        $this->assertFalse($user->is_blocked);
    }

    #[TestDox('Nhãn trạng thái đã kết thúc được ghi thống nhất')]
    public function test_closed_status_label_follows_the_same_wording(): void
    {
        $this->ghiNhan('Mong đợi', 'Đã đóng');
        $label = $this->ghiNhan('Đầu ra thực tế', config('helpdesk.status.closed'));

        $this->assertSame('Đã đóng', $label);
    }
}
