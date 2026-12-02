<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_returns', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('order_id')->constrained('orders');
            $table->date('return_date')->index();
            $table->string('reason_type', 32)->default('defective');
            $table->string('reason_note', 500)->nullable();
            $table->string('handling_method', 24)->default('credit_note'); // credit_note, refund, exchange
            $table->decimal('subtotal_return', 18, 2)->default(0);
            $table->decimal('tax_return', 18, 2)->default(0);
            $table->decimal('total_return_amount', 18, 2)->default(0);
            $table->decimal('sales_reversal_amount', 18, 2)->default(0);
            $table->string('status', 24)->default('pending_approval')->index(); // draft, pending_approval, approved, receiving, inspecting, completed, rejected, cancelled
            $table->string('approval_status', 24)->default('pending')->index();
            $table->timestamp('warehouse_received_at')->nullable();
            $table->timestamp('finance_finalized_at')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('sales_return_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->cascadeOnDelete();
            $table->foreignId('order_line_id')->constrained('order_lines');
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_sku_snapshot', 64)->nullable();
            $table->string('product_name_snapshot', 200);
            $table->decimal('return_qty', 18, 4);
            $table->decimal('passed_qty', 18, 4)->default(0);
            $table->decimal('damaged_qty', 18, 4)->default(0);
            $table->decimal('unit_price_snapshot', 18, 2)->default(0);
            $table->decimal('tax_rate_snapshot', 8, 4)->default(0);
            $table->decimal('return_pre_tax_amount', 18, 2)->default(0);
            $table->decimal('return_tax_amount', 18, 2)->default(0);
            $table->decimal('return_total_amount', 18, 2)->default(0);
            $table->string('item_condition', 20)->default('good'); // good, damaged, mixed
            $table->timestamps();
        });

        Schema::create('sales_return_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sales_return_id')->constrained('sales_returns')->cascadeOnDelete();
            $table->foreignId('good_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('quarantine_warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at');
            $table->decimal('passed_qty', 18, 4)->default(0);
            $table->decimal('damaged_qty', 18, 4)->default(0);
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_return_receipts');
        Schema::dropIfExists('sales_return_lines');
        Schema::dropIfExists('sales_returns');
    }
};
