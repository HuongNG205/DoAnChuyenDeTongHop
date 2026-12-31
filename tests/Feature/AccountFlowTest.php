<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AccountFlowTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Đổi tên tài khoản thành công, không đổi được vai trò')]
    public function test_update_profile_name_only(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/account', ['name' => '  Tên   Mới ', 'role' => 'admin'])
            ->assertRedirect(route('account.edit'));

        $this->assertSame('Tên Mới', $this->ghiNhan('Tên sau khi lưu', $user->fresh()->name));
        $this->assertSame('customer', $user->fresh()->role);
        $this->assertDatabaseHas('activities', ['action' => 'update_account', 'notify_user_id' => $user->id]);
    }

    #[TestDox('Đổi mật khẩu thành công')]
    public function test_change_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/account/password', [
            'current_password' => '123456',
            'password' => 'matkhaumoi',
            'password_confirmation' => 'matkhaumoi',
        ])->assertRedirect(route('account.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('matkhaumoi', $user->fresh()->password));
    }

    public static function invalidPasswords(): array
    {
        return [
            'sai mật khẩu hiện tại' => ['saibet', 'matkhaumoi', 'matkhaumoi', 'current_password'],
            'xác nhận không khớp' => ['123456', 'matkhaumoi', 'khac-nhau', 'password'],
            'trùng mật khẩu cũ' => ['123456', '123456', '123456', 'password'],
            'quá ngắn' => ['123456', '123', '123', 'password'],
        ];
    }

    #[TestDox('Đổi mật khẩu không hợp lệ bị từ chối')]
    #[DataProvider('invalidPasswords')]
    public function test_invalid_password_change(string $current, string $new, string $confirm, string $field): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/account/password', [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $confirm,
        ])->assertSessionHasErrors($field);

        $this->assertTrue(Hash::check('123456', $user->fresh()->password));
    }
}
