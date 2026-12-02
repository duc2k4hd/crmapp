<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_cards', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('care_type', 32)->default('post_purchase')->index();
            $table->string('stage', 40)->default('contacted');
            $table->string('objective', 255);
            $table->text('summary')->nullable();
            $table->text('outcome')->nullable();
            $table->date('next_care_date')->nullable()->index();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('new')->index();
            $table->string('trigger_event_key', 120)->nullable()->unique();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('consultation_cards', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('care_card_id')->nullable()->constrained('care_cards')->nullOnDelete();
            $table->string('consultation_type', 32)->default('technical');
            $table->string('subject', 200);
            $table->text('requirements')->nullable();
            $table->text('solution_notes')->nullable();
            $table->text('outcome')->nullable();
            $table->timestamp('next_follow_up_at')->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('new')->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('serial_number', 100)->nullable()->index();
            $table->string('ticket_type', 32)->default('support');
            $table->string('subject', 200);
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('medium')->index(); // low, medium, high, urgent
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('first_response_due_at')->nullable();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('resolution_due_at')->nullable()->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('reopen_count')->default(0);
            $table->unsignedTinyInteger('satisfaction_score')->nullable();
            $table->string('status', 24)->default('new')->index();
            $table->text('resolution_summary')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_internal_note')->default(false);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('warranties', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('order_line_id')->nullable()->constrained('order_lines')->nullOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained('deliveries')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->string('serial_number', 100)->index();
            $table->date('purchase_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->unsignedInteger('warranty_months')->default(12);
            $table->date('expires_at')->index();
            $table->text('policy_notes')->nullable();
            $table->string('status', 24)->default('active')->index(); // pending_activation, active, expired, voided
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('warranty_claims', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('warranty_id')->constrained('warranties')->cascadeOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->timestamp('received_at');
            $table->text('issue_description');
            $table->text('inspection_result')->nullable();
            $table->string('handling_action', 24)->nullable(); // repair, replace, send_supplier, reject
            $table->string('old_serial_snapshot', 100)->nullable();
            $table->string('replacement_serial_number', 100)->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 24)->default('received')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('warranties');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('consultation_cards');
        Schema::dropIfExists('care_cards');
    }
};
