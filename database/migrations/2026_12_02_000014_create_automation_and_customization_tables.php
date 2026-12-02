<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 200);
            $table->string('module', 32)->index();
            $table->string('trigger_event', 40)->index();
            $table->json('conditions_json')->nullable();
            $table->json('actions_json');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('priority')->default(100);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('workflow_execution_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_rule_id')->constrained('workflow_rules')->cascadeOnDelete();
            $table->string('entity_type', 120);
            $table->unsignedBigInteger('entity_id');
            $table->string('trigger_event', 40);
            $table->string('idempotency_key', 140)->unique();
            $table->string('status', 20)->default('executed')->index(); // executed, skipped, failed
            $table->json('result_json')->nullable();
            $table->timestamp('executed_at');
            $table->timestamps();

            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('approval_workflows', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 200);
            $table->string('module', 32)->index();
            $table->decimal('condition_min_amount', 18, 2)->default(0);
            $table->json('steps_json');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('workflow_id')->constrained('approval_workflows');
            $table->string('entity_type', 120);
            $table->unsignedBigInteger('entity_id');
            $table->unsignedInteger('current_step')->default(1);
            $table->unsignedInteger('total_steps')->default(1);
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected, cancelled
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->json('history_json')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'entity_id', 'status']);
        });

        Schema::create('custom_fields', function (Blueprint $table): void {
            $table->id();
            $table->string('module', 32)->index();
            $table->string('field_key', 64);
            $table->string('label', 120);
            $table->string('field_type', 20)->default('text'); // text, number, date, select, boolean
            $table->json('options_json')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['module', 'field_key']);
        });

        Schema::create('custom_field_values', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('custom_field_id')->constrained('custom_fields')->cascadeOnDelete();
            $table->string('entity_type', 120);
            $table->unsignedBigInteger('entity_id');
            $table->text('value_text')->nullable();
            $table->timestamps();

            $table->unique(['custom_field_id', 'entity_type', 'entity_id'], 'cfv_unique_entity');
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_field_values');
        Schema::dropIfExists('custom_fields');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('approval_workflows');
        Schema::dropIfExists('workflow_execution_logs');
        Schema::dropIfExists('workflow_rules');
    }
};
