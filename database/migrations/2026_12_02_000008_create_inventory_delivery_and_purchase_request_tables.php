<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->string('address', 300)->nullable();
            $table->string('source_of_truth', 20)->default('internal'); // internal, erp
            $table->boolean('allow_negative_stock')->default(false);
            $table->boolean('is_quarantine')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_balances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('on_hand_qty', 18, 4)->default(0);
            $table->decimal('reserved_qty', 18, 4)->default(0);
            $table->decimal('available_qty', 18, 4)->default(0);
            $table->decimal('incoming_qty', 18, 4)->default(0);
            $table->timestamps();

            $table->unique(['warehouse_id', 'product_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->string('movement_no', 48)->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->string('movement_type', 24)->index(); // opening, receipt, issue, transfer_in, transfer_out, adjustment, return_in, quarantine_in
            $table->decimal('qty_delta', 18, 4);
            $table->decimal('balance_after', 18, 4);
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moved_at')->index();
            $table->timestamps();

            $table->index(['warehouse_id', 'product_id', 'moved_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->foreignId('product_id')->constrained('products');
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('order_line_id')->constrained('order_lines');
            $table->decimal('reserved_qty', 18, 4);
            $table->decimal('fulfilled_qty', 18, 4)->default(0);
            $table->string('status', 24)->default('active')->index(); // active, partially_fulfilled, fulfilled, released, expired
            $table->foreignId('reserved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['order_line_id', 'status']);
        });

        Schema::create('deliveries', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('warehouse_id')->constrained('warehouses');
            $table->string('shipping_address_snapshot', 500)->nullable();
            $table->string('receiver_name', 150)->nullable();
            $table->string('receiver_phone', 32)->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->string('carrier_name', 120)->nullable();
            $table->string('tracking_number', 100)->nullable()->index();
            $table->decimal('shipping_fee', 18, 2)->default(0);
            $table->string('status', 24)->default('draft')->index(); // draft, pending_issue, issued, in_transit, delivered, failed, returned, cancelled
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('delivery_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->foreignId('order_line_id')->constrained('order_lines');
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_sku_snapshot', 64)->nullable();
            $table->string('product_name_snapshot', 200);
            $table->string('unit_name_snapshot', 64)->nullable();
            $table->decimal('quantity', 18, 4);
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['order_line_id', 'delivery_id']);
        });

        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->date('request_date');
            $table->date('needed_date')->nullable();
            $table->date('expected_arrival_date')->nullable();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('status', 24)->default('draft')->index(); // draft, pending_approval, approved, ordered, partially_received, received, cancelled, rejected
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('purchase_request_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained('purchase_requests')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_line_id')->nullable()->constrained('order_lines')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('product_name_snapshot', 200);
            $table->decimal('requested_qty', 18, 4);
            $table->decimal('purchased_qty', 18, 4)->default(0);
            $table->decimal('received_qty', 18, 4)->default(0);
            $table->decimal('estimated_unit_cost', 18, 2)->default(0);
            $table->timestamps();

            $table->index(['order_line_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_lines');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('delivery_lines');
        Schema::dropIfExists('deliveries');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('warehouses');
    }
};
