<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table): void {
            $table->string('code', 10)->primary();
            $table->string('name', 64);
            $table->string('symbol', 10);
            $table->unsignedTinyInteger('decimal_places')->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->string('from_currency', 10);
            $table->string('to_currency', 10);
            $table->decimal('rate', 18, 6);
            $table->date('effective_date');
            $table->timestamps();

            $table->index(['from_currency', 'to_currency', 'effective_date']);
        });

        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->foreignId('parent_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->string('country', 80)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_units', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 24)->unique();
            $table->string('name', 64);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('sku', 64)->unique();
            $table->string('barcode', 64)->nullable()->unique();
            $table->string('name', 200);
            $table->string('english_name', 200)->nullable();
            $table->string('model', 120)->nullable()->index();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->string('product_type', 24)->default('goods'); // goods, service, combo, material
            $table->foreignId('base_unit_id')->constrained('product_units')->restrictOnDelete();
            $table->decimal('sale_price', 18, 2)->default(0);
            $table->boolean('is_tax_inclusive_price')->default(false);
            $table->decimal('purchase_price', 18, 2)->default(0);
            $table->decimal('reference_cost_price', 18, 2)->default(0);
            $table->decimal('floor_price', 18, 2)->default(0);
            $table->decimal('ceiling_price', 18, 2)->nullable();
            $table->decimal('tax_rate', 8, 4)->default(10);
            $table->string('tax_type', 24)->default('taxable'); // taxable, exempt, non_taxable
            $table->boolean('track_inventory')->default(true);
            $table->boolean('track_serial')->default(false);
            $table->boolean('track_lot')->default(false);
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->unsignedSmallInteger('expected_lead_days')->default(0);
            $table->boolean('is_sales_recognized')->default(true);
            $table->string('sales_recognition_tax_mode', 20)->default('pre_tax');
            $table->string('origin', 100)->nullable();
            $table->text('description')->nullable();
            $table->text('specifications')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->string('status', 24)->default('active'); // active, inactive, discontinued
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'product_type']);
            $table->index(['category_id', 'brand_id']);
        });

        Schema::create('unit_conversions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('product_units')->restrictOnDelete();
            $table->decimal('conversion_factor', 15, 4); // 1 unit = factor * base_unit
            $table->decimal('sale_price_override', 18, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['product_id', 'unit_id']);
        });

        Schema::create('price_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->string('policy_type', 32)->default('standard'); // retail, wholesale, dealer, customer, project, standard
            $table->unsignedSmallInteger('priority')->default(100);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->string('currency_code', 10)->default('VND');
            $table->string('target_scope', 32)->default('all'); // all, customer_group, customer
            $table->unsignedBigInteger('target_id')->nullable();
            $table->boolean('is_stackable')->default(false);
            $table->string('status', 24)->default('active'); // draft, active, expired, inactive
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'currency_code', 'priority']);
            $table->index(['target_scope', 'target_id']);
        });

        Schema::create('price_policy_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('price_policy_id')->constrained('price_policies')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->decimal('min_quantity', 15, 4)->default(1);
            $table->decimal('unit_price', 18, 2)->nullable();
            $table->string('discount_type', 20)->nullable(); // percent, fixed
            $table->decimal('discount_value', 18, 4)->default(0);
            $table->timestamps();

            $table->index(['price_policy_id', 'product_id', 'min_quantity'], 'ppi_policy_product_qty_idx');
        });

        Schema::create('promotions', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->string('promo_type', 32); // percent_discount, fixed_discount, buy_x_get_y, order_threshold
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->boolean('is_stackable')->default(false);
            $table->unsignedSmallInteger('priority')->default(100);
            $table->decimal('max_discount_amount', 18, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->string('customer_scope', 32)->default('all'); // all, customer_group, customer
            $table->unsignedBigInteger('customer_scope_id')->nullable();
            $table->string('status', 24)->default('active'); // draft, active, paused, expired, ended
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'priority']);
        });

        Schema::create('promotion_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $table->decimal('min_qty', 15, 4)->default(0);
            $table->decimal('min_order_amount', 18, 2)->default(0);
            $table->string('discount_type', 20)->nullable(); // percent, fixed
            $table->decimal('discount_value', 18, 4)->default(0);
            $table->foreignId('gift_product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->decimal('gift_qty', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_rules');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('price_policy_items');
        Schema::dropIfExists('price_policies');
        Schema::dropIfExists('unit_conversions');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('currencies');
    }
};
