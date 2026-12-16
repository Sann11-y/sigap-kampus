<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_updates_encrypted_phone_and_avatar_while_keeping_identity_fields_read_only(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $user = User::factory()->pelaporMahasiswa()->create([
            'name' => 'Aisyah Putri',
            'identity_number' => '220101001',
            'email' => 'aisyah@sigap.kampus.ac.id',
            'phone_number' => '081111111111',
        ]);

        $response = $this->actingAs($user)->patch(route('profile.update'), [
            'phone_number' => '085712345678',
            'avatar' => UploadedFile::fake()->image('profil.jpg', 300, 300),
            'name' => 'Nama Palsu',
            'identity_number' => '999999999',
            'email' => 'attacker@evil.test',
            'role' => User::ROLE_SUPERADMIN,
            'reporter_type' => User::REPORTER_DOSEN,
            'is_active' => false,
        ]);

        $response->assertRedirect(route('profile.edit'));

        $freshUser = $user->fresh();
        $rawRow = DB::table('users')->where('id', $user->id)->first();

        $this->assertSame('085712345678', $freshUser->phone_number);
        $this->assertNotSame('085712345678', $rawRow->phone_number);
        $this->assertSame('085712345678', Crypt::decryptString($rawRow->phone_number));
        $this->assertNotNull($freshUser->avatar_path);
        $disk->assertExists($freshUser->avatar_path);

        $this->assertSame('Aisyah Putri', $freshUser->name);
        $this->assertSame('220101001', $freshUser->identity_number);
        $this->assertSame('aisyah@sigap.kampus.ac.id', $freshUser->email);
        $this->assertSame(User::ROLE_PELAPOR, $freshUser->role);
        $this->assertSame(User::REPORTER_MAHASISWA, $freshUser->reporter_type);
        $this->assertTrue($freshUser->is_active);
    }

    public function test_profile_password_update_enforces_current_password_and_strength_policy(): void
    {
        $user = User::factory()->petugas()->create();

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'Salah1234',
                'password' => 'Baru2026!',
                'password_confirmation' => 'Baru2026!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'Sigap2026!',
                'password' => 'tanpaangka',
                'password_confirmation' => 'tanpaangka',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'Sigap2026!',
                'password' => 'SigapBaru2026',
                'password_confirmation' => 'SigapBaru2026',
            ])
            ->assertRedirect(route('profile.edit'));

        $rawPassword = DB::table('users')->where('id', $user->id)->value('password');
        $this->assertStringStartsWith('$2y$', $rawPassword);
        $this->assertTrue(Hash::check('SigapBaru2026', $rawPassword));
    }

    public function test_notifications_page_scopes_to_owner_and_marks_as_read_without_deleting(): void
    {
        $owner = User::factory()->pelaporMahasiswa()->create();
        $otherUser = User::factory()->pelaporDosen()->create();

        $ownUnread = Notification::factory()->for($owner)->create([
            'title' => 'Tiket Anda Sedang Dikerjakan',
            'is_read' => false,
        ]);
        $ownSecondUnread = Notification::factory()->for($owner)->create([
            'title' => 'Klaim Anda Diterima',
            'is_read' => false,
        ]);
        Notification::factory()->for($otherUser)->create([
            'title' => 'Notifikasi Milik Pengguna Lain',
            'is_read' => false,
        ]);

        $indexResponse = $this->actingAs($owner)->get(route('notifications.index'));

        $indexResponse->assertOk();
        $indexResponse->assertSee('Tiket Anda Sedang Dikerjakan');
        $indexResponse->assertSee('Klaim Anda Diterima');
        $indexResponse->assertDontSee('Notifikasi Milik Pengguna Lain');

        $this->actingAs($owner)
            ->patch(route('notifications.read', $ownUnread))
            ->assertRedirect();

        $this->assertTrue($ownUnread->fresh()->is_read);
        $this->assertFalse($ownSecondUnread->fresh()->is_read);

        $this->actingAs($owner)
            ->patch(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertTrue($ownSecondUnread->fresh()->is_read);
        $this->assertSame(3, Notification::query()->count());
    }

    public function test_marking_another_users_notification_returns_403_and_logs_access_denied(): void
    {
        $attacker = User::factory()->pelaporMahasiswa()->create();
        $victim = User::factory()->pelaporDosen()->create();
        $victimNotification = Notification::factory()->for($victim)->create(['is_read' => false]);

        $response = $this->actingAs($attacker)->patch(route('notifications.read', $victimNotification));

        $response->assertForbidden();
        $this->assertFalse($victimNotification->fresh()->is_read);

        $auditLog = AuditLog::query()->latest('id')->first();
        $this->assertNotNull($auditLog);
        $this->assertSame(AuditLog::SOURCE_LARAVEL_APP, $auditLog->source);
        $this->assertSame(AuditLog::ACTION_ACCESS_DENIED, $auditLog->action);
        $this->assertSame($attacker->id, $auditLog->user_id);
        $this->assertSame('notifications', $auditLog->table_name);
        $this->assertSame($victimNotification->id, $auditLog->record_id);
    }

    public function test_role_dashboards_render_expected_navigation_shells_and_brand_assets(): void
    {
        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $superadmin = User::factory()->superadmin()->create();

        $this->actingAs($pelapor)
            ->get(route('pelapor.dashboard'))
            ->assertOk()
            ->assertSee('favicon.svg')
            ->assertSee('sigap-kampus-horizontal-color.svg')
            ->assertSee('Navigasi Bawah Pelapor')
            ->assertSee('pb-24');

        $this->actingAs($petugas)
            ->get(route('petugas.tasks.index'))
            ->assertOk()
            ->assertSee('sigap-kampus-horizontal-on-dark.svg')
            ->assertSee('id="sigap-sidebar"', false)
            ->assertSee('Navigasi Bawah Petugas')
            ->assertSee('pb-24');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('sigap-kampus-horizontal-on-dark.svg')
            ->assertSee('id="sigap-sidebar"', false)
            ->assertSee('Dashboard Admin Sarpras');

        $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('sigap-kampus-horizontal-on-dark.svg')
            ->assertSee('id="sigap-sidebar"', false)
            ->assertSee('Dashboard Keamanan');
    }
}
