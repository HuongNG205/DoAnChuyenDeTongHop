<?php

namespace Tests\Unit;

use App\Models\Rating;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Unit test mức service (có database): vòng đời ticket và đánh giá. */
class TicketServiceTest extends TestCase
{
    use RefreshDatabase;

    private TicketService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(TicketService::class);
    }

    #[TestDox('Đổi trạng thái giữ đúng thời điểm đóng và đánh giá')]
    public function test_status_changes_maintain_closed_at_and_ratings(): void
    {
        $staff = User::factory()->staff()->create();
        $ticket = Ticket::factory()->status('solved')->create();
        Rating::factory()->create(['ticket_id' => $ticket->id, 'stars' => 4]);

        // Đóng ticket: ghi thời điểm đóng, đánh giá được giữ lại.
        $this->service->update($ticket, $staff, ['status' => 'closed']);
        $this->assertNotNull($this->ghiNhan('closed_at khi đóng', (string) $ticket->fresh()->closed_at) ?: null);
        $this->assertNotNull($ticket->fresh()->rating);

        // Mở lại về "đang giải quyết": xóa thời điểm đóng và xóa mềm đánh giá (chỉ solved/closed mới được có đánh giá).
        $this->service->update($ticket->fresh(), $staff, ['status' => 'in_progress']);
        $this->assertNull($ticket->fresh()->closed_at);
        $this->assertNull($ticket->fresh()->rating);
        $this->assertSame(1, Rating::withTrashed()->where('ticket_id', $ticket->id)->count());
    }

    #[TestDox('Đánh giá chuyển sang đã giải quyết, không tạo trùng')]
    public function test_rating_an_in_progress_ticket_marks_it_solved_and_a_removed_rating_is_restored_not_duplicated(): void
    {
        $ticket = Ticket::factory()->status('in_progress')->create();
        $customer = $ticket->customer;

        $rating = $this->service->rate($ticket, $customer, 4);

        $this->assertSame(4, $rating->stars);
        $this->assertSame('solved', $this->ghiNhan('Trạng thái sau đánh giá', $ticket->fresh()->status));

        // Xóa đánh giá rồi đánh giá lại: ratings.ticket_id là UNIQUE nên phải khôi phục dòng cũ, không tạo dòng mới.
        $this->service->removeRating($ticket->fresh(), $customer);
        $this->assertNull($ticket->fresh()->rating);

        $again = $this->service->rate($ticket->fresh(), $customer, 5);

        $this->assertSame(1, Rating::withTrashed()->where('ticket_id', $ticket->id)->count());
        $this->assertSame($rating->id, $again->id);
        $this->assertSame(5, $again->fresh()->stars);
        $this->assertNull($again->fresh()->deleted_at);
    }

    #[TestDox('Ticket đóng giữ nguyên, ticket mới không đánh giá được')]
    public function test_rating_keeps_a_closed_ticket_closed_and_is_rejected_for_a_new_ticket(): void
    {
        $closed = Ticket::factory()->status('closed')->create();
        $this->service->rate($closed, $closed->customer, 5);
        $this->assertSame('closed', $closed->fresh()->status); // không hạ "đóng" về "đã giải quyết"

        $new = Ticket::factory()->create(); // ticket mới (chưa được xử lý) chưa được đánh giá
        try {
            $this->service->rate($new, $new->customer, 5);
            $this->fail('Đánh giá ticket mới phải bị từ chối (403).');
        } catch (HttpException $e) {
            $this->assertSame(403, $this->ghiNhan('Mã lỗi', $e->getStatusCode()));
        }
        $this->assertDatabaseMissing('ratings', ['ticket_id' => $new->id]);
    }
}
