<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_endpoints', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('target_url', 500);
            $table->text('secret_encrypted');
            $table->json('subscribed_events');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('webhook_endpoint_id')->constrained('webhook_endpoints')->cascadeOnDelete();
            $table->string('event_name', 80)->index();
            $table->string('idempotency_key', 100)->unique();
            $table->json('payload_json');
            $table->string('signature_hmac', 128);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending, delivered, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        Schema::create('import_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('module', 32)->index();
            $table->string('filename', 255);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('skipped_rows')->default(0);
            $table->json('errors_json')->nullable();
            $table->string('status', 24)->default('completed');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sales_projects', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 200);
            $table->foreignId('customer_id')->constrained('customers');
            $table->date('start_date')->nullable();
            $table->date('expected_end_date')->nullable();
            $table->decimal('estimated_budget', 18, 2)->default(0);
            $table->string('status', 24)->default('active')->index(); // planning, active, on_hold, completed, cancelled
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('partner_type', 24)->default('supplier')->index(); // supplier, distributor, partner, competitor
            $table->string('name', 200);
            $table->string('tax_code', 32)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
        Schema::dropIfExists('sales_projects');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
    }
};
