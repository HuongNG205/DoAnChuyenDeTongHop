<?php

namespace Tests\Feature;

use App\Models\StaffNotification;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $staff;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->customer = User::factory()->create();
        $this->staff = User::factory()->staff()->create();
        $this->ticket = app(TicketService::class)->create($this->customer, [
            'title' => 'Lỗi', 'priority' => 'low', 'message' => '<p>x</p>',
        ]);
    }

    private function unread(User $user): int
    {
        $count = null;
        View::composer('partial.header', function ($view) use (&$count) {
            $count = $view->getData()['unreadCount'] ?? null;
        });
        $this->actingAs($user)->get('/account')->assertOk();

        return $this->ghiNhan("Chưa đọc ({$user->role})", $count);
    }

    #[TestDox('Chuông: nhân viên thấy ticket mới, bấm chuông thì hết số chưa đọc')]
    public function test_staff_bell_and_mark_all_read(): void
    {
        $this->assertSame(1, $this->unread($this->staff));

        $this->post('/notifications/read')->assertNoContent();

        $this->assertSame(0, $this->unread($this->staff));
    }

    #[TestDox('Chuông: khách được báo khi nhân viên đổi trạng thái, mở ticket thì đã đọc')]
    public function test_customer_is_notified_of_status_change(): void
    {
        $this->assertSame(0, $this->unread($this->customer));

        $this->actingAs($this->staff)->put("/tickets/{$this->ticket->id}", ['status' => 'in_progress']);
        $this->assertSame(1, $this->unread($this->customer));

        $this->get("/tickets/{$this->ticket->id}")->assertOk();
        $this->assertSame(0, $this->unread($this->customer));
    }

    #[TestDox('Đánh giá thấp được báo thêm cho admin')]
    public function test_low_rating_alerts_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $this->ticket->update(['status' => 'solved']);

        $this->actingAs($this->customer)->post("/tickets/{$this->ticket->id}/rating", ['stars' => 1]);

        $this->assertTrue($this->ghiNhan('Admin nhận thông báo', StaffNotification::where('user_id', $admin->id)->where('type', 'rating')->exists()));
    }
}
