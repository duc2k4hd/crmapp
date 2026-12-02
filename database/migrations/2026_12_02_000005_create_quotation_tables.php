<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedBigInteger('current_revision_id')->nullable();
            $table->unsignedSmallInteger('revision_number')->default(1);
            $table->string('title', 200);
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('opportunity_id')->nullable()->constrained('opportunities')->nullOnDelete();
            $table->unsignedBigInteger('sales_project_id')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->date('quotation_date');
            $table->date('valid_until');
            $table->string('currency_code', 10)->default('VND');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->foreignId('price_policy_id')->nullable()->constrained('price_policies')->nullOnDelete();
            $table->boolean('tax_inclusive')->default(false);
            $table->string('customer_name_snapshot', 200);
            $table->string('customer_tax_code_snapshot', 32)->nullable();
            $table->text('billing_address_snapshot')->nullable();
            $table->text('shipping_address_snapshot')->nullable();
            $table->text('payment_terms')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->string('delivery_lead_time', 120)->nullable();
            $table->text('warranty_terms')->nullable();
            $table->text('internal_note')->nullable();
            $table->text('customer_note')->nullable();
            $table->string('lifecycle_status', 32)->default('draft'); // draft, sent, negotiating, accepted, rejected_by_customer, expired, cancelled
            $table->string('approval_status', 32)->default('not_submitted'); // not_required, not_submitted, pending, approved, rejected, withdrawn
            $table->string('calculation_version', 16)->default('v1');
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
            $table->boolean('has_below_floor_price')->default(false);
            $table->timestamp('sent_at')->nullable();
            $table->string('share_token_hash', 64)->nullable()->unique();
            $table->timestamp('share_expires_at')->nullable();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['customer_id', 'quotation_date']);
            $table->index(['lifecycle_status', 'approval_status']);
            $table->index(['valid_until', 'lifecycle_status']);
        });

        Schema::create('quotation_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->restrictOnDelete();
            $table->unsignedSmallInteger('revision_number');
            $table->string('reason', 255)->nullable();
            $table->string('calculation_version', 16)->default('v1');
            $table->boolean('tax_inclusive')->default(false);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('discount_total', 18, 2)->default(0);
            $table->decimal('pre_tax_total', 18, 2)->default(0);
            $table->decimal('tax_total', 18, 2)->default(0);
            $table->decimal('shipping_fee', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->json('snapshot_json')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['quotation_id', 'revision_number']);
        });

        Schema::create('quotation_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->restrictOnDelete();
            $table->foreignId('quotation_revision_id')->constrained('quotation_revisions')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_code_snapshot', 32)->nullable();
            $table->string('product_sku_snapshot', 64)->nullable();
            $table->string('product_name_snapshot', 200);
            $table->string('model_snapshot', 120)->nullable();
            $table->string('brand_snapshot', 120)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->string('unit_name_snapshot', 64)->nullable();
            $table->decimal('quantity', 15, 4)->default(1);
            $table->decimal('unit_price', 18, 2)->default(0);
            $table->decimal('reference_cost_price', 18, 2)->default(0);
            $table->decimal('floor_price_snapshot', 18, 2)->default(0);
            $table->unsignedBigInteger('applied_policy_id')->nullable();
            $table->unsignedInteger('applied_policy_version')->nullable();
            $table->string('discount_type', 16)->default('percent');
            $table->decimal('discount_value', 18, 4)->default(0);
            $table->decimal('line_gross', 18, 2)->default(0);
            $table->decimal('line_discount', 18, 2)->default(0);
            $table->decimal('allocated_order_discount', 18, 2)->default(0);
            $table->decimal('line_pre_tax', 18, 2)->default(0);
            $table->string('tax_type', 24)->default('taxable');
            $table->decimal('tax_rate', 8, 4)->default(0);
            $table->decimal('line_tax', 18, 2)->default(0);
            $table->decimal('line_total', 18, 2)->default(0);
            $table->boolean('is_gift')->default(false);
            $table->boolean('below_floor_price')->default(false);
            $table->boolean('is_sales_recognized')->default(true);
            $table->string('delivery_time', 100)->nullable();
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['quotation_revision_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_lines');
        Schema::dropIfExists('quotation_revisions');
        Schema::dropIfExists('quotations');
    }
};
