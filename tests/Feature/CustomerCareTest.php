<?php

namespace Tests\Feature;

use App\Models\CareCard;
use App\Models\ConsultationCard;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Database\Seeders\CrmCoreSeeder;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\ProductPricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCareTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            FoundationSeeder::class,
            CrmCoreSeeder::class,
            ProductPricingSeeder::class,
        ]);

        $this->admin = User::query()->where('email', 'admin@crmapp.id.vn')->firstOrFail();

        $this->customer = Customer::query()->create([
            'code' => 'KH-CARE-001',
            'entity_kind' => 'organization',
            'name' => 'Công Ty TNHH Chăm Sóc KH',
            'status' => 'active',
            'owner_id' => $this->admin->id,
            'created_by' => $this->admin->id,
        ]);

        $unit = ProductUnit::query()->firstOrFail();

        $this->product = Product::query()->create([
            'code' => 'SP-CARE-001',
            'sku' => 'SP-CARE-001',
            'name' => 'Thiết Bị Đo Thông Minh',
            'product_type' => 'goods',
            'base_unit_id' => $unit->id,
            'sale_price' => '2000000.00',
            'warranty_months' => 12,
            'status' => 'active',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_care_card_idempotency_and_consultation_linking(): void
    {
        $payload = [
            'customer_id' => $this->customer->id,
            'care_type' => 'post_purchase',
            'objective' => 'Gọi hỏi thăm sau 7 ngày giao hàng',
            'trigger_event_key' => 'post-purchase-order-99',
        ];

        $this->actingAs($this->admin)->post(route('care-cards.store'), $payload)->assertRedirect();
        $this->actingAs($this->admin)->post(route('care-cards.store'), $payload)->assertRedirect();

        // Idempotent theo trigger_event_key -> chỉ tạo đúng 1 thẻ
        $this->assertSame(1, CareCard::query()->count());
        $card = CareCard::query()->firstOrFail();

        $this->actingAs($this->admin)->post(route('consultation-cards.store'), [
            'customer_id' => $this->customer->id,
            'care_card_id' => $card->id,
            'subject' => 'Tư vấn mở rộng thêm 5 cảm biến',
        ])->assertRedirect();

        $this->assertSame(1, ConsultationCard::query()->where('care_card_id', $card->id)->count());

        $this->actingAs($this->admin)->post(route('care-cards.complete', $card), [
            'outcome' => 'Khách hài lòng, hẹn gửi báo giá mở rộng',
        ])->assertRedirect();
        $this->assertSame('completed', $card->fresh()->status);

        $this->actingAs($this->admin)->get(route('care-cards.index'))->assertOk()->assertSee($card->code);
    }

    public function test_support_ticket_sla_internal_note_resolve_and_reopen(): void
    {
        $this->actingAs($this->admin)->post(route('support-tickets.store'), [
            'customer_id' => $this->customer->id,
            'subject' => 'Cảm biến không lên tín hiệu',
            'priority' => 'urgent',
        ])->assertRedirect();

        $ticket = SupportTicket::query()->firstOrFail();
        $this->assertNotNull($ticket->first_response_due_at);
        $this->assertNotNull($ticket->resolution_due_at);

        // Ghi chú nội bộ không tính là phản hồi đầu tiên tới khách
        $this->actingAs($this->admin)->post(route('support-tickets.reply', $ticket), [
            'body' => 'Kiểm tra kỹ thuật nội bộ trước',
            'is_internal_note' => true,
        ])->assertRedirect();
        $this->assertNull($ticket->fresh()->first_responded_at);

        // Phản hồi công khai -> ghi nhận first_responded_at và KHÔNG tự đóng ticket
        $this->actingAs($this->admin)->post(route('support-tickets.reply', $ticket), [
            'body' => 'Hướng dẫn khách kiểm tra nguồn 24V',
            'is_internal_note' => false,
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertNotNull($ticket->first_responded_at);
        $this->assertTrue($ticket->isFirstResponseSlaMet());
        $this->assertSame('in_progress', $ticket->status);

        // Giải quyết & mở lại
        $this->actingAs($this->admin)->post(route('support-tickets.resolve', $ticket), [
            'resolution_summary' => 'Khách đã thay dây nguồn, thiết bị chạy ổn định',
        ])->assertRedirect();
        $this->assertSame('resolved', $ticket->fresh()->status);

        $this->actingAs($this->admin)->post(route('support-tickets.reopen', $ticket), [
            'reason' => 'Khách báo lỗi tái diễn sau 2 giờ',
        ])->assertRedirect();

        $ticket->refresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertSame(1, $ticket->reopen_count);

        $this->actingAs($this->admin)->get(route('support-tickets.index'))->assertOk()->assertSee($ticket->code);
        $this->actingAs($this->admin)->get(route('support-tickets.show', $ticket))->assertOk()->assertSee($ticket->code);
    }

    public function test_warranty_issuance_and_serial_replacement_audit_trail(): void
    {
        $this->actingAs($this->admin)->post(route('warranties.store'), [
            'customer_id' => $this->customer->id,
            'product_id' => $this->product->id,
            'serial_number' => 'SN-OLD-0001',
            'delivery_date' => '2026-12-02',
            'warranty_months' => 12,
        ])->assertRedirect();

        $warranty = Warranty::query()->firstOrFail();
        $this->assertSame('2027-12-02', $warranty->expires_at->toDateString());

        $this->actingAs($this->admin)->post(route('warranties.claims.store', $warranty), [
            'issue_description' => 'Chập mạch bo điều khiển',
        ])->assertRedirect();

        $claim = WarrantyClaim::query()->firstOrFail();
        $this->actingAs($this->admin)->post(route('warranty-claims.complete', $claim), [
            'handling_action' => 'replace',
            'replacement_serial_number' => 'SN-NEW-9999',
            'inspection_result' => 'Đổi mới 1-1 theo chính sách',
        ])->assertRedirect();

        $this->assertSame('SN-NEW-9999', $warranty->fresh()->serial_number);
        $this->assertSame('SN-OLD-0001', $claim->fresh()->old_serial_snapshot);
        $this->assertSame('completed', $claim->fresh()->status);

        $this->actingAs($this->admin)->get(route('warranties.index', ['serial' => 'SN-NEW-9999']))
            ->assertOk()
            ->assertSee('SN-NEW-9999');
    }
}
