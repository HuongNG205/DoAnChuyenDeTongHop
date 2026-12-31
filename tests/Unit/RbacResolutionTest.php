<?php

namespace Tests\Unit;

use App\Support\Rbac;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Kiểm tra LOGIC tính quyền của lớp Rbac bằng cấu hình giả (không đụng config/rbac.php thật).
 * (RbacConfigTest kiểm tra bảng quyền thật; file này kiểm tra thuật toán kế thừa.)
 */
class RbacResolutionTest extends TestCase
{
    #[TestDox('Kế thừa quyền không trùng, chịu được vòng lặp')]
    public function test_permissions_are_inherited_without_duplicates_and_circular_extends_is_safe(): void
    {
        config()->set('rbac.roles', [
            'base' => ['permissions' => ['a.view', 'a.edit']],
            'mid' => ['extends' => ['base'], 'permissions' => ['b.view', 'a.view']],  // a.view trùng với base
            'top' => ['extends' => ['mid'], 'permissions' => ['c.manage']],           // kế thừa hai cấp
            'x' => ['extends' => ['y'], 'permissions' => ['x.do']],                   // x <-> y kế thừa vòng tròn
            'y' => ['extends' => ['x'], 'permissions' => ['y.do']],
        ]);

        // Kế thừa nhiều cấp, mỗi quyền chỉ xuất hiện một lần.
        $top = $this->ghiNhan('Quyền của vai trò top', Rbac::permissionsOf('top'));
        $this->assertEqualsCanonicalizing(['a.view', 'a.edit', 'b.view', 'c.manage'], $top);
        $this->assertSame(array_values(array_unique($top)), $top);

        // Vai trò cha không nhận quyền của vai trò con.
        $this->assertTrue(Rbac::roleHas('top', 'a.edit'));
        $this->assertFalse(Rbac::roleHas('base', 'c.manage'));

        // Kế thừa vòng tròn không gây lặp vô hạn, vẫn gộp đủ quyền của cả hai vai trò.
        $this->assertEqualsCanonicalizing(['x.do', 'y.do'], Rbac::permissionsOf('x'));
    }
}
