<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 200);
            $table->string('campaign_type', 32)->default('ads')->index();
            $table->string('objective', 255)->nullable();
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->decimal('budget_amount', 18, 2)->default(0);
            $table->decimal('actual_cost', 18, 2)->default(0);
            $table->string('attribution_model', 24)->default('last_touch'); // first_touch, last_touch
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 24)->default('planned')->index(); // planned, active, paused, completed, cancelled
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('campaign_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->string('member_type', 24); // lead, customer, contact
            $table->unsignedBigInteger('member_id');
            $table->string('member_name_snapshot', 200);
            $table->string('member_email_snapshot', 150)->nullable();
            $table->string('member_status', 24)->default('invited'); // invited, responded, converted, bounced
            $table->string('consent_status', 24)->default('opted_in')->index(); // opted_in, unsubscribed
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'member_type', 'member_id']);
        });

        Schema::create('campaign_attributions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('campaigns')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->decimal('attribution_weight', 8, 4)->default(100);
            $table->decimal('attributed_sales_amount', 18, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['campaign_id', 'order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_attributions');
        Schema::dropIfExists('campaign_members');
        Schema::dropIfExists('campaigns');
    }
};
