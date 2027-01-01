<?php

namespace Tests\Unit;

use App\Mail\TicketReplyMail;
use App\Models\Activity;
use App\Models\Ticket;
use App\Models\User;
use App\Services\ReplyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Unit test mức service (có database): phản hồi ticket. */
class ReplyServiceTest extends TestCase
{
    use RefreshDatabase;

    public static function authors(): array
    {
        return [
            // [người trả lời, trạng thái sau đó, số email gửi cho khách, số dòng lịch sử của staff]
            'staff trả lời ticket mới' => ['staff', 'in_progress', 1, 1],
            'khách trả lời ticket mới' => ['customer', 'new', 0, 0],
        ];
    }

    #[DataProvider('authors')]
    #[TestDox('Trạng thái và email tùy người phản hồi')]
    public function test_reply_status_and_email_depend_on_who_replies(string $author, string $expectedStatus, int $emails, int $staffHistoryRows): void
    {
        Mail::fake();

        $ticket = Ticket::factory()->create(); // trạng thái "new"
        $replier = $author === 'staff' ? User::factory()->staff()->create() : $ticket->customer;

        $reply = app(ReplyService::class)->reply($ticket, $replier, '<p>Nội dung phản hồi</p>');

        $this->assertDatabaseHas('replies', ['id' => $reply->id, 'ticket_id' => $ticket->id, 'user_id' => $replier->id]);

        // Chỉ staff trả lời mới chuyển ticket mới sang "đang giải quyết"; khách trả lời thì giữ nguyên.
        $this->assertSame($expectedStatus, $this->ghiNhan('Trạng thái sau phản hồi', $ticket->fresh()->status));

        // Chỉ staff trả lời mới gửi email cho khách.
        if ($emails > 0) {
            Mail::assertQueued(TicketReplyMail::class, $emails);
        } else {
            Mail::assertNotQueued(TicketReplyMail::class);
        }

        // Khách hàng luôn nhận đúng một thông báo trên chuông (khách tự trả lời thì là "Bạn đã phản hồi...").
        $this->assertSame(1, Activity::where('action', 'reply_ticket')
            ->where('notify_user_id', $ticket->customer_id)->whereNotNull('message')->count());

        // Staff còn có thêm một dòng lịch sử (không có nội dung) cho chính họ; khách thì không.
        $this->assertSame($staffHistoryRows, Activity::where('action', 'reply_ticket')
            ->where('notify_user_id', '!=', $ticket->customer_id)->whereNull('message')->count());
    }

    #[TestDox('Tiêu đề email phản hồi có kèm tiêu đề ticket')]
    public function test_reply_email_subject_contains_the_ticket_title(): void
    {
        $ticket = Ticket::factory()->create(['title' => 'Không vào được wifi']);
        $reply = $ticket->replies()->create(['user_id' => $ticket->customer_id, 'message' => '<p>x</p>']);

        $this->ghiNhan('Mong đợi', 'Tiêu đề email có chữ “Không vào được wifi”');
        $subject = $this->ghiNhan('Đầu ra thực tế', (new TicketReplyMail($reply))->envelope()->subject);

        $this->assertStringContainsString('Không vào được wifi', $subject);
    }
}
