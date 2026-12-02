<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('invoice_number', 60)->nullable()->index();
            $table->string('invoice_series', 30)->nullable();
            $table->date('invoice_date')->nullable()->index();
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('tax_code_snapshot', 32)->nullable();
            $table->string('legal_name_snapshot', 200);
            $table->string('billing_address_snapshot', 500)->nullable();
            $table->string('recipient_email', 150)->nullable();
            $table->string('invoice_kind', 24)->default('internal'); // internal, commercial, einvoice
            $table->string('issuing_source', 40)->default('crm_internal');
            $table->string('lookup_code', 100)->nullable();
            $table->string('external_id', 100)->nullable()->index();
            $table->string('currency_code', 10)->default('VND');
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->decimal('tax_total', 18, 2)->default(0);
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->string('status', 24)->default('requested')->index(); // draft, requested, issued, adjusted, replaced, cancelled
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('invoice_order_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('order_line_id')->nullable()->constrained('order_lines')->nullOnDelete();
            $table->decimal('invoiced_qty', 18, 4)->default(0);
            $table->decimal('invoiced_amount', 18, 2)->default(0);
            $table->string('status', 20)->default('active')->index(); // active, cancelled
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('receivables', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('source_type', 100); // App\Models\Order | App\Models\Invoice
            $table->unsignedBigInteger('source_id');
            $table->date('issue_date')->index();
            $table->date('due_date')->nullable()->index();
            $table->decimal('original_amount', 18, 2)->default(0);
            $table->decimal('increase_adjusted_amount', 18, 2)->default(0);
            $table->decimal('decrease_adjusted_amount', 18, 2)->default(0);
            $table->decimal('allocated_paid_amount', 18, 2)->default(0);
            $table->decimal('remaining_balance', 18, 2)->default(0);
            $table->string('currency_code', 10)->default('VND');
            $table->string('status', 24)->default('open')->index(); // open, partially_settled, settled, overpaid, cancelled
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['source_type', 'source_id']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('receivable_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('receivable_id')->constrained('receivables');
            $table->string('adjustment_type', 24)->index(); // increase, decrease, return_offset, writeoff
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->decimal('amount', 18, 2);
            $table->string('reason', 255);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('adjusted_at');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->date('payment_date')->index();
            $table->date('accounting_date')->nullable();
            $table->decimal('amount', 18, 2);
            $table->decimal('allocated_amount', 18, 2)->default(0);
            $table->decimal('unallocated_amount', 18, 2)->default(0);
            $table->string('currency_code', 10)->default('VND');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->string('payment_method', 24)->default('bank_transfer'); // cash, bank_transfer, card, offset
            $table->string('bank_reference', 100)->nullable()->index();
            $table->string('payment_kind', 24)->default('settlement'); // settlement, deposit, advance
            $table->string('status', 24)->default('pending_verification')->index(); // draft, pending_verification, verified, cancelled, reversed
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['customer_id', 'status']);
        });

        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments');
            $table->foreignId('receivable_id')->constrained('receivables');
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->decimal('allocated_amount', 18, 2);
            $table->string('status', 20)->default('active')->index(); // active, reversed
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['receivable_id', 'status']);
            $table->index(['payment_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('receivable_adjustments');
        Schema::dropIfExists('receivables');
        Schema::dropIfExists('invoice_order_allocations');
        Schema::dropIfExists('invoices');
    }
};
