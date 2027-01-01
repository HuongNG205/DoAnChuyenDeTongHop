<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Kiểm thử phân quyền qua HTTP: mỗi quy tắc đều có cả trường hợp "được phép" lẫn "bị từ chối".
 */
class RbacAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake(); // các luồng ticket có gửi email
    }

    private function userOf(string $role): ?User
    {
        return match ($role) {
            'guest' => null,
            'customer' => User::factory()->create(),
            'staff' => User::factory()->staff()->create(),
            'admin' => User::factory()->admin()->create(),
        };
    }

    private function actAs(?User $user): static
    {
        return $user ? $this->actingAs($user) : $this;
    }

    private function assertReachable(TestResponse $response): void
    {
        $this->assertNotSame(403, $response->getStatusCode(), 'Bị từ chối (403) dù đáng lẽ được phép.');
        $this->assertFalse($response->isRedirect(route('login')), 'Bị chuyển về trang đăng nhập dù đã đăng nhập.');
    }

    // ------------------------------------------------------------------
    // 1) Ma trận route x vai trò
    // ------------------------------------------------------------------

    public static function routeMatrix(): array
    {
        $routes = [
            // [method, uri, các vai trò được phép]
            ['get', '/staff/tickets', ['staff', 'admin']],
            ['get', '/staff/stats', ['staff', 'admin']],
            ['get', '/staff/stats/export', ['staff', 'admin']],
            ['get', '/admin/users', ['admin']],
            ['get', '/admin/users/{user}/edit', ['admin']],
            ['put', '/admin/users/{user}', ['admin']],
            ['delete', '/admin/users/{user}', ['admin']],
            ['get', '/admin/activities', ['admin']],
            ['delete', '/admin/activities/{activity}', ['admin']],
        ];

        $cases = [];
        foreach ($routes as [$method, $uri, $allowedRoles]) {
            foreach (['guest', 'customer', 'staff', 'admin'] as $role) {
                $cases["{$role} {$method} {$uri}"] = [$role, $method, $uri, in_array($role, $allowedRoles, true)];
            }
        }

        return $cases;
    }

    #[DataProvider('routeMatrix')]
    #[TestDox('Truy cập trang quản trị theo vai trò')]
    public function test_route_access_by_role(string $role, string $method, string $uri, bool $allowed): void
    {
        $target = User::factory()->create();
        $activity = Activity::factory()->create();
        $uri = str_replace(['{user}', '{activity}'], [$target->id, $activity->id], $uri);

        $response = $this->actAs($this->userOf($role))->call(strtoupper($method), $uri);

        if ($allowed) {
            $this->assertReachable($response);
        } elseif ($role === 'guest') {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
    }

    #[TestDox('Nhân viên bị khóa mất quyền ngay')]
    public function test_blocked_staff_loses_access_immediately(): void
    {
        $blockedStaff = User::factory()->staff()->blocked()->create();

        $this->actingAs($blockedStaff)->get('/staff/tickets')->assertForbidden();
    }

    // ------------------------------------------------------------------
    // 2) Quyền theo từng bản ghi (row-level) trên ticket
    // ------------------------------------------------------------------

    #[TestDox('Ticket đang mở chỉ chủ ticket và nhân viên xem được')]
    public function test_open_ticket_is_visible_only_to_owner_and_staff(): void
    {
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->create(['customer_id' => $owner->id, 'status' => 'new']);

        $this->get("/tickets/{$ticket->id}")->assertForbidden();                                  // khách
        $this->actingAs(User::factory()->create())->get("/tickets/{$ticket->id}")->assertForbidden(); // customer khác
        $this->actingAs($owner)->get("/tickets/{$ticket->id}")->assertOk();
        $this->actingAs(User::factory()->staff()->create())->get("/tickets/{$ticket->id}")->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get("/tickets/{$ticket->id}")->assertOk();
    }

    #[TestDox('Ticket đã đóng là công khai')]
    public function test_closed_ticket_is_public(): void
    {
        $ticket = Ticket::factory()->status('closed')->create();

        $this->get("/tickets/{$ticket->id}")->assertOk();
    }

    #[TestDox('Chỉ khách hàng tạo được ticket')]
    public function test_only_customer_can_create_ticket(): void
    {
        $payload = ['title' => 'Không vào được hệ thống', 'priority' => 'medium', 'message' => '<p>Nội dung cần hỗ trợ</p>'];

        $this->actingAs(User::factory()->staff()->create())->post('/tickets', $payload)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post('/tickets', $payload)->assertForbidden();

        $customer = User::factory()->create();
        $this->actingAs($customer)->post('/tickets', $payload)->assertRedirect();
        $this->assertDatabaseHas('tickets', ['customer_id' => $customer->id, 'title' => 'Không vào được hệ thống']);
    }

    #[TestDox('Khách không đổi được trạng thái, nhân viên đổi được')]
    public function test_customer_cannot_update_ticket_but_staff_can_change_status(): void
    {
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->create(['customer_id' => $owner->id, 'status' => 'new']);

        $this->actingAs($owner)->put("/tickets/{$ticket->id}", ['status' => 'closed'])->assertForbidden();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'new']);

        $this->actingAs(User::factory()->staff()->create())
            ->put("/tickets/{$ticket->id}", ['status' => 'in_progress'])
            ->assertRedirect();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'in_progress']);
    }

    #[TestDox('Nhân viên không sửa được nội dung, admin sửa được')]
    public function test_staff_cannot_edit_ticket_content_but_admin_can(): void
    {
        $ticket = Ticket::factory()->create(['title' => 'Tiêu đề gốc']);

        $this->actingAs(User::factory()->staff()->create())
            ->put("/tickets/{$ticket->id}", ['title' => 'Staff sửa lén'])
            ->assertSessionHasErrors('title');
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'title' => 'Tiêu đề gốc']);

        $this->actingAs(User::factory()->admin()->create())
            ->put("/tickets/{$ticket->id}", ['title' => 'Admin chỉnh sửa'])
            ->assertRedirect();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'title' => 'Admin chỉnh sửa']);
    }

    #[TestDox('Chỉ chủ ticket được đánh giá')]
    public function test_only_the_owner_customer_can_rate_an_active_ticket(): void
    {
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->status('in_progress')->create(['customer_id' => $owner->id]);

        $this->actingAs(User::factory()->create())->post("/tickets/{$ticket->id}/rating", ['stars' => 5])->assertForbidden();
        $this->actingAs(User::factory()->staff()->create())->post("/tickets/{$ticket->id}/rating", ['stars' => 5])->assertForbidden();
        $this->assertDatabaseMissing('ratings', ['ticket_id' => $ticket->id]);

        $this->actingAs($owner)->post("/tickets/{$ticket->id}/rating", ['stars' => 5])->assertRedirect();
        $this->assertDatabaseHas('ratings', ['ticket_id' => $ticket->id, 'stars' => 5]);
    }

    #[TestDox('Không đánh giá được ticket chờ giải quyết')]
    public function test_owner_cannot_rate_a_ticket_that_is_still_new(): void
    {
        $owner = User::factory()->create();
        $ticket = Ticket::factory()->create(['customer_id' => $owner->id, 'status' => 'new']);

        $this->actingAs($owner)->post("/tickets/{$ticket->id}/rating", ['stars' => 5])->assertForbidden();
    }

    #[TestDox('Khách không xóa được ticket người khác, nhân viên xóa được')]
    public function test_customer_cannot_delete_someone_elses_ticket_but_staff_can(): void
    {
        $ticket = Ticket::factory()->create();

        $this->actingAs(User::factory()->create())->delete("/tickets/{$ticket->id}")->assertForbidden();
        $this->assertNotSoftDeleted('tickets', ['id' => $ticket->id]);

        $this->actingAs(User::factory()->staff()->create())->delete("/tickets/{$ticket->id}")->assertRedirect();
        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
    }

    // ------------------------------------------------------------------
    // 3) Chống nâng quyền và ghi nhật ký đổi vai trò
    // ------------------------------------------------------------------

    #[TestDox('Đăng ký không tự gán được vai trò admin')]
    public function test_registration_ignores_a_role_field_sent_by_the_client(): void
    {
        $this->post('/register', [
            'name' => 'Kẻ gian',
            'email' => 'kegian@example.com',
            'password' => 'matkhau123',
            'role' => 'admin',
            'is_blocked' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'kegian@example.com', 'role' => 'customer']);
    }

    #[TestDox('Admin đổi vai trò và được ghi lịch sử')]
    public function test_admin_can_change_a_role_and_the_change_is_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)->put("/admin/users/{$target->id}", ['role' => 'staff'])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'staff']);
        $this->assertDatabaseHas('activities', ['action' => 'change_role', 'notify_user_id' => $target->id]);
    }

    #[TestDox('Vai trò mới có hiệu lực ngay ở request sau')]
    public function test_new_role_takes_effect_on_the_next_request(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create(); // customer

        $this->actingAs($target)->get('/staff/tickets')->assertForbidden();
        $this->actingAs($admin)->put("/admin/users/{$target->id}", ['role' => 'staff']);

        $this->actingAs($target->fresh())->get('/staff/tickets')->assertOk();
    }

    #[TestDox('Admin không tự đổi vai trò của mình')]
    public function test_admin_cannot_change_own_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['role' => 'staff'])->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    #[TestDox('Nhân viên và khách không đổi được vai trò')]
    public function test_staff_and_customer_cannot_change_roles(): void
    {
        $target = User::factory()->create();

        $this->actingAs(User::factory()->staff()->create())->put("/admin/users/{$target->id}", ['role' => 'admin'])->assertForbidden();
        $this->actingAs(User::factory()->create())->put("/admin/users/{$target->id}", ['role' => 'admin'])->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $target->id, 'role' => 'customer']);
    }

    #[TestDox('Trang báo không có quyền bằng tiếng Việt và có lối quay về')]
    public function test_forbidden_page_is_in_vietnamese_with_a_way_back(): void
    {
        $this->ghiNhan('Mong đợi', 'Trang 403 tiếng Việt, có liên kết “Về trang chủ”');
        $response = $this->actingAs(User::factory()->create())->get('/admin/users')->assertForbidden();

        $text = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<(style|script)\b.*?</\1>#s', '', $response->getContent()))));
        $this->ghiNhan('Đầu ra thực tế', $text);

        $response->assertSee('Bạn không có quyền')->assertSee('Về trang chủ');
    }
}
