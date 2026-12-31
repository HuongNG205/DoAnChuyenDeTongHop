<?php

namespace Tests\Unit;

use App\Models\Ticket;
use App\Models\User;
use App\Policies\TicketPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/**
 * Kiểm tra TicketPolicy thuần logic (không database): quyền theo vai trò (config/rbac.php) kết hợp
 * ràng buộc theo từng ticket (chủ ticket? trạng thái?). Mỗi dòng của data provider là một trường hợp.
 *
 * Người dùng giả định:  owner = customer sở hữu ticket (id 1) | other = customer khác (id 2)
 *                       staff (id 3) | admin (id 4) | blocked_staff = staff bị chặn (id 5) | guest = chưa đăng nhập
 */
class TicketPolicyTest extends TestCase
{
    private function person(string $who): ?User
    {
        return match ($who) {
            'guest' => null,
            'owner' => $this->makeUser(1, 'customer'),
            'other' => $this->makeUser(2, 'customer'),
            'staff' => $this->makeUser(3, 'staff'),
            'admin' => $this->makeUser(4, 'admin'),
            'blocked_staff' => $this->makeUser(5, 'staff', blocked: true),
        };
    }

    private function makeUser(int $id, string $role, bool $blocked = false): User
    {
        $user = (new User)->forceFill(['role' => $role, 'is_blocked' => $blocked]);
        $user->id = $id; // id không nằm trong $fillable

        return $user;
    }

    private function ticket(string $status): Ticket
    {
        return (new Ticket)->forceFill(['status' => $status, 'customer_id' => 1]);
    }

    public static function viewCases(): array
    {
        return [
            // [ai xem, trạng thái ticket, có được xem không]
            'khách xem ticket đã đóng (công khai)' => ['guest', 'closed', true],
            'khách xem ticket mới' => ['guest', 'new', false],
            'khách xem ticket đang giải quyết' => ['guest', 'in_progress', false],
            'chủ ticket xem ticket mới' => ['owner', 'new', true],
            'chủ ticket xem ticket đã giải quyết' => ['owner', 'solved', true],
            'customer khác xem ticket chưa đóng' => ['other', 'new', false],
            'customer khác xem ticket đã đóng' => ['other', 'closed', true],
            'staff xem ticket đang giải quyết' => ['staff', 'in_progress', true],
            'admin xem ticket đã giải quyết' => ['admin', 'solved', true],
            'staff bị chặn xem ticket chưa đóng' => ['blocked_staff', 'new', false],
            'staff bị chặn xem ticket đã đóng (công khai)' => ['blocked_staff', 'closed', true],
        ];
    }

    #[DataProvider('viewCases')]
    #[TestDox('Quy tắc xem ticket')]
    public function test_view_rules(string $who, string $status, bool $expected): void
    {
        $actual = (new TicketPolicy)->view($this->person($who), $this->ticket($status));
        $this->assertSame($expected, $this->ghiNhan('Được phép', $actual));
    }

    public static function actionCases(): array
    {
        return [
            // [hành động, ai, trạng thái ticket, có được phép không]
            'reply: chủ ticket, ticket mới' => ['reply', 'owner', 'new', true],
            'reply: chủ ticket, ticket đã đóng' => ['reply', 'owner', 'closed', false],
            'reply: customer khác' => ['reply', 'other', 'new', false],
            'reply: staff, ticket đang giải quyết' => ['reply', 'staff', 'in_progress', true],
            'reply: staff, ticket đã đóng' => ['reply', 'staff', 'closed', false],
            'reply: staff bị chặn' => ['reply', 'blocked_staff', 'new', false],

            'rate: chủ ticket, ticket mới' => ['rate', 'owner', 'new', false],
            'rate: chủ ticket, đang giải quyết' => ['rate', 'owner', 'in_progress', true],
            'rate: chủ ticket, đã giải quyết' => ['rate', 'owner', 'solved', true],
            'rate: chủ ticket, đã đóng' => ['rate', 'owner', 'closed', true],
            'rate: customer khác' => ['rate', 'other', 'solved', false],
            'rate: staff' => ['rate', 'staff', 'solved', false],

            'update: staff' => ['update', 'staff', 'new', true],
            'update: admin' => ['update', 'admin', 'new', true],
            'update: chủ ticket' => ['update', 'owner', 'new', false],

            'updateContent: admin' => ['updateContent', 'admin', 'new', true],
            'updateContent: staff' => ['updateContent', 'staff', 'new', false],
            'updateContent: chủ ticket' => ['updateContent', 'owner', 'new', false],

            'create: customer' => ['create', 'owner', 'new', true],
            'create: staff' => ['create', 'staff', 'new', false],
            'create: admin' => ['create', 'admin', 'new', false],

            // Theo config/rbac.php hiện tại customer có 'tickets.delete_own'. Nếu bạn thu hồi quyền này,
            // hãy đổi dòng 'delete: chủ ticket' thành false.
            'delete: chủ ticket' => ['delete', 'owner', 'new', true],
            'delete: customer khác' => ['delete', 'other', 'new', false],
            'delete: staff' => ['delete', 'staff', 'solved', true],
        ];
    }

    #[DataProvider('actionCases')]
    #[TestDox('Quy tắc thao tác trên ticket')]
    public function test_action_rules(string $ability, string $who, string $status, bool $expected): void
    {
        $actual = (new TicketPolicy)->{$ability}($this->person($who), $this->ticket($status));
        $this->assertSame($expected, $this->ghiNhan('Được phép', $actual));
    }
}
