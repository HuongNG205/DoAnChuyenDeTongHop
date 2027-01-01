<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Đăng ký hợp lệ: tạo tài khoản khách hàng và đăng nhập luôn')]
    public function test_register_creates_a_customer_and_logs_in(): void
    {
        $this->post('/register', ['name' => 'Nguyễn An', 'email' => ' AN@Example.com ', 'password' => 'matkhau123'])
            ->assertRedirect(route('home'));

        $user = User::where('email', 'an@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('customer', $this->ghiNhan('Vai trò', $user->role));
        $this->assertDatabaseHas('activities', ['action' => 'register', 'notify_user_id' => $user->id]);
    }

    public static function invalidRegistrations(): array
    {
        return [
            'thiếu họ tên' => [['name' => ''], 'name'],
            'email sai định dạng' => [['email' => 'khong-phai-email'], 'email'],
            'email đã tồn tại' => [['email' => 'trung@example.com'], 'email'],
            'mật khẩu dưới 6 ký tự' => [['password' => '123'], 'password'],
        ];
    }

    #[TestDox('Đăng ký không hợp lệ bị từ chối')]
    #[DataProvider('invalidRegistrations')]
    public function test_invalid_registration_is_rejected(array $override, string $field): void
    {
        User::factory()->create(['email' => 'trung@example.com']);
        $data = array_merge(['name' => 'An', 'email' => 'moi@example.com', 'password' => 'matkhau123'], $override);

        $response = $this->from('/register')->post('/register', $data)->assertSessionHasErrors($field);
        $this->ghiNhanQuayLai($response, '/register');

        $this->assertGuest();
        $this->assertSame(1, $this->ghiNhan('Số tài khoản', User::count()));
    }

    public static function roleHomes(): array
    {
        return [
            'khách hàng' => ['customer', 'dashboard'],
            'nhân viên' => ['staff', 'staff.tickets.index'],
            'quản trị' => ['admin', 'staff.tickets.index'],
        ];
    }

    #[TestDox('Đăng nhập đúng và trang chủ chuyển theo vai trò')]
    #[DataProvider('roleHomes')]
    public function test_login_then_home_redirects_by_role(string $role, string $route): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->post('/login', ['email' => $user->email, 'password' => '123456'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertRedirect(route($route));
    }

    #[TestDox('Sai mật khẩu không đăng nhập được')]
    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $response = $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'sai-mat-khau'])->assertSessionHasErrors('email');
        $this->ghiNhanQuayLai($response, '/login');
        $this->assertGuest();
    }

    #[TestDox('Tài khoản bị khóa không đăng nhập được và thấy lý do')]
    public function test_blocked_user_cannot_log_in(): void
    {
        $user = User::factory()->blocked()->create(['blocked_reason' => 'Spam']);

        $response = $this->from('/login')->post('/login', ['email' => $user->email, 'password' => '123456'])->assertSessionHasErrors('email');
        $this->ghiNhanQuayLai($response, '/login');
        $this->assertGuest();
        $this->assertStringContainsString('Spam', session('errors')->first('email'));
    }

    #[TestDox('Tài khoản đã xóa không đăng nhập được')]
    public function test_deleted_user_cannot_log_in(): void
    {
        $user = User::factory()->create();
        $user->delete();

        $response = $this->from('/login')->post('/login', ['email' => $user->email, 'password' => '123456'])->assertSessionHasErrors('email');
        $this->ghiNhanQuayLai($response, '/login');
        $this->assertGuest();
    }

    #[TestDox('Sai 5 lần thì bị tạm khóa dù lần sau nhập đúng')]
    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['email' => $user->email, 'password' => 'sai']);
        }

        $response = $this->from('/login')->post('/login', ['email' => $user->email, 'password' => '123456'])->assertSessionHasErrors('email');
        $this->ghiNhanQuayLai($response, '/login');
        $this->assertGuest();
    }

    #[TestDox('Đăng xuất kết thúc phiên và ghi lịch sử')]
    public function test_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertDatabaseHas('activities', ['action' => 'logout', 'notify_user_id' => $user->id]);
    }

    public static function protectedPages(): array
    {
        return [['/dashboard'], ['/tickets'], ['/tickets/create'], ['/account']];
    }

    #[TestDox('Chưa đăng nhập bị chuyển về trang đăng nhập')]
    #[DataProvider('protectedPages')]
    public function test_guest_is_sent_to_login(string $uri): void
    {
        $this->get($uri)->assertRedirect(route('login'));
    }
}
