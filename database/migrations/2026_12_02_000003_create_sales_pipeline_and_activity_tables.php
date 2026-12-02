<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_pipelines', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pipeline_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pipeline_id')->constrained('sales_pipelines')->restrictOnDelete();
            $table->string('name', 120);
            $table->unsignedSmallInteger('sort_order');
            $table->string('color', 16)->default('#2563EB');
            $table->decimal('default_probability', 8, 4)->default(0);
            $table->string('forecast_category', 20)->default('open'); // open, won, lost
            $table->unsignedSmallInteger('max_days_in_stage')->nullable();
            $table->json('required_fields')->nullable();
            $table->json('required_checklist')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['pipeline_id', 'sort_order']);
            $table->index(['pipeline_id', 'forecast_category']);
        });

        Schema::create('opportunities', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 200);
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('source_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->unsignedBigInteger('sales_project_id')->nullable();
            $table->foreignId('pipeline_id')->constrained('sales_pipelines')->restrictOnDelete();
            $table->foreignId('stage_id')->constrained('pipeline_stages')->restrictOnDelete();
            $table->decimal('expected_value', 18, 2)->default(0);
            $table->decimal('official_value', 18, 2)->default(0);
            $table->string('value_source', 32)->default('manual');
            $table->decimal('win_probability', 8, 4)->default(0);
            $table->decimal('weighted_value', 18, 2)->default(0);
            $table->date('expected_close_date')->nullable();
            $table->timestamp('stage_entered_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->string('status', 20)->default('open'); // open, won, lost
            $table->string('won_reason', 255)->nullable();
            $table->string('lost_reason', 255)->nullable();
            $table->text('close_note')->nullable();
            $table->decimal('budget_amount', 18, 2)->nullable();
            $table->text('need_summary')->nullable();
            $table->string('interested_products', 255)->nullable();
            $table->string('competitors_summary', 255)->nullable();
            $table->foreignId('decision_maker_contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('next_action', 255)->nullable();
            $table->date('next_care_date')->nullable();
            $table->json('checklist_progress')->nullable();
            $table->text('notes')->nullable();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'pipeline_id', 'stage_id']);
            $table->index(['customer_id', 'status']);
            $table->index(['owner_id', 'status', 'expected_close_date']);
        });

        Schema::create('opportunity_stage_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('opportunity_id')->constrained('opportunities')->restrictOnDelete();
            $table->foreignId('from_stage_id')->nullable()->constrained('pipeline_stages')->nullOnDelete();
            $table->foreignId('to_stage_id')->constrained('pipeline_stages')->restrictOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at')->useCurrent();
            $table->unsignedInteger('duration_seconds_in_previous_stage')->default(0);
            $table->decimal('value_at_change', 18, 2)->default(0);
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index(['opportunity_id', 'changed_at']);
        });

        Schema::create('activities', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 24); // task, call, email, meeting, visit, care
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('outcome', 255)->nullable();
            $table->string('next_action', 255)->nullable();
            $table->string('priority', 20)->default('normal');
            $table->string('status', 24)->default('pending'); // pending, in_progress, completed, cancelled, missed
            $table->date('planned_date')->nullable();
            $table->timestamp('due_date')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('call_direction', 16)->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'planned_date']);
            $table->index(['status', 'due_date']);
            $table->index(['assigned_to', 'status']);
        });

        Schema::create('activity_relations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->string('relatable_type', 120);
            $table->unsignedBigInteger('relatable_id');
            $table->timestamps();

            $table->unique(['activity_id', 'relatable_type', 'relatable_id'], 'activity_relations_unique');
            $table->index(['relatable_type', 'relatable_id']);
        });

        Schema::create('activity_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('activity_id')->constrained('activities')->cascadeOnDelete();
            $table->timestamp('remind_at');
            $table->string('channel', 24)->default('in_app');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['sent_at', 'remind_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_reminders');
        Schema::dropIfExists('activity_relations');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('opportunity_stage_histories');
        Schema::dropIfExists('opportunities');
        Schema::dropIfExists('pipeline_stages');
        Schema::dropIfExists('sales_pipelines');
    }
};
