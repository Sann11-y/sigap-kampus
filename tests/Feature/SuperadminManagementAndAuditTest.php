<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SuperadminManagementAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_create_users_with_bcrypt_aes256_phone_and_conditional_reporter_type(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        // Pelapor without reporter_type must fail validation
        $missingReporterType = $this->actingAs($superadmin)->post(route('superadmin.users.store'), [
            'identity_number' => '240100111',
            'name' => 'Mahasiswa Tanpa Jenis',
            'email' => 'mhs.tanpa.jenis@sigap.kampus.ac.id',
            'role' => User::ROLE_PELAPOR,
            'password' => 'Rahasia2026',
            'password_confirmation' => 'Rahasia2026',
            'is_active' => '1',
        ]);
        $missingReporterType->assertSessionHasErrors('reporter_type');

        // Pelapor Mahasiswa created with encrypted phone_number & Bcrypt password
        $createPelapor = $this->actingAs($superadmin)->post(route('superadmin.users.store'), [
            'identity_number' => '240100112',
            'name' => 'Nadia Mahasiswa',
            'email' => 'nadia.mhs@sigap.kampus.ac.id',
            'role' => User::ROLE_PELAPOR,
            'reporter_type' => User::REPORTER_MAHASISWA,
            'phone_number' => '081299887766',
            'password' => 'Rahasia2026',
            'password_confirmation' => 'Rahasia2026',
            'is_active' => '1',
        ]);
        $createPelapor->assertRedirect(route('superadmin.users.index'));

        $pelapor = User::query()->where('email', 'nadia.mhs@sigap.kampus.ac.id')->firstOrFail();
        $rawRow = DB::table('users')->where('id', $pelapor->id)->first();

        $this->assertNotNull($rawRow);
        $this->assertStringStartsWith('$2y$', (string) $rawRow->password);
        $this->assertTrue(Hash::check('Rahasia2026', (string) $rawRow->password));
        $this->assertNotSame('081299887766', $rawRow->phone_number);
        $this->assertSame('081299887766', Crypt::decryptString((string) $rawRow->phone_number));
        $this->assertSame(User::REPORTER_MAHASISWA, $pelapor->reporter_type);

        // Non-pelapor (Petugas) ignores reporter_type and stores NULL
        $createPetugas = $this->actingAs($superadmin)->post(route('superadmin.users.store'), [
            'identity_number' => 'NIP-19920101',
            'name' => 'Teknisi Baru',
            'email' => 'teknisi.baru@sigap.kampus.ac.id',
            'role' => User::ROLE_PETUGAS,
            'reporter_type' => User::REPORTER_DOSEN,
            'password' => 'Teknisi2026',
            'password_confirmation' => 'Teknisi2026',
            'is_active' => '1',
        ]);
        $createPetugas->assertRedirect(route('superadmin.users.index'));

        $petugas = User::query()->where('email', 'teknisi.baru@sigap.kampus.ac.id')->firstOrFail();
        $this->assertSame(User::ROLE_PETUGAS, $petugas->role);
        $this->assertNull($petugas->reporter_type);
    }

    public function test_superadmin_can_change_role_reset_password_and_soft_deactivate_other_user_without_delete(): void
    {
        $superadmin = User::factory()->superadmin()->create();
        $target = User::factory()->pelaporMahasiswa()->create([
            'phone_number' => '081200001111',
        ]);

        // Update role from pelapor -> petugas while leaving phone_number blank preserves existing phone
        $updateResponse = $this->actingAs($superadmin)->patch(route('superadmin.users.update', $target), [
            'identity_number' => $target->identity_number,
            'name' => 'Pelapor Naik Peran',
            'email' => $target->email,
            'role' => User::ROLE_PETUGAS,
            'phone_number' => '',
            'is_active' => '1',
        ]);
        $updateResponse->assertRedirect(route('superadmin.users.index'));

        $target->refresh();
        $this->assertSame(User::ROLE_PETUGAS, $target->role);
        $this->assertNull($target->reporter_type);
        $this->assertSame('081200001111', $target->phone_number);

        // Reset password
        $resetResponse = $this->actingAs($superadmin)->put(route('superadmin.users.password.reset', $target), [
            'password' => 'SandiBaru99',
            'password_confirmation' => 'SandiBaru99',
        ]);
        $resetResponse->assertRedirect(route('superadmin.users.edit', $target));

        $rawPassword = DB::table('users')->where('id', $target->id)->value('password');
        $this->assertStringStartsWith('$2y$', (string) $rawPassword);
        $this->assertTrue(Hash::check('SandiBaru99', (string) $rawPassword));

        // Soft deactivate account
        $toggleResponse = $this->actingAs($superadmin)->patch(route('superadmin.users.toggle', $target));
        $toggleResponse->assertRedirect(route('superadmin.users.index'));
        $this->assertFalse($target->refresh()->is_active);

        // Zero-DELETE: DELETE route must not exist
        $deleteResponse = $this->actingAs($superadmin)->delete('/superadmin/users/'.$target->id);
        $deleteResponse->assertStatus(405);
        $this->assertDatabaseHas('users', ['id' => $target->id]);
    }

    public function test_superadmin_cannot_deactivate_or_demote_own_account_and_records_access_denied(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        // Attempt self-deactivation via toggle
        $toggleSelf = $this->actingAs($superadmin)->patch(route('superadmin.users.toggle', $superadmin));
        $toggleSelf->assertForbidden();
        $this->assertTrue($superadmin->refresh()->is_active);

        // Attempt self-demotion via update
        $demoteSelf = $this->actingAs($superadmin)->patch(route('superadmin.users.update', $superadmin), [
            'identity_number' => $superadmin->identity_number,
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => User::ROLE_ADMIN,
            'is_active' => '1',
        ]);
        $demoteSelf->assertForbidden();
        $this->assertSame(User::ROLE_SUPERADMIN, $superadmin->refresh()->role);

        // Attempt self-deactivation via update
        $deactivateSelfViaUpdate = $this->actingAs($superadmin)->patch(route('superadmin.users.update', $superadmin), [
            'identity_number' => $superadmin->identity_number,
            'name' => $superadmin->name,
            'email' => $superadmin->email,
            'role' => User::ROLE_SUPERADMIN,
            'is_active' => '0',
        ]);
        $deactivateSelfViaUpdate->assertForbidden();
        $this->assertTrue($superadmin->refresh()->is_active);

        $deniedCount = AuditLog::query()
            ->where('source', AuditLog::SOURCE_LARAVEL_APP)
            ->where('action', AuditLog::ACTION_ACCESS_DENIED)
            ->where('user_id', $superadmin->id)
            ->where('table_name', 'users')
            ->where('record_id', $superadmin->id)
            ->count();

        $this->assertSame(3, $deniedCount);
    }

    public function test_superadmin_audit_logs_supports_filters_json_diff_viewer_and_is_strictly_read_only(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        $matchingTriggerLog = AuditLog::factory()->create([
            'source' => AuditLog::SOURCE_MYSQL_TRIGGER,
            'action' => 'FACILITY_REPORT_STATUS_UPDATED',
            'user_id' => null,
            'db_user' => 'sigap_app@localhost',
            'table_name' => 'facility_reports',
            'record_id' => 42,
            'old_values' => ['status' => 'menunggu_verifikasi', 'priority' => 'sedang'],
            'new_values' => ['status' => 'ditugaskan', 'priority' => 'darurat', 'password' => 'should-redact'],
            'ip_address' => null,
            'created_at' => now()->subDays(1),
        ]);

        $olderAppLog = AuditLog::factory()->create([
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_LOGIN_FAILED,
            'user_id' => null,
            'db_user' => null,
            'table_name' => 'users',
            'record_id' => null,
            'old_values' => null,
            'new_values' => ['identifier' => 'attacker@test.local'],
            'ip_address' => '198.51.100.20',
            'created_at' => now()->subDays(10),
        ]);

        $filteredResponse = $this->actingAs($superadmin)->get(route('superadmin.audit-logs.index', [
            'source' => AuditLog::SOURCE_MYSQL_TRIGGER,
            'action' => 'FACILITY_REPORT_STATUS_UPDATED',
            'date_from' => now()->subDays(2)->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d'),
        ]));

        $filteredResponse->assertOk();
        $filteredResponse->assertSee('FACILITY_REPORT_STATUS_UPDATED');
        $filteredResponse->assertSee('sigap-audit-diff-modal');
        $filteredResponse->assertSee('[REDACTED]');
        $filteredResponse->assertDontSee('should-redact');
        $filteredResponse->assertDontSee('198.51.100.20');

        // Standalone read-only diff detail page
        $detailResponse = $this->actingAs($superadmin)->get(route('superadmin.audit-logs.show', $matchingTriggerLog));
        $detailResponse->assertOk();
        $detailResponse->assertSee('menunggu_verifikasi');
        $detailResponse->assertSee('ditugaskan');
        $detailResponse->assertSee('[REDACTED]');
        $detailResponse->assertDontSee('should-redact');

        // Strictly read-only: mutating HTTP methods are rejected with 405
        $this->actingAs($superadmin)->delete('/superadmin/audit-logs/'.$matchingTriggerLog->id)->assertStatus(405);
        $this->actingAs($superadmin)->patch('/superadmin/audit-logs/'.$matchingTriggerLog->id)->assertStatus(405);
        $this->actingAs($superadmin)->post('/superadmin/audit-logs')->assertStatus(405);
        $this->assertDatabaseHas('audit_logs', ['id' => $olderAppLog->id]);
    }

    public function test_superadmin_displays_all_three_automatic_anomaly_detection_banners(): void
    {
        $superadmin = User::factory()->superadmin()->create();

        // Initially no anomalies
        $cleanResponse = $this->actingAs($superadmin)->get(route('superadmin.audit-logs.index'));
        $cleanResponse->assertOk();
        $cleanResponse->assertDontSee('data-anomaly-banner="brute-force"', false);
        $cleanResponse->assertDontSee('data-anomaly-banner="access-denied-spike"', false);
        $cleanResponse->assertDontSee('data-anomaly-banner="suspicious-db-user"', false);

        // 1. >= 5 LOGIN_FAILED from 1 IP within 24h
        AuditLog::factory()->count(5)->create([
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_LOGIN_FAILED,
            'user_id' => null,
            'db_user' => null,
            'ip_address' => '203.0.113.55',
            'created_at' => now()->subMinutes(15),
        ]);

        // 2. Spike of 403 ACCESS_DENIED within 24h
        AuditLog::factory()->count(5)->create([
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => null,
            'db_user' => null,
            'ip_address' => '198.51.100.77',
            'created_at' => now()->subMinutes(10),
        ]);

        // 3. MYSQL_TRIGGER with db_user != 'sigap_app@localhost'
        AuditLog::factory()->create([
            'source' => AuditLog::SOURCE_MYSQL_TRIGGER,
            'action' => 'FACILITY_REPORT_DELETED',
            'user_id' => null,
            'db_user' => 'root@localhost',
            'table_name' => 'facility_reports',
            'record_id' => 999,
            'ip_address' => null,
            'created_at' => now()->subMinutes(5),
        ]);

        foreach (['superadmin.audit-logs.index', 'superadmin.dashboard'] as $routeName) {
            $response = $this->actingAs($superadmin)->get(route($routeName));
            $response->assertOk();
            $response->assertSee('data-anomaly-banner="brute-force"', false);
            $response->assertSee('203.0.113.55');
            $response->assertSee('data-anomaly-banner="access-denied-spike"', false);
            $response->assertSee('198.51.100.77');
            $response->assertSee('data-anomaly-banner="suspicious-db-user"', false);
            $response->assertSee('root@localhost');
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function nonSuperadminRolesProvider(): array
    {
        return [
            'admin blocked from superadmin users' => ['admin', 'superadmin.users.index'],
            'admin blocked from superadmin audit logs' => ['admin', 'superadmin.audit-logs.index'],
            'petugas blocked from superadmin users' => ['petugas', 'superadmin.users.index'],
            'pelapor blocked from superadmin audit logs' => ['pelapor', 'superadmin.audit-logs.index'],
        ];
    }

    #[DataProvider('nonSuperadminRolesProvider')]
    public function test_non_superadmin_roles_are_blocked_from_superadmin_routes_with_403_and_audit_log(string $role, string $routeName): void
    {
        $actor = match ($role) {
            'admin' => User::factory()->admin()->create(),
            'petugas' => User::factory()->petugas()->create(),
            default => User::factory()->pelaporMahasiswa()->create(),
        };

        $response = $this->actingAs($actor)->get(route($routeName));

        $response->assertForbidden();
        $this->assertDatabaseHas('audit_logs', [
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => $actor->id,
        ]);
    }
}
