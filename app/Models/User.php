<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
// use Database\Factories\UserFactory;
use App\Support\ListParams;
use App\Support\Rbac;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    // 'role', 'is_blocked', 'blocked_reason' CỐ Ý không nằm trong $fillable: chống mass-assignment nâng quyền
    // (ví dụ User::create($request->all()) với role=admin). Chỉ UserService (admin) được gán tường minh.
    protected $fillable = ['name', 'email', 'password'];

    // Giá trị mặc định (khớp mặc định của cột trong DB): tài khoản mới luôn là customer, không bị chặn.
    protected $attributes = [
        'role' => 'customer',
        'is_blocked' => false,
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $table = 'users';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // 'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_blocked' => 'boolean',
        ];
    }

    // ---------- Phân quyền (RBAC) - xem config/rbac.php ----------

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * Vai trò của user có quyền $permission không? (tài khoản bị chặn thì không có quyền nào).
     * Đây là hàm duy nhất để hỏi quyền; Policy, middleware "can:" và @can đều đi qua đây.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->is_blocked) {
            return false;
        }

        return Rbac::roleHas($this->role, $permission);
    }

    /**
     * CHỈ dùng để chọn giao diện / trang điều hướng (ví dụ về danh sách nào sau khi đăng nhập).
     * KHÔNG dùng để quyết định quyền: hãy dùng hasPermission() / can().
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /** Xem ghi chú ở isAdmin(): chỉ để điều hướng / giao diện, không dùng để phân quyền. */
    public function isStaff(): bool
    {
        return $this->hasRole('staff', 'admin');
    }

    /** Ticket do user này tạo (khách hàng). */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'customer_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /** Thông báo gửi tới user này. */
    public function notifications(): HasMany
    {
        return $this->hasMany(Activity::class, 'notify_user_id');
    }

    /** Bộ lọc danh sách user: role, status (0 hoạt động | 1 đã chặn), created_from, created_to. */
    public function scopeFilterBy(Builder $query, array $f): Builder
    {
        $role = ListParams::in($f['role'] ?? null, array_keys(config('helpdesk.roles')));
        $status = ListParams::in($f['status'] ?? null, array_keys(config('helpdesk.user_status')));
        $from = ListParams::date($f['created_from'] ?? null);
        $to = ListParams::date($f['created_to'] ?? null);

        return $query
            ->when($role !== null, fn ($q) => $q->where('role', $role))
            ->when($status !== null, fn ($q) => $q->where('is_blocked', (int) $status))
            ->when($from !== null, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to !== null, fn ($q) => $q->whereDate('created_at', '<=', $to));
    }

    /** Sắp xếp danh sách user (khóa: id, name, email, role, status, created_at). */
    public function scopeSortedBy(Builder $query, ?string $key, ?string $dir, string $defaultKey = 'id', string $defaultDir = 'asc'): Builder
    {
        return ListParams::sort($query, $key, $dir, [
            'id' => 'id',
            'name' => 'name',
            'email' => 'email',
            'role' => 'role',
            'status' => 'is_blocked',
            'created_at' => 'created_at',
        ], $defaultKey, $defaultDir);
    }
}
