<?php

namespace Tests\Unit;

use App\Models\Rating;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

/** Unit test cho các scope của model Ticket (có database). */
class TicketScopesTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Tìm theo tiêu đề, mã và trạng thái')]
    public function test_search_matches_title_track_id_and_status_by_code_or_vietnamese_label(): void
    {
        $new = Ticket::factory()->create(['title' => 'Alpha']);
        $progress = Ticket::factory()->status('in_progress')->create(['title' => 'Beta']);
        $closed = Ticket::factory()->status('closed')->create(['title' => 'Gamma']);

        $this->assertEquals([$progress->id], Ticket::search('Đang giải quyết')->pluck('id')->all()); // theo nhãn tiếng Việt
        $this->assertEquals([$progress->id], Ticket::search('in_progress')->pluck('id')->all());     // theo mã trạng thái
        $this->assertEquals([$closed->id], Ticket::search('Gamma')->pluck('id')->all());             // theo tiêu đề
        $this->assertEquals([$new->id], Ticket::search($new->track_id)->pluck('id')->all());         // theo mã ticket

        // Ô tìm kiếm để trống thì không lọc gì.
        $this->assertSame(3, $this->ghiNhan('Tìm chuỗi trống', Ticket::search('   ')->count()));
    }

    #[TestDox('Lọc ticket theo số sao, bỏ đánh giá đã xóa')]
    public function test_rated_at_least_counts_only_active_ratings_of_enough_stars(): void
    {
        $good = Ticket::factory()->status('closed')->create();
        $poor = Ticket::factory()->status('closed')->create();
        $removed = Ticket::factory()->status('closed')->create();
        $unrated = Ticket::factory()->status('closed')->create();

        Rating::factory()->create(['ticket_id' => $good->id, 'stars' => 5]);
        Rating::factory()->create(['ticket_id' => $poor->id, 'stars' => 2]);
        Rating::factory()->create(['ticket_id' => $removed->id, 'stars' => 5])->delete(); // đánh giá đã bị xóa không tính

        $ids = $this->ghiNhan('ID ticket đạt', Ticket::closed()->ratedAtLeast(3)->pluck('id')->all());

        $this->assertEquals([$good->id], $ids);
        $this->assertNotContains($unrated->id, $ids);
    }
}
