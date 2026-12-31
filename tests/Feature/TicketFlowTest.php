<?php

namespace Tests\Feature;

use App\Mail\TicketCreatedMail;
use App\Mail\TicketReplyMail;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class TicketFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->customer = User::factory()->create();
        $this->staff = User::factory()->staff()->create();
    }

    private function ticket(string $status = 'new'): Ticket
    {
        return Ticket::factory()->status($status)->create(['customer_id' => $this->customer->id]);
    }

    private function payload(array $override = []): array
    {
        return array_merge(['title' => 'Lỗi đăng nhập', 'priority' => 'high', 'message' => '<p>Chi tiết lỗi</p>'], $override);
    }

    #[TestDox('Quy trình đầy đủ: tạo → nhân viên trả lời → khách trả lời → đánh giá → đóng')]
    public function test_full_support_lifecycle(): void
    {
        $this->actingAs($this->customer)->post('/tickets', $this->payload())->assertRedirect();
        $ticket = Ticket::firstOrFail();
        $this->assertSame('new', $this->ghiNhan('Sau khi tạo', $ticket->status));
        Mail::assertQueued(TicketCreatedMail::class, 1);

        $this->actingAs($this->staff)->post("/tickets/{$ticket->id}/reply", ['message' => '<p>Đã tiếp nhận</p>'])->assertRedirect();
        $this->assertSame('in_progress', $this->ghiNhan('Sau khi nhân viên trả lời', $ticket->fresh()->status));
        Mail::assertQueued(TicketReplyMail::class, 1);

        $this->actingAs($this->customer)->post("/tickets/{$ticket->id}/reply", ['message' => '<p>Cảm ơn</p>'])->assertRedirect();
        $this->actingAs($this->customer)->post("/tickets/{$ticket->id}/rating", ['stars' => 5])->assertRedirect();
        $this->assertSame('solved', $this->ghiNhan('Sau khi đánh giá', $ticket->fresh()->status));

        $this->actingAs($this->staff)->put("/tickets/{$ticket->id}", ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', $this->ghiNhan('Cuối cùng', $ticket->fresh()->status));
        $this->assertNotNull($ticket->fresh()->closed_at);
        $this->assertSame(2, $this->ghiNhan('Số phản hồi', $ticket->replies()->count()));
    }

    #[TestDox('Ticket mới có mã đúng định dạng và nội dung được lọc mã độc')]
    public function test_created_ticket_has_code_and_clean_content(): void
    {
        $this->actingAs($this->customer)->post('/tickets', $this->payload([
            'title' => '  Lỗi    mạng  ',
            'message' => '<p>Nội dung</p><script>alert(1)</script>',
        ]))->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertMatchesRegularExpression('/^[A-Z]{3}-\d{3}-[A-Z]{3}$/', $this->ghiNhan('Mã ticket', $ticket->track_id));
        $this->assertSame('Lỗi mạng', $this->ghiNhan('Tiêu đề', $ticket->title));
        $this->assertStringNotContainsString('<script', $this->ghiNhan('Nội dung lưu', $ticket->message));
    }

    public static function invalidTickets(): array
    {
        return [
            'thiếu tiêu đề' => [['title' => ''], 'title'],
            'tiêu đề quá dài' => [['title' => str_repeat('a', 256)], 'title'],
            'mức ưu tiên lạ' => [['priority' => 'khan_cap'], 'priority'],
            'nội dung rỗng' => [['message' => '<p><br></p>'], 'message'],
        ];
    }

    #[TestDox('Tạo ticket thiếu hoặc sai dữ liệu bị từ chối')]
    #[DataProvider('invalidTickets')]
    public function test_invalid_ticket_is_rejected(array $override, string $field): void
    {
        $this->actingAs($this->customer)->post('/tickets', $this->payload($override))->assertSessionHasErrors($field);

        $this->assertSame(0, $this->ghiNhan('Số ticket', Ticket::count()));
        Mail::assertNothingQueued();
    }

    #[TestDox('Gửi quá 10 ticket trong một phút bị chặn (429)')]
    public function test_ticket_creation_is_rate_limited(): void
    {
        $this->actingAs($this->customer);

        foreach (range(1, 10) as $i) {
            $this->post('/tickets', $this->payload())->assertRedirect();
        }

        $this->post('/tickets', $this->payload())->assertTooManyRequests();
        $this->assertSame(10, Ticket::count());
    }

    public static function blockedReplies(): array
    {
        return [
            'ticket đã đóng' => ['closed', 'owner'],
            'khách hàng khác' => ['new', 'other'],
        ];
    }

    #[TestDox('Không được phản hồi')]
    #[DataProvider('blockedReplies')]
    public function test_reply_is_forbidden(string $status, string $who): void
    {
        $ticket = $this->ticket($status);
        $user = $who === 'owner' ? $this->customer : User::factory()->create();

        $this->actingAs($user)->post("/tickets/{$ticket->id}/reply", ['message' => '<p>x</p>'])->assertForbidden();
        $this->assertSame(0, $ticket->replies()->count());
    }

    #[TestDox('Phản hồi rỗng bị từ chối')]
    public function test_empty_reply_is_rejected(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->staff)->post("/tickets/{$ticket->id}/reply", ['message' => '<p><br></p>'])
            ->assertSessionHasErrors('message');
        $this->assertSame('new', $ticket->fresh()->status);
    }

    #[TestDox('Đã có nhân viên trả lời thì không chuyển về “Chờ giải quyết” được')]
    public function test_cannot_reset_to_new_after_staff_reply(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->staff)->post("/tickets/{$ticket->id}/reply", ['message' => '<p>ok</p>']);

        $this->put("/tickets/{$ticket->id}", ['status' => 'new'])->assertSessionHasErrors('status');
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    #[TestDox('Trạng thái hoặc mức ưu tiên không hợp lệ bị từ chối')]
    public function test_update_rejects_unknown_values(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->staff)->put("/tickets/{$ticket->id}", ['status' => 'huy', 'priority' => 'x'])
            ->assertSessionHasErrors(['status', 'priority']);
    }

    #[TestDox('Đánh giá: gửi, sửa, xóa rồi đánh giá lại chỉ giữ một bản ghi')]
    public function test_rating_can_be_changed_and_removed(): void
    {
        $ticket = $this->ticket('solved');
        $url = "/tickets/{$ticket->id}/rating";

        $this->actingAs($this->customer)->post($url, ['stars' => 2])->assertRedirect();
        $this->put($url, ['stars' => 4])->assertRedirect();
        $this->assertSame(4, $this->ghiNhan('Số sao sau khi sửa', $ticket->fresh()->rating->stars));
        $this->delete($url)->assertRedirect();
        $this->assertNull($ticket->fresh()->rating);
        $this->post($url, ['stars' => 5])->assertRedirect();
        $this->assertDatabaseCount('ratings', 1);
    }

    public static function invalidStars(): array
    {
        return [[0], [6], ['nam']];
    }

    #[TestDox('Số sao ngoài khoảng 1–5 bị từ chối')]
    #[DataProvider('invalidStars')]
    public function test_invalid_stars(mixed $stars): void
    {
        $ticket = $this->ticket('solved');

        $this->actingAs($this->customer)->post("/tickets/{$ticket->id}/rating", ['stars' => $stars])
            ->assertSessionHasErrors('stars');
        $this->assertDatabaseCount('ratings', 0);
    }

    #[TestDox('Khách xóa ticket của mình: xóa mềm, không còn xem được')]
    public function test_owner_deletes_ticket(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->customer)->delete("/tickets/{$ticket->id}")->assertRedirect();

        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
        $this->get("/tickets/{$ticket->id}")->assertNotFound();
    }
}
