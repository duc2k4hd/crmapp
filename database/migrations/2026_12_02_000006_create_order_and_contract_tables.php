<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('contract_number', 80)->unique();
            $table->string('title', 200);
            $table->string('contract_type', 24)->default('one_time')->index(); // one_time, long_term, framework, installment
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('representative_contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained('opportunities')->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();

            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->date('signed_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->date('expiry_date')->nullable()->index();
            $table->string('currency_code', 10)->default('VND');
            $table->decimal('total_value', 18, 2)->default(0);

            $table->text('payment_terms')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->text('warranty_terms')->nullable();
            $table->json('payment_schedule_json')->nullable();
            $table->text('note')->nullable();

            $table->string('status', 32)->default('draft')->index(); // draft, pending_approval, pending_signature, active, liquidated, expired, terminated, cancelled
            $table->string('termination_reason', 255)->nullable();
            $table->text('search_text_ascii')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('contract_amendments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->string('amendment_number', 60);
            $table->string('title', 200);
            $table->date('signed_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->decimal('value_delta', 18, 2)->default(0);
            $table->date('new_expiry_date')->nullable();
            $table->text('content')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['contract_id', 'amendment_number']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('customer_po', 80)->nullable()->index();
            $table->string('title', 200);
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $table->foreignId('quotation_revision_id')->nullable()->constrained('quotation_revisions')->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained('opportunities')->nullOnDelete();
            $table->foreignId('contract_id')->nullable()->constrained('contracts')->nullOnDelete();
            $table->unsignedBigInteger('sales_project_id')->nullable()->index();

            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->date('order_date')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->date('expected_delivery_date')->nullable()->index();
            $table->date('payment_due_date')->nullable()->index();
            $table->string('currency_code', 10)->default('VND');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->boolean('tax_inclusive')->default(false);

            $table->string('customer_name_snapshot', 200);
            $table->string('customer_tax_code_snapshot', 32)->nullable();
            $table->string('billing_address_snapshot', 500)->nullable();
            $table->string('shipping_address_snapshot', 500)->nullable();
            $table->string('receiver_name', 150)->nullable();
            $table->string('receiver_phone', 32)->nullable();

            $table->text('payment_terms')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->string('shipping_method', 100)->nullable();
            $table->text('internal_note')->nullable();
            $table->text('customer_note')->nullable();

            // 7 trục trạng thái độc lập theo STATE_MACHINES.md
            $table->string('order_status', 24)->default('draft')->index();
            $table->string('approval_status', 24)->default('not_required')->index();
            $table->string('sales_status', 32)->default('draft')->index();
            $table->string('delivery_status', 24)->default('not_delivered')->index();
            $table->string('invoice_status', 24)->default('not_invoiced')->index();
            $table->string('payment_status', 24)->default('unpaid')->index();
            $table->string('return_status', 24)->default('none')->index();

            $table->string('calculation_version', 16)->default('v1');
            $table->decimal('total_quantity', 18, 4)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('line_discount_total', 18, 2)->default(0);
            $table->string('order_discount_type', 16)->default('fixed');
            $table->decimal('order_discount_value', 18, 4)->default(0);
            $table->decimal('order_discount_total', 18, 2)->default(0);
            $table->decimal('discount_total', 18, 2)->default(0);
            $table->decimal('pre_tax_total', 18, 2)->default(0);
            $table->decimal('tax_total', 18, 2)->default(0);
            $table->decimal('shipping_fee', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->decimal('remaining_amount', 18, 2)->default(0);

            $table->boolean('has_below_floor_price')->default(false);
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('search_text_ascii')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('order_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('quotation_line_id')->nullable()->constrained('quotation_lines')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_sku_snapshot', 64)->nullable();
            $table->string('product_name_snapshot', 200);
            $table->foreignId('unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->string('unit_name_snapshot', 64)->nullable();

            $table->decimal('ordered_qty', 18, 4)->default(1);
            $table->decimal('reserved_qty', 18, 4)->default(0);
            $table->decimal('delivered_qty', 18, 4)->default(0);
            $table->decimal('returned_qty', 18, 4)->default(0);
            $table->decimal('cancelled_qty', 18, 4)->default(0);
            $table->decimal('invoiced_qty', 18, 4)->default(0);

            $table->decimal('unit_price', 18, 2)->default(0);
            $table->string('discount_type', 16)->default('percent');
            $table->decimal('discount_value', 18, 4)->default(0);
            $table->decimal('line_discount_amount', 18, 2)->default(0);
            $table->decimal('allocated_order_discount', 18, 2)->default(0);
            $table->string('tax_type', 20)->default('taxable');
            $table->decimal('tax_rate', 8, 4)->default(10);
            $table->decimal('pre_tax_amount', 18, 2)->default(0);
            $table->decimal('tax_amount', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);

            $table->boolean('is_gift')->default(false);
            $table->boolean('below_floor_price')->default(false);
            $table->string('fulfillment_status', 20)->default('pending'); // pending, partial, fulfilled, cancelled
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'sort_order']);
        });

        Schema::create('quotation_order_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations');
            $table->foreignId('quotation_revision_id')->constrained('quotation_revisions');
            $table->foreignId('quotation_line_id')->constrained('quotation_lines');
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('order_line_id')->constrained('order_lines')->cascadeOnDelete();
            $table->decimal('allocated_qty', 18, 4);
            $table->string('status', 20)->default('active')->index(); // active, cancelled
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['quotation_line_id', 'status']);
        });

        Schema::create('contract_orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('contract_id')->constrained('contracts')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['contract_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_orders');
        Schema::dropIfExists('quotation_order_allocations');
        Schema::dropIfExists('order_lines');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('contract_amendments');
        Schema::dropIfExists('contracts');
    }
};
