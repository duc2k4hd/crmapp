<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customer_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 64);
            $table->string('slug', 80)->unique();
            $table->string('color', 16)->default('#2563EB');
            $table->timestamps();
        });

        Schema::create('taggables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->string('taggable_type', 120);
            $table->unsignedBigInteger('taggable_id');
            $table->timestamps();

            $table->unique(['tag_id', 'taggable_type', 'taggable_id'], 'taggables_unique');
            $table->index(['taggable_type', 'taggable_id']);
        });

        Schema::create('lead_pools', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('full_name', 150);
            $table->string('company_name', 200)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('normalized_phone', 30)->nullable()->index();
            $table->string('email', 150)->nullable();
            $table->string('normalized_email', 150)->nullable()->index();
            $table->text('need_description')->nullable();
            $table->string('interested_products', 255)->nullable();
            $table->foreignId('source_id')->nullable()->constrained('lead_sources')->nullOnDelete();
            $table->string('source_channel', 64)->nullable();
            $table->string('campaign_name', 150)->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('priority', 20)->default('normal');
            $table->string('status', 32)->default('new');
            $table->text('notes')->nullable();
            $table->json('source_payload')->nullable();
            $table->string('idempotency_key', 128)->nullable()->unique();
            $table->string('converted_to_type', 120)->nullable();
            $table->unsignedBigInteger('converted_to_id')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['status', 'received_at']);
            $table->index(['assigned_to', 'status']);
        });

        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('salutation', 32)->nullable();
            $table->string('full_name', 150);
            $table->string('job_title', 120)->nullable();
            $table->string('company_name', 200)->nullable();
            $table->string('entity_type', 24)->default('individual');
            $table->string('phone', 30)->nullable();
            $table->string('normalized_phone', 30)->nullable()->index();
            $table->string('secondary_phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('normalized_email', 150)->nullable()->index();
            $table->string('website', 200)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('industry', 120)->nullable();
            $table->string('company_size', 64)->nullable();
            $table->text('need')->nullable();
            $table->string('interested_products', 255)->nullable();
            $table->decimal('expected_budget', 18, 2)->nullable();
            $table->foreignId('source_id')->nullable()->constrained('lead_sources')->nullOnDelete();
            $table->foreignId('source_lead_pool_id')->nullable()->constrained('lead_pools')->nullOnDelete();
            $table->string('referrer_name', 150)->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('rating', 20)->default('warm');
            $table->unsignedSmallInteger('score')->default(0);
            $table->json('score_breakdown')->nullable();
            $table->string('status', 32)->default('uncontacted');
            $table->timestamp('last_care_at')->nullable();
            $table->timestamp('next_care_at')->nullable();
            $table->string('unqualified_reason', 255)->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'status', 'created_at']);
        });

        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 200);
            $table->string('short_name', 80)->nullable();
            $table->string('entity_kind', 24)->default('organization');
            $table->foreignId('customer_type_id')->nullable()->constrained('customer_types')->nullOnDelete();
            $table->foreignId('customer_group_id')->nullable()->constrained('customer_groups')->nullOnDelete();
            $table->string('tax_code', 32)->nullable()->index();
            $table->string('representative_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('normalized_phone', 30)->nullable()->index();
            $table->string('email', 150)->nullable();
            $table->string('normalized_email', 150)->nullable()->index();
            $table->string('website', 200)->nullable();
            $table->string('industry', 120)->nullable();
            $table->string('company_size', 64)->nullable();
            $table->foreignId('source_id')->nullable()->constrained('lead_sources')->nullOnDelete();
            $table->foreignId('source_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->date('became_customer_at')->nullable();
            $table->string('status', 32)->default('new');
            $table->string('rating', 20)->nullable();
            $table->decimal('credit_limit', 18, 2)->default(0);
            $table->unsignedSmallInteger('debt_days')->default(0);
            $table->string('payment_terms', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->foreignId('merged_into_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'status', 'created_at']);
        });

        Schema::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('address_type', 32)->default('headquarters');
            $table->string('label', 120)->nullable();
            $table->string('address_line', 300);
            $table->string('ward', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->string('province', 120)->nullable();
            $table->string('country', 80)->default('Việt Nam');
            $table->string('postal_code', 20)->nullable();
            $table->string('geo_version', 32)->default('vn-2026');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_historical')->default(false);
            $table->timestamps();

            $table->index(['customer_id', 'address_type']);
        });

        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('salutation', 32)->nullable();
            $table->string('full_name', 150);
            $table->string('job_title', 120)->nullable();
            $table->string('department_name', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('normalized_phone', 30)->nullable()->index();
            $table->string('personal_email', 150)->nullable();
            $table->string('normalized_personal_email', 150)->nullable();
            $table->string('work_email', 150)->nullable();
            $table->string('normalized_work_email', 150)->nullable()->index();
            $table->string('address', 300)->nullable();
            $table->date('birthday')->nullable();
            $table->string('decision_role', 64)->nullable();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('status', 32)->default('active');
            $table->text('notes')->nullable();
            $table->string('search_text_ascii', 500)->nullable()->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['owner_id', 'status']);
        });

        Schema::create('customer_contacts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('contact_id')->constrained('contacts')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_representative')->default(false);
            $table->boolean('is_invoice_recipient')->default(false);
            $table->boolean('is_delivery_recipient')->default(false);
            $table->string('employment_status', 24)->default('active');
            $table->date('started_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->timestamps();

            $table->unique(['customer_id', 'contact_id']);
        });

        Schema::create('lead_conversions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->unique()->constrained('leads')->restrictOnDelete();
            $table->foreignId('target_customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('target_contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            $table->unsignedBigInteger('target_opportunity_id')->nullable();
            $table->string('conversion_mode', 32)->default('new_customer');
            $table->json('field_mapping_json')->nullable();
            $table->foreignId('converted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('converted_at');
            $table->timestamps();
        });

        Schema::create('customer_merges', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type', 32);
            $table->unsignedBigInteger('master_id');
            $table->json('merged_ids_json');
            $table->json('field_choices_json');
            $table->foreignId('merged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('merged_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['entity_type', 'master_id']);
        });

        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->string('notable_type', 120);
            $table->unsignedBigInteger('notable_id');
            $table->text('content');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['notable_type', 'notable_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
        Schema::dropIfExists('customer_merges');
        Schema::dropIfExists('lead_conversions');
        Schema::dropIfExists('customer_contacts');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('lead_pools');
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('customer_types');
        Schema::dropIfExists('customer_groups');
        Schema::dropIfExists('lead_sources');
    }
};
