<?php

namespace Tests\Feature;

use App\Models\StaffNotification;
use App\Models\User;
use App\Services\ReplyService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class NotificationAndStatsTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Thông báo cho nhân viên xuyên suốt vòng đời ticket')]
    public function test_staff_are_notified_through_the_ticket_lifecycle(): void
    {
        $customer = User::factory()->create();
        [$first, $second] = User::factory()->count(2)->staff()->create()->all();
        $blocked = User::factory()->staff()->create(['is_blocked' => true]);
        $tickets = app(TicketService::class);
        $replies = app(ReplyService::class);

        $ticket = $tickets->create($customer, ['title' => 'Lỗi', 'priority' => 'low', 'message' => '<p>x</p>']);
        $this->assertSame(2, StaffNotification::where('type', 'new_ticket')->where('is_read', false)->count());
        $this->assertSame(0, StaffNotification::where('user_id', $blocked->id)->count());
        $this->assertSame(0, $customer->notifications()->where('is_read', false)->count());

        $replies->reply($ticket, $first, '<p>ok</p>');
        $this->assertSame(0, StaffNotification::where('is_read', false)->count());
        $this->assertSame(1, $customer->notifications()->where('is_read', false)->count());

        $replies->reply($ticket, $customer, '<p>1</p>');
        $replies->reply($ticket, $customer, '<p>2</p>');
        $this->assertSame([$first->id], StaffNotification::where('type', 'customer_reply')->pluck('user_id')->all());

        $this->actingAs($first)->get("/tickets/{$ticket->id}")->assertOk()->assertViewIs('tickets.show');
        $this->assertSame(0, StaffNotification::where('user_id', $first->id)->where('is_read', false)->count());

        $tickets->delete($ticket, $second);
        $this->assertSame(0, StaffNotification::count());
    }

    #[TestDox('Thống kê và CSV không đếm trùng, bỏ ticket đã xóa')]
    public function test_stats_page_and_export_count_each_action_once_and_skip_deleted_tickets(): void
    {
        $customer = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $tickets = app(TicketService::class);
        $data = ['title' => 'Lỗi', 'priority' => 'high', 'message' => '<p>x</p>'];

        $kept = $tickets->create($customer, $data);
        app(ReplyService::class)->reply($kept, $staff, '<p>ok</p>');
        $gone = $tickets->create($customer, $data);
        app(ReplyService::class)->reply($gone, $staff, '<p>ok</p>');
        $tickets->delete($gone, $staff);

        $this->actingAs($staff)->get('/staff/stats')
            ->assertOk()
            ->assertViewHas('totalMonthlyTickets', 1)
            ->assertViewHas('totalReplies', 1)
            ->assertViewHas('activityCounts', fn ($counts) => $counts['reply_ticket'] === 2);

        $csv = $this->get('/staff/stats/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Phản hồi', $csv);
        $this->assertStringNotContainsString('reply_ticket', $csv);
    }
}
