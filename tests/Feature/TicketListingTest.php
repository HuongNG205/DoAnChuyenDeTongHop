<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class TicketListingTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $title, string $status, array $extra = []): Ticket
    {
        return Ticket::factory()->status($status)->create(['title' => $title] + $extra);
    }

    private function titles($response): array
    {
        return $this->ghiNhan('Ticket hiển thị', $response->viewData('tickets')->pluck('title')->sort()->values()->all());
    }

    #[TestDox('Trang công khai chỉ liệt kê ticket đã đóng')]
    public function test_home_lists_only_closed_tickets(): void
    {
        $this->make('Đã đóng', 'closed');
        $this->make('Đang mở', 'new');

        $this->assertSame(['Đã đóng'], $this->titles($this->get('/')->assertOk()));
    }

    #[TestDox('Tìm kiếm công khai theo tiêu đề, không lộ ticket đang mở')]
    public function test_public_search(): void
    {
        $this->make('Wifi chậm', 'closed');
        $this->make('Wifi mất', 'new');
        $this->make('Máy in', 'closed');

        $this->assertSame(['Wifi chậm'], $this->titles($this->get('/search?q=Wifi')->assertOk()));
    }

    #[TestDox('Khách hàng chỉ thấy ticket của mình')]
    public function test_customer_list_is_private(): void
    {
        $customer = User::factory()->create();
        $this->make('Của tôi', 'new', ['customer_id' => $customer->id]);
        $this->make('Của người khác', 'new');

        $this->assertSame(['Của tôi'], $this->titles($this->actingAs($customer)->get('/tickets')->assertOk()));
    }

    #[TestDox('Nhân viên tìm theo mã ticket và xem được mọi ticket')]
    public function test_staff_list_and_search(): void
    {
        $first = $this->make('Alpha', 'new');
        $this->make('Beta', 'closed');
        $this->actingAs(User::factory()->staff()->create());

        $this->assertSame(['Alpha', 'Beta'], $this->titles($this->get('/staff/tickets')->assertOk()));
        $this->assertSame(['Alpha'], $this->titles($this->get('/staff/tickets?q='.$first->track_id)->assertOk()));
    }
}
