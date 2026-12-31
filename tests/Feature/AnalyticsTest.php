<?php

namespace Tests\Feature;

use App\Models\ClickAnalytic;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_get_endpoints_require_authentication(): void
    {
        $endpoints = [
            '/api/analytics/daily-stats',
            '/api/analytics/stats',
            '/api/analytics/three-day-stats',
            '/api/analytics/export-daily',
        ];

        foreach ($endpoints as $endpoint) {
            $this->get($endpoint)->assertUnauthorized();
        }
    }

    public function test_analytics_get_endpoints_forbid_non_admin_users(): void
    {
        $endpoints = [
            '/api/analytics/daily-stats',
            '/api/analytics/stats',
            '/api/analytics/three-day-stats',
            '/api/analytics/export-daily',
        ];

        foreach (['user', 'content_creator'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            foreach ($endpoints as $endpoint) {
                $this->actingAs($user)->get($endpoint)->assertForbidden();
            }
        }
    }

    /**
     * Test daily stats API
     *
     * @return void
     */
    public function test_daily_stats()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        // Tạo dữ liệu mẫu
        UserSession::factory(10)->create();
        ClickAnalytic::factory(20)->create();

        // Gọi API
        $response = $this->actingAs($admin)->get('/api/analytics/daily-stats');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'total_visitors',
                     'total_time_minutes',
                     'total_clicks',
                     'clicks_by_type'
                 ]);

        // Verify dữ liệu
        $data = $response->json();
        $this->assertGreaterThanOrEqual(0, $data['total_visitors']);
        $this->assertGreaterThanOrEqual(0, $data['total_time_minutes']);
        $this->assertGreaterThanOrEqual(0, $data['total_clicks']);
    }

    public function test_admin_can_access_analytics_with_sanctum_token(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->get('/api/analytics/daily-stats')->assertOk();
        $this->get('/api/analytics/stats')->assertOk();
        $this->get('/api/analytics/three-day-stats')->assertOk();
        $this->get('/api/analytics/export-daily')->assertOk();
    }

    /**
     * Test three day stats API
     *
     * @return void
     */
    public function test_three_day_stats()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        // Tạo dữ liệu mẫu
        UserSession::factory(5)->create();
        ClickAnalytic::factory(15)->create();

        // Gọi API
        $response = $this->actingAs($admin)->get('/api/analytics/three-day-stats');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     '*' => [
                         'date',
                         'date_display',
                         'article_clicks',
                         'product_clicks',
                         'total_clicks'
                     ]
                 ]);
    }

    /**
     * Test export daily data
     *
     * @return void
     */
    public function test_export_daily_data()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        // Tạo dữ liệu mẫu
        UserSession::factory(5)->create();
        ClickAnalytic::factory(10)->create();

        // Test export hôm nay
        $today = now()->format('Y-m-d');
        $response = $this->actingAs($admin)->get("/api/analytics/export-daily?date={$today}");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $response->assertHeader('Content-Disposition', "attachment; filename=\"analytics_{$today}.csv\"");

        // Verify có nội dung
        $content = $response->getContent();
        $this->assertNotEmpty($content);
        $this->assertStringContainsString('=== USER SESSIONS ===', $content);
        $this->assertStringContainsString('=== CLICK ANALYTICS ===', $content);
    }

    public function test_export_daily_data_defaults_to_today_when_date_is_omitted_or_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $today = now()->format('Y-m-d');

        $this->actingAs($admin)
            ->get('/api/analytics/export-daily')
            ->assertOk()
            ->assertHeader('Content-Disposition', "attachment; filename=\"analytics_{$today}.csv\"");

        $this->actingAs($admin)
            ->get('/api/analytics/export-daily?date=')
            ->assertOk()
            ->assertHeader('Content-Disposition', "attachment; filename=\"analytics_{$today}.csv\"");
    }

    public function test_export_daily_data_rejects_invalid_dates(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['not-a-date', '2026-02-30', '2026-13-01', '31-12-2026'] as $invalidDate) {
            $this->actingAs($admin)
                ->get("/api/analytics/export-daily?date={$invalidDate}")
                ->assertStatus(422)
                ->assertJsonValidationErrors('date');
        }

        $this->actingAs($admin)
            ->get('/api/analytics/export-daily?date[]=2026-12-31')
            ->assertStatus(422)
            ->assertJsonValidationErrors('date');
    }

    public function test_guest_tracking_counts_clicks_only_for_own_session_id(): void
    {
        // Another anonymous visitor already clicked 3 items during the same window.
        ClickAnalytic::factory(3)->create([
            'user_id' => null,
            'session_id' => 'other-guest-session',
            'clicked_at' => now(),
        ]);

        $startResponse = $this->postJson('/api/analytics/start-session')->assertOk();
        $sessionId = $startResponse->json('session_id');

        $this->assertNotEmpty($sessionId);
        $this->assertIsString($sessionId);

        $this->postJson('/api/analytics/record-click', [
            'item_type' => 'article',
            'item_id' => 10,
            'page_url' => 'http://localhost/article/10',
        ])->assertOk();

        $this->postJson('/api/analytics/record-click', [
            'item_type' => 'product',
            'item_id' => 25,
            'page_url' => 'http://localhost/product/25',
        ])->assertOk();

        $this->assertDatabaseHas('click_analytics', [
            'user_id' => null,
            'session_id' => $sessionId,
            'item_type' => 'article',
            'item_id' => 10,
            'page_url' => 'http://localhost/article/10',
        ]);

        $this->post('/api/analytics/end-session')->assertOk();

        $session = UserSession::where('session_id', $sessionId)->firstOrFail();
        $this->assertNotNull($session->ended_at);
        $this->assertSame(2, (int) $session->total_clicks);
    }

    public function test_authenticated_tracking_records_user_id_and_session_id(): void
    {
        $user = User::factory()->create();

        $startResponse = $this->actingAs($user)
            ->postJson('/api/analytics/start-session')
            ->assertOk();
        $sessionId = $startResponse->json('session_id');

        $this->actingAs($user)
            ->postJson('/api/analytics/record-click', [
                'item_type' => 'product',
                'item_id' => 99,
            ])
            ->assertOk();

        $this->assertDatabaseHas('user_sessions', [
            'user_id' => $user->id,
            'session_id' => $sessionId,
        ]);

        $this->assertDatabaseHas('click_analytics', [
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'item_type' => 'product',
            'item_id' => 99,
        ]);

        $this->actingAs($user)->post('/api/analytics/end-session')->assertOk();

        $session = UserSession::where('session_id', $sessionId)->firstOrFail();
        $this->assertNotNull($session->ended_at);
        $this->assertSame(1, (int) $session->total_clicks);
    }
}
