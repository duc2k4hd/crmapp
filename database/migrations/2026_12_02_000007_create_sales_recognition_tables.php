<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('order_lines', 'is_sales_recognized')) {
            Schema::table('order_lines', function (Blueprint $table): void {
                $table->boolean('is_sales_recognized')->default(true)->after('below_floor_price');
            });
        }

        Schema::create('sales_recognition_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at');
            $table->decimal('proposed_amount', 18, 2);
            $table->string('policy_basis', 16)->default('pre_tax'); // pre_tax, post_tax
            $table->json('allocations_json')->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected, cancelled
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->string('reject_reason', 255)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('sales_recognition_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('request_id')->nullable()->constrained('sales_recognition_requests')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('entry_no', 40)->unique();
            $table->date('recognition_date')->index();
            $table->string('policy_basis', 16)->default('pre_tax'); // pre_tax, post_tax
            $table->decimal('recognized_amount', 18, 2);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->string('status', 20)->default('active')->index(); // active, reversed
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'recognition_date']);
        });

        Schema::create('sales_recognition_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entry_id')->constrained('sales_recognition_entries')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('role_in_deal', 60)->default('owner');
            $table->decimal('share_percent', 8, 4);
            $table->decimal('allocated_amount', 18, 2);
            $table->timestamps();

            $table->index(['user_id', 'entry_id']);
        });

        Schema::create('sales_recognition_reversals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('original_entry_id')->constrained('sales_recognition_entries');
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('customer_id')->constrained('customers');
            $table->string('source_type', 32)->default('manual_cancel')->index(); // manual_cancel, sales_return, adjustment
            $table->unsignedBigInteger('source_id')->nullable();
            $table->date('reversal_date')->index();
            $table->decimal('reversal_amount', 18, 2); // Số dương biểu thị giá trị giảm trừ
            $table->string('reason', 255);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('idempotency_key', 100)->unique();
            $table->timestamps();

            $table->index(['customer_id', 'reversal_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_recognition_reversals');
        Schema::dropIfExists('sales_recognition_allocations');
        Schema::dropIfExists('sales_recognition_entries');
        Schema::dropIfExists('sales_recognition_requests');

        if (Schema::hasColumn('order_lines', 'is_sales_recognized')) {
            Schema::table('order_lines', function (Blueprint $table): void {
                $table->dropColumn('is_sales_recognized');
            });
        }
    }
};
