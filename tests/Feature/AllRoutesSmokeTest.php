<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllRoutesSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_primary_crm_screens_render_successfully_after_full_seed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'Admin')->firstOrFail();

        $this->get('/health')->assertOk()->assertJsonPath('status', 'ok');

        $routes = [
            'dashboard',
            'tasks.index',
            'activities.index',
            'calendar.index',
            'notifications.index',
            'lead-pools.index',
            'leads.index',
            'leads.create',
            'customers.index',
            'customers.create',
            'customers.merge.form',
            'contacts.index',
            'contacts.create',
            'opportunities.index',
            'opportunities.kanban',
            'opportunities.create',
            'pipelines.index',
            'products.index',
            'products.create',
            'price-policies.index',
            'promotions.index',
            'quotations.index',
            'quotations.create',
            'orders.index',
            'orders.create',
            'contracts.index',
            'contracts.create',
            'sales-recognitions.index',
            'inventory.index',
            'deliveries.index',
            'purchase-requests.index',
            'invoices.index',
            'payments.index',
            'receivables.index',
            'sales-returns.index',
            'care-cards.index',
            'support-tickets.index',
            'warranties.index',
            'campaigns.index',
            'reports.index',
            'targets.index',
            'automation.index',
            'integrations.index',
            'admin.users.index',
            'admin.roles.index',
            'audit-logs.index',
            'security.index',
            'settings.index',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));
            $response->assertOk();
        }
    }

    public function test_global_search_returns_extended_module_shortcuts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('role', 'Admin')->firstOrFail();

        $this->actingAs($admin)
            ->getJson(route('api.v1.search', ['q' => 'bao hanh']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Bảo Hành & Serial']);

        $this->actingAs($admin)
            ->getJson(route('api.v1.search', ['q' => 'webhook']))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Dữ Liệu & Tích Hợp']);
    }
}
