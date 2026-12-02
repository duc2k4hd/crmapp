<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->foreignId('parent_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('code', 32)->nullable()->unique()->after('id');
            $table->string('role', 50)->default('Admin')->after('email');
            $table->foreignId('department_id')->nullable()->after('role')->constrained('departments')->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('department_id');
            $table->string('avatar_path', 255)->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('avatar_path');
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->timestamp('last_login_at')->nullable()->after('remember_token');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
        });

        Schema::create('user_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('compact_mode')->default(false);
            $table->boolean('sidebar_collapsed')->default(false);
            $table->string('theme', 20)->default('light');
            $table->string('default_page', 100)->default('dashboard');
            $table->json('dashboard_layout')->nullable();
            $table->json('table_preferences')->nullable();
            $table->json('recent_searches')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('group', 64);
            $table->string('key', 100);
            $table->longText('value')->nullable();
            $table->string('value_type', 20)->default('string');
            $table->boolean('is_encrypted')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['group', 'key']);
        });

        Schema::create('number_sequences', function (Blueprint $table): void {
            $table->id();
            $table->string('scope_key', 64);
            $table->string('prefix', 20);
            $table->boolean('include_year')->default(true);
            $table->string('period_key', 16)->default('');
            $table->unsignedTinyInteger('padding')->default(6);
            $table->unsignedBigInteger('current_number')->default(0);
            $table->timestamps();

            $table->unique(['scope_key', 'period_key']);
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('actor_type', 100)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 80);
            $table->string('entity_type', 120)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->uuid('correlation_id')->nullable();
            $table->string('source', 32)->default('web');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index(['action', 'created_at']);
            $table->index('correlation_id');
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('outbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('event_type', 150);
            $table->string('aggregate_type', 120);
            $table->unsignedBigInteger('aggregate_id');
            $table->json('payload');
            $table->uuid('correlation_id')->nullable();
            $table->string('status', 24)->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('available_at')->useCurrent();
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'available_at']);
            $table->index('correlation_id');
        });

        Schema::create('saved_views', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('module', 64);
            $table->string('name', 100);
            $table->json('columns_json')->nullable();
            $table->json('filters_json')->nullable();
            $table->json('sort_json')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_shared')->default(false);
            $table->timestamps();

            $table->index(['module', 'user_id']);
        });

        Schema::create('scheduler_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('command_name', 120);
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->string('status', 24)->default('running');
            $table->text('summary')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['command_name', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_runs');
        Schema::dropIfExists('saved_views');
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('user_settings');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('department_id');
            $table->dropColumn([
                'code',
                'role',
                'phone',
                'avatar_path',
                'is_active',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'last_login_at',
                'last_login_ip',
            ]);
        });

        Schema::dropIfExists('departments');
    }
};
