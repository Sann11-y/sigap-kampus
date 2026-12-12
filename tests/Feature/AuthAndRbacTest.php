<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\Location;
use App\Models\LostFoundItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_route_does_not_exist(): void
    {
        $response = $this->get('/register');

        $response->assertNotFound();
    }

    public function test_landing_page_renders_view_statistics_and_hides_reporter_identity(): void
    {
        $reporter = User::factory()->pelaporMahasiswa()->create([
            'name' => 'Rahasia Pelapor Pribadi',
            'identity_number' => '229998881',
            'email' => 'rahasia.pelapor@sigap.kampus.ac.id',
            'phone_number' => '081999888777',
        ]);
        $location = Location::factory()->create([
            'building_name' => 'Gedung B',
            'room_name' => 'Lab Komputer 1',
        ]);
        $facilityCategory = Category::factory()->fasilitas()->create();
        $itemCategory = Category::factory()->barang()->create(['name' => 'Elektronik']);

        FacilityReport::factory()
            ->completed(5)
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($facilityCategory)
            ->create();

        LostFoundItem::factory()
            ->found('Pos Sarpras Gedung A')
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($itemCategory)
            ->create([
                'item_code' => 'LNF-202612-777',
                'item_name' => 'Power Bank Putih 10000mAh',
                'public_description' => 'Ditemukan di meja barisan depan.',
            ]);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('LNF-202612-777');
        $response->assertSee('Power Bank Putih 10000mAh');
        $response->assertSee('Pos Sarpras Gedung A');
        $response->assertSee('5.00');
        $response->assertDontSee('Rahasia Pelapor Pribadi');
        $response->assertDontSee('229998881');
        $response->assertDontSee('rahasia.pelapor@sigap.kampus.ac.id');
        $response->assertDontSee('081999888777');
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function roleDashboardProvider(): array
    {
        return [
            'pelapor' => [User::ROLE_PELAPOR, '/pelapor/dashboard'],
            'petugas' => [User::ROLE_PETUGAS, '/petugas/tasks'],
            'admin' => [User::ROLE_ADMIN, '/admin/dashboard'],
            'superadmin' => [User::ROLE_SUPERADMIN, '/superadmin/dashboard'],
        ];
    }

    #[DataProvider('roleDashboardProvider')]
    public function test_user_can_login_with_email_and_redirects_to_role_dashboard(string $role, string $expectedPath): void
    {
        $user = $this->createUserForRole($role);

        $response = $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'Sigap2026!',
        ]);

        $response->assertRedirect($expectedPath);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_with_identity_number(): void
    {
        $user = User::factory()->pelaporDosen()->create([
            'identity_number' => '0415088899',
        ]);

        $response = $this->post(route('login.store'), [
            'login' => '0415088899',
            'password' => 'Sigap2026!',
        ]);

        $response->assertRedirect(route('pelapor.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login_and_records_login_failed_audit_log(): void
    {
        $user = User::factory()->pelaporMahasiswa()->inactive()->create([
            'email' => 'nonaktif@sigap.kampus.ac.id',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'login' => 'nonaktif@sigap.kampus.ac.id',
            'password' => 'Sigap2026!',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();

        $auditLog = AuditLog::query()->latest('id')->first();

        $this->assertNotNull($auditLog);
        $this->assertSame(AuditLog::SOURCE_LARAVEL_APP, $auditLog->source);
        $this->assertSame(AuditLog::ACTION_LOGIN_FAILED, $auditLog->action);
        $this->assertSame($user->id, $auditLog->user_id);
        $this->assertSame('account_inactive', $auditLog->new_values['reason'] ?? null);
        $this->assertNotNull($auditLog->ip_address);
        $this->assertStringNotContainsString('Sigap2026!', json_encode($auditLog->new_values));
    }

    public function test_invalid_credentials_record_login_failed_and_enforce_rate_limit(): void
    {
        $user = User::factory()->pelaporMahasiswa()->create([
            'email' => 'bruteforce@sigap.kampus.ac.id',
        ]);
        RateLimiter::clear('bruteforce@sigap.kampus.ac.id|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('login.store'), [
                'login' => $user->email,
                'password' => 'PasswordSalah999!',
            ])->assertSessionHasErrors('login');
        }

        $throttledResponse = $this->post(route('login.store'), [
            'login' => $user->email,
            'password' => 'Sigap2026!',
        ]);

        $throttledResponse->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->assertSame(6, AuditLog::query()->where('action', AuditLog::ACTION_LOGIN_FAILED)->count());

        $latestLog = AuditLog::query()->latest('id')->first();
        $this->assertSame('rate_limited', $latestLog->new_values['reason'] ?? null);
        $this->assertStringNotContainsString('PasswordSalah999!', json_encode($latestLog->new_values));
        $this->assertStringNotContainsString('Sigap2026!', json_encode($latestLog->new_values));
    }

    public function test_deactivated_authenticated_user_is_logged_out_by_active_middleware(): void
    {
        $user = User::factory()->pelaporMahasiswa()->inactive()->create();

        $response = $this->actingAs($user)->get(route('pelapor.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $auditLog = AuditLog::query()->where('action', AuditLog::ACTION_ACCESS_DENIED)->first();
        $this->assertNotNull($auditLog);
        $this->assertSame(AuditLog::SOURCE_LARAVEL_APP, $auditLog->source);
        $this->assertSame($user->id, $auditLog->user_id);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function forbiddenRoleAccessProvider(): array
    {
        return [
            'pelapor accessing admin dashboard' => [User::ROLE_PELAPOR, '/admin/dashboard'],
            'pelapor accessing superadmin dashboard' => [User::ROLE_PELAPOR, '/superadmin/dashboard'],
            'petugas accessing admin dashboard' => [User::ROLE_PETUGAS, '/admin/dashboard'],
            'admin accessing superadmin dashboard' => [User::ROLE_ADMIN, '/superadmin/dashboard'],
            'admin accessing petugas tasks' => [User::ROLE_ADMIN, '/petugas/tasks'],
            'superadmin accessing admin dashboard' => [User::ROLE_SUPERADMIN, '/admin/dashboard'],
            'superadmin accessing pelapor dashboard' => [User::ROLE_SUPERADMIN, '/pelapor/dashboard'],
        ];
    }

    #[DataProvider('forbiddenRoleAccessProvider')]
    public function test_rbac_middleware_forbids_unauthorized_role_and_logs_access_denied(
        string $role,
        string $forbiddenPath,
    ): void {
        $user = $this->createUserForRole($role);

        $response = $this->actingAs($user)->get($forbiddenPath);

        $response->assertForbidden();
        $response->assertSee('HTTP 403');
        $response->assertSee('Akses ke Halaman Ini Ditolak');

        $auditLog = AuditLog::query()->latest('id')->first();
        $this->assertNotNull($auditLog);
        $this->assertSame(AuditLog::SOURCE_LARAVEL_APP, $auditLog->source);
        $this->assertSame(AuditLog::ACTION_ACCESS_DENIED, $auditLog->action);
        $this->assertSame($user->id, $auditLog->user_id);
        $this->assertSame($forbiddenPath, $auditLog->new_values['path'] ?? null);
        $this->assertNotNull($auditLog->ip_address);
    }

    public function test_authenticated_user_visiting_login_redirects_to_own_dashboard_and_can_logout(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_login_and_dashboard_responses_disable_browser_page_caching(): void
    {
        $pelapor = User::factory()->pelaporMahasiswa()->create();

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $loginResponse->headers->get('Cache-Control'));

        $dashboardResponse = $this->actingAs($pelapor)->get(route('pelapor.dashboard'));
        $dashboardResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashboardResponse->headers->get('Cache-Control'));
    }

    private function createUserForRole(string $role): User
    {
        return match ($role) {
            User::ROLE_PETUGAS => User::factory()->petugas()->create(),
            User::ROLE_ADMIN => User::factory()->admin()->create(),
            User::ROLE_SUPERADMIN => User::factory()->superadmin()->create(),
            default => User::factory()->pelaporMahasiswa()->create(),
        };
    }
}
