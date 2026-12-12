<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\ItemClaim;
use App\Models\Location;
use App\Models\LostFoundItem;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_all_eight_tables_and_statistics_view(): void
    {
        $expectedTables = [
            'users',
            'locations',
            'categories',
            'facility_reports',
            'lost_found_items',
            'item_claims',
            'notifications',
            'audit_logs',
        ];

        foreach ($expectedTables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }

        $stats = DB::table('v_rekap_statistik_sigap')->first();

        $this->assertNotNull($stats);
        $this->assertSame(0, (int) $stats->total_laporan_fasilitas);
        $this->assertSame(0, (int) $stats->barang_sudah_dikembalikan);
        $this->assertSame(0, (int) $stats->klaim_menunggu_verifikasi);
    }

    public function test_user_hashes_password_with_bcrypt_encrypts_phone_number_and_hides_sensitive_attributes(): void
    {
        $plainPhone = '081234567890';
        $plainPassword = 'SigapPassword2026!';

        $user = User::factory()->pelaporMahasiswa()->create([
            'password' => $plainPassword,
            'phone_number' => $plainPhone,
        ]);

        $rawRow = DB::table('users')->where('id', $user->id)->first();
        $serialized = $user->fresh()->toArray();

        $this->assertNotNull($rawRow);
        $this->assertStringStartsWith('$2y$', $rawRow->password);
        $this->assertTrue(Hash::check($plainPassword, $rawRow->password));

        $this->assertNotSame($plainPhone, $rawRow->phone_number);
        $this->assertSame($plainPhone, Crypt::decryptString($rawRow->phone_number));
        $this->assertSame($plainPhone, $user->fresh()->phone_number);

        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);
        $this->assertArrayNotHasKey('phone_number', $serialized);
    }

    public function test_item_claim_encrypts_secret_proof_at_rest_and_hides_it_from_serialization(): void
    {
        $secretProof = 'Goresan kecil di sisi kiri dan stiker inisial AB di dalam casing.';

        $claim = ItemClaim::factory()->create([
            'secret_proof_description' => $secretProof,
        ]);

        $rawRow = DB::table('item_claims')->where('id', $claim->id)->first();
        $serialized = $claim->fresh()->toArray();

        $this->assertNotNull($rawRow);
        $this->assertNotSame($secretProof, $rawRow->secret_proof_description);
        $this->assertSame($secretProof, Crypt::decryptString($rawRow->secret_proof_description));
        $this->assertSame($secretProof, $claim->fresh()->secret_proof_description);

        $this->assertArrayNotHasKey('secret_proof_description', $serialized);
    }

    public function test_eloquent_relationships_and_scopes_connect_all_eight_models(): void
    {
        $reporter = User::factory()->pelaporDosen()->create();
        $technician = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $location = Location::factory()->create();
        $facilityCategory = Category::factory()->fasilitas()->create();
        $itemCategory = Category::factory()->barang()->create();

        $report = FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($technician, 'assignee')
            ->for($location)
            ->for($facilityCategory)
            ->create(['status' => FacilityReport::STATUS_DITUGASKAN]);

        $item = LostFoundItem::factory()
            ->found()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($itemCategory)
            ->create();

        $claim = ItemClaim::factory()
            ->approved($admin)
            ->for($item, 'item')
            ->for($reporter, 'claimant')
            ->create();

        $notification = Notification::factory()
            ->for($reporter)
            ->create(['is_read' => false]);

        $auditLog = AuditLog::factory()
            ->for($admin)
            ->create([
                'source' => AuditLog::SOURCE_MYSQL_TRIGGER,
                'db_user' => 'root@localhost',
            ]);

        $this->assertSame($reporter->id, $report->reporter->id);
        $this->assertSame($technician->id, $report->assignee->id);
        $this->assertSame($location->id, $report->location->id);
        $this->assertSame($facilityCategory->id, $report->category->id);
        $this->assertSame(1, $reporter->facilityReports()->count());
        $this->assertSame(1, $technician->assignedFacilityReports()->count());
        $this->assertSame(1, FacilityReport::query()->assignedTo($technician->id)->count());

        $this->assertSame($item->id, $claim->item->id);
        $this->assertSame($reporter->id, $claim->claimant->id);
        $this->assertSame($admin->id, $claim->verifier->id);
        $this->assertSame(1, $item->claims()->count());
        $this->assertSame(1, $admin->verifiedItemClaims()->count());

        $this->assertSame($reporter->id, $notification->user->id);
        $this->assertSame(1, Notification::query()->forUser($reporter->id)->unread()->count());

        $this->assertSame($admin->id, $auditLog->user->id);
        $this->assertSame(1, AuditLog::query()->suspiciousDbUsers()->count());
    }

    public function test_statistics_view_aggregates_reports_priorities_ratings_items_and_claims(): void
    {
        $reporter = User::factory()->pelaporMahasiswa()->create();
        $technician = User::factory()->petugas()->create();
        $location = Location::factory()->create();
        $facilityCategory = Category::factory()->fasilitas()->create();
        $itemCategory = Category::factory()->barang()->create();

        FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($facilityCategory)
            ->create([
                'priority' => FacilityReport::PRIORITY_DARURAT,
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        FacilityReport::factory()
            ->assigned($technician)
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($facilityCategory)
            ->create([
                'priority' => FacilityReport::PRIORITY_TINGGI,
                'status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN,
            ]);

        FacilityReport::factory()
            ->completed(5)
            ->for($reporter, 'reporter')
            ->for($technician, 'assignee')
            ->for($location)
            ->for($facilityCategory)
            ->create(['priority' => FacilityReport::PRIORITY_DARURAT]);

        FacilityReport::factory()
            ->completed(3)
            ->for($reporter, 'reporter')
            ->for($technician, 'assignee')
            ->for($location)
            ->for($facilityCategory)
            ->create(['priority' => FacilityReport::PRIORITY_SEDANG]);

        $foundItem = LostFoundItem::factory()
            ->found()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($itemCategory)
            ->create();

        LostFoundItem::factory()
            ->returned()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($itemCategory)
            ->create();

        ItemClaim::factory()
            ->for($foundItem, 'item')
            ->for($reporter, 'claimant')
            ->create(['status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI]);

        $stats = DB::table('v_rekap_statistik_sigap')->first();

        $this->assertNotNull($stats);
        $this->assertSame(4, (int) $stats->total_laporan_fasilitas);
        $this->assertSame(1, (int) $stats->laporan_menunggu_verifikasi);
        $this->assertSame(1, (int) $stats->laporan_sedang_dikerjakan);
        $this->assertSame(2, (int) $stats->laporan_selesai);
        $this->assertSame(1, (int) $stats->laporan_darurat_aktif);
        $this->assertSame(1, (int) $stats->laporan_tinggi_aktif);
        $this->assertSame(2, (int) $stats->laporan_prioritas_kritis_aktif);
        $this->assertSame(4.0, (float) $stats->rata_rata_rating);
        $this->assertSame(2, (int) $stats->total_laporan_terrating);
        $this->assertSame(2, (int) $stats->total_barang_lost_found);
        $this->assertSame(1, (int) $stats->barang_sudah_dikembalikan);
        $this->assertSame(1, (int) $stats->klaim_menunggu_verifikasi);
    }

    public function test_database_seeder_populates_all_roles_locations_categories_and_is_idempotent(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(7, User::query()->count());
        $this->assertSame(1, User::query()->withRole(User::ROLE_SUPERADMIN)->count());
        $this->assertSame(1, User::query()->withRole(User::ROLE_ADMIN)->count());
        $this->assertSame(2, User::query()->withRole(User::ROLE_PETUGAS)->count());
        $this->assertSame(2, User::query()->where('role', User::ROLE_PELAPOR)->where('reporter_type', User::REPORTER_MAHASISWA)->count());
        $this->assertSame(1, User::query()->where('role', User::ROLE_PELAPOR)->where('reporter_type', User::REPORTER_DOSEN)->count());

        $this->assertSame(10, Location::query()->active()->count());
        $this->assertSame(6, Category::query()->active()->ofType(Category::TYPE_FASILITAS)->count());
        $this->assertSame(6, Category::query()->active()->ofType(Category::TYPE_BARANG)->count());

        $superadmin = User::query()->where('email', 'superadmin@sigap.kampus.ac.id')->first();
        $this->assertModelExists($superadmin);
        $this->assertSame('081100000001', $superadmin->phone_number);
        $this->assertTrue(Hash::check('Sigap2026!', $superadmin->password));
    }
}
