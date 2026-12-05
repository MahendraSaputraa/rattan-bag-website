<?php

namespace Tests\Feature;

use App\Filament\Resources\VisitResource\Pages\ListVisits;
use App\Filament\Widgets\DailyVisitsChart;
use App\Filament\Widgets\MostViewedProductsWidget;
use App\Filament\Widgets\VisitStatsOverview;
use App\Models\Category;
use App\Models\PageView;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5VisitTrackingAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0.0.0 Safari/537.36';

    public function test_public_navigation_records_visit_and_product_page_view(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'slug' => 'tas-rotan-bulat-test',
        ]);

        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/id')
            ->assertOk();

        $this->assertDatabaseCount('visits', 1);
        $this->assertDatabaseCount('page_views', 1);

        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/id/produk/' . $product->slug)
            ->assertOk();

        $visit = Visit::query()->firstOrFail();
        $this->assertSame(2, $visit->page_count);
        $this->assertSame('desktop', $visit->device_type);
        $this->assertSame('id', $visit->locale);
        $this->assertSame('/id', $visit->landing_page);
        $this->assertDatabaseHas('page_views', [
            'visit_id' => $visit->id,
            'product_id' => $product->id,
        ]);
    }

    public function test_admin_routes_and_bot_requests_are_not_recorded(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')
            ->get('/id')
            ->assertOk();

        $this->withHeader('User-Agent', 'curl/8.0.1')
            ->get('/id/produk')
            ->assertOk();

        $this->actingAs($admin)
            ->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/admin')
            ->assertOk();

        $this->assertDatabaseCount('visits', 0);
        $this->assertDatabaseCount('page_views', 0);
    }

    public function test_ping_updates_visit_and_page_view_duration(): void
    {
        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/id')
            ->assertOk();

        $visit = Visit::query()->firstOrFail();
        $pageView = PageView::query()->firstOrFail();

        $visit->update(['started_at' => now()->subSeconds(45), 'last_active_at' => now()->subSeconds(30)]);
        $pageView->update(['viewed_at' => now()->subSeconds(45)]);

        $this->post('/visit/ping')->assertNoContent();

        $visit->refresh();
        $pageView->refresh();

        $this->assertGreaterThanOrEqual(40, $visit->duration_seconds);
        $this->assertGreaterThanOrEqual(40, $pageView->duration_seconds);
    }

    public function test_expired_visit_timeout_starts_a_new_visit_record(): void
    {
        Setting::setValue('visit_timeout_minutes', '30');

        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/id')
            ->assertOk();

        $firstVisit = Visit::query()->firstOrFail();
        $firstVisit->update(['last_active_at' => now()->subMinutes(35)]);

        $this->withHeader('User-Agent', self::BROWSER_UA)
            ->get('/id/produk')
            ->assertOk();

        $this->assertDatabaseCount('visits', 2);
    }

    public function test_prune_command_deletes_only_old_visits(): void
    {
        Setting::setValue('visit_retention_days', '365');

        $oldVisit = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now()->subDays(400),
            'last_active_at' => now()->subDays(400),
            'duration_seconds' => 60,
            'page_count' => 2,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'mobile',
            'is_bot' => false,
        ]);

        PageView::query()->create([
            'visit_id' => $oldVisit->id,
            'page_url' => '/id',
            'viewed_at' => now()->subDays(400),
            'duration_seconds' => 60,
        ]);

        $recentVisit = Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now()->subDays(10),
            'last_active_at' => now()->subDays(10),
            'duration_seconds' => 30,
            'page_count' => 1,
            'landing_page' => '/en',
            'locale' => 'en',
            'device_type' => 'desktop',
            'is_bot' => false,
        ]);

        $this->artisan('visits:prune')->assertSuccessful();

        $this->assertDatabaseMissing('visits', ['id' => $oldVisit->id]);
        $this->assertDatabaseCount('page_views', 0);
        $this->assertDatabaseHas('visits', ['id' => $recentVisit->id]);
    }

    public function test_admin_can_view_analytics_dashboard_and_read_only_visits_with_csv_export(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Visit::query()->create([
            'visit_token' => (string) Str::uuid(),
            'started_at' => now(),
            'last_active_at' => now(),
            'duration_seconds' => 125,
            'page_count' => 3,
            'landing_page' => '/id',
            'locale' => 'id',
            'device_type' => 'desktop',
            'is_bot' => false,
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSeeLivewire(VisitStatsOverview::class)
            ->assertSeeLivewire(DailyVisitsChart::class)
            ->assertSeeLivewire(MostViewedProductsWidget::class);

        $this->actingAs($admin);
        Livewire::test(VisitStatsOverview::class)
            ->assertSee('Ringkasan Kunjungan')
            ->assertSee('Kunjungan Hari Ini');
        Livewire::test(DailyVisitsChart::class)->assertOk();
        Livewire::test(MostViewedProductsWidget::class)
            ->assertSee('Produk Paling Sering Dilihat');

        $this->actingAs($admin)
            ->get('/admin/visits')
            ->assertOk()
            ->assertSee('/id');

        Livewire::test(ListVisits::class)
            ->callAction('exportCsv')
            ->assertFileDownloaded();
    }
}
