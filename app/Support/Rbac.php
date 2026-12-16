<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Đọc config/rbac.php và đăng ký mỗi quyền thành một Gate, nhờ đó dùng thống nhất ở mọi nơi:
 *   route:    ->middleware('can:users.manage')
 *   blade:    @can('users.manage')
 *   code:     $user->can('users.manage')   hoặc   $user->hasPermission('users.manage')
 */
final class Rbac
{
    /** Danh mục quyền: tên quyền => mô tả. */
    public static function catalog(): array
    {
        return config('rbac.permissions', []);
    }

    /** Tên các vai trò đã khai báo. */
    public static function roles(): array
    {
        return array_keys(config('rbac.roles', []));
    }

    /** Toàn bộ quyền của một vai trò (đã gộp quyền kế thừa). Vai trò lạ / null => không có quyền nào. */
    public static function permissionsOf(?string $role): array
    {
        return array_values(array_unique(self::resolve($role, [])));
    }

    public static function roleHas(?string $role, string $permission): bool
    {
        return in_array($permission, self::permissionsOf($role), true);
    }

    /** Đăng ký mỗi quyền trong danh mục thành một Gate (gọi từ AppServiceProvider::boot). */
    public static function register(): void
    {
        foreach (array_keys(self::catalog()) as $permission) {
            // "?User": cho phép gọi với khách chưa đăng nhập (kết quả luôn là false).
            Gate::define($permission, fn (?User $user): bool => $user?->hasPermission($permission) ?? false);
        }
    }

    private static function resolve(?string $role, array $visited): array
    {
        $definition = $role === null ? null : config('rbac.roles')[$role] ?? null;

        if ($definition === null || in_array($role, $visited, true)) { // chặn vòng lặp kế thừa
            return [];
        }

        $visited[] = $role;
        $permissions = $definition['permissions'] ?? [];

        foreach ($definition['extends'] ?? [] as $parent) {
            $permissions = array_merge($permissions, self::resolve($parent, $visited));
        }

        return $permissions;
    }
}
