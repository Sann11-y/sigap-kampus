<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\Location;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminSarprasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_reads_statistics_from_view_and_displays_operational_links(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->pelaporMahasiswa()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->fasilitas()->create();

        FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
                'priority' => FacilityReport::PRIORITY_DARURAT,
            ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Admin Sarpras');
        $response->assertViewHas('stats', function (?object $stats): bool {
            return $stats !== null
                && (int) ($stats->total_laporan_fasilitas ?? 0) === 1
                && (int) ($stats->laporan_darurat_aktif ?? 0) === 1;
        });
        $response->assertSee(route('admin.fasilitas.index'));
        $response->assertSee(route('admin.locations.index'));
        $response->assertSee(route('admin.categories.index'));
        $response->assertSee(route('admin.rekap.export'));
    }

    public function test_admin_can_verify_set_priority_and_assign_facility_report_to_active_technician(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Operasional']);
        $reporter = User::factory()->pelaporMahasiswa()->create();
        $technician = User::factory()->petugas()->create(['name' => 'Teknisi Listrik']);
        $location = Location::factory()->create();
        $category = Category::factory()->fasilitas()->create();

        $report = FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'SIGAP-FAS-20261214-0101',
                'title' => 'Panel Listrik Berasap',
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
                'priority' => FacilityReport::PRIORITY_SEDANG,
                'assigned_to' => null,
            ]);

        $response = $this->actingAs($admin)->patch(route('admin.fasilitas.verify', $report), [
            'decision' => FacilityReport::STATUS_DITUGASKAN,
            'priority' => FacilityReport::PRIORITY_DARURAT,
            'assigned_to' => $technician->id,
            'admin_note' => 'Segera cek MCB utama gedung.',
        ]);

        $response->assertRedirect(route('admin.fasilitas.show', $report));
        $response->assertSessionHas('status');

        $report->refresh();
        $this->assertSame(FacilityReport::STATUS_DITUGASKAN, $report->status);
        $this->assertSame(FacilityReport::PRIORITY_DARURAT, $report->priority);
        $this->assertSame($technician->id, $report->assigned_to);
        $this->assertSame('Segera cek MCB utama gedung.', $report->admin_note);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $technician->id,
            'type' => Notification::TYPE_FASILITAS,
            'reference_code' => 'SIGAP-FAS-20261214-0101',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'type' => Notification::TYPE_FASILITAS,
            'reference_code' => 'SIGAP-FAS-20261214-0101',
        ]);
    }

    public function test_admin_cannot_assign_report_to_inactive_technician_or_non_petugas_role(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->pelaporMahasiswa()->create();
        $inactiveTech = User::factory()->petugas()->inactive()->create();
        $otherAdmin = User::factory()->admin()->create();

        $report = FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for(Location::factory())
            ->for(Category::factory()->fasilitas())
            ->create([
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
                'assigned_to' => null,
            ]);

        $inactiveResponse = $this->actingAs($admin)->patch(route('admin.fasilitas.verify', $report), [
            'decision' => FacilityReport::STATUS_DITUGASKAN,
            'priority' => FacilityReport::PRIORITY_TINGGI,
            'assigned_to' => $inactiveTech->id,
        ]);
        $inactiveResponse->assertSessionHasErrors('assigned_to');

        $wrongRoleResponse = $this->actingAs($admin)->patch(route('admin.fasilitas.verify', $report), [
            'decision' => FacilityReport::STATUS_DITUGASKAN,
            'priority' => FacilityReport::PRIORITY_TINGGI,
            'assigned_to' => $otherAdmin->id,
        ]);
        $wrongRoleResponse->assertSessionHasErrors('assigned_to');

        $report->refresh();
        $this->assertSame(FacilityReport::STATUS_MENUNGGU_VERIFIKASI, $report->status);
        $this->assertNull($report->assigned_to);
    }

    public function test_admin_can_reject_pending_report_with_mandatory_reason(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->pelaporMahasiswa()->create();
        $report = FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for(Location::factory())
            ->for(Category::factory()->fasilitas())
            ->create([
                'ticket_code' => 'SIGAP-FAS-20261214-0102',
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
                'assigned_to' => null,
            ]);

        $missingReasonResponse = $this->actingAs($admin)->patch(route('admin.fasilitas.verify', $report), [
            'decision' => FacilityReport::STATUS_DITOLAK,
            'admin_note' => 'Pendek',
        ]);
        $missingReasonResponse->assertSessionHasErrors('admin_note');

        $rejectResponse = $this->actingAs($admin)->patch(route('admin.fasilitas.verify', $report), [
            'decision' => FacilityReport::STATUS_DITOLAK,
            'admin_note' => 'Laporan merupakan duplikat dari tiket perbaikan sebelumnya.',
        ]);

        $rejectResponse->assertRedirect(route('admin.fasilitas.show', $report));

        $report->refresh();
        $this->assertSame(FacilityReport::STATUS_DITOLAK, $report->status);
        $this->assertSame('Laporan merupakan duplikat dari tiket perbaikan sebelumnya.', $report->admin_note);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'reference_code' => 'SIGAP-FAS-20261214-0102',
            'title' => 'Laporan Fasilitas Ditolak',
        ]);
    }

    public function test_admin_can_confirm_completion_and_reopen_report_waiting_for_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->pelaporDosen()->create();
        $technician = User::factory()->petugas()->create();

        $reportToReopen = FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($technician, 'assignee')
            ->for(Location::factory())
            ->for(Category::factory()->fasilitas())
            ->create([
                'ticket_code' => 'SIGAP-FAS-20261214-0103',
                'status' => FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
            ]);

        $reopenResponse = $this->actingAs($admin)->patch(route('admin.fasilitas.review', $reportToReopen), [
            'decision' => 'reopen',
            'admin_note' => 'Foto bukti perbaikan belum jelas dan kebocoran masih terlihat.',
        ]);
        $reopenResponse->assertRedirect(route('admin.fasilitas.show', $reportToReopen));

        $reportToReopen->refresh();
        $this->assertSame(FacilityReport::STATUS_SEDANG_DIKERJAKAN, $reportToReopen->status);
        $this->assertNull($reportToReopen->completed_at);

        $reportToConfirm = FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($technician, 'assignee')
            ->for(Location::factory())
            ->for(Category::factory()->fasilitas())
            ->create([
                'ticket_code' => 'SIGAP-FAS-20261214-0104',
                'status' => FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
            ]);

        $confirmResponse = $this->actingAs($admin)->patch(route('admin.fasilitas.review', $reportToConfirm), [
            'decision' => FacilityReport::STATUS_SELESAI,
            'admin_note' => 'Perbaikan telah diverifikasi dengan baik.',
        ]);
        $confirmResponse->assertRedirect(route('admin.fasilitas.show', $reportToConfirm));

        $reportToConfirm->refresh();
        $this->assertSame(FacilityReport::STATUS_SELESAI, $reportToConfirm->status);
        $this->assertNotNull($reportToConfirm->completed_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'reference_code' => 'SIGAP-FAS-20261214-0104',
            'title' => 'Perbaikan Fasilitas Selesai',
        ]);
    }

    public function test_admin_cannot_verify_already_assigned_report_and_records_access_denied(): void
    {
        $admin = User::factory()->admin()->create();
        $technician = User::factory()->petugas()->create();
        $report = FacilityReport::factory()
            ->for(User::factory()->pelaporMahasiswa(), 'reporter')
            ->for($technician, 'assignee')
            ->for(Location::factory())
            ->for(Category::factory()->fasilitas())
            ->create([
                'status' => FacilityReport::STATUS_DITUGASKAN,
            ]);

        $response = $this->actingAs($admin)->patch(route('admin.fasilitas.verify', $report), [
            'decision' => FacilityReport::STATUS_DITUGASKAN,
            'priority' => FacilityReport::PRIORITY_TINGGI,
            'assigned_to' => $technician->id,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas('audit_logs', [
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => $admin->id,
            'table_name' => 'facility_reports',
            'record_id' => $report->id,
        ]);
    }

    public function test_admin_can_crud_locations_with_soft_deactivation_and_zero_delete(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->actingAs($admin)->post(route('admin.locations.store'), [
            'building_name' => 'Gedung Inovasi',
            'floor' => 'Lantai 3',
            'room_name' => 'Lab Jaringan 302',
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('admin.locations.index'));
        $location = Location::query()->where('room_name', 'Lab Jaringan 302')->firstOrFail();
        $this->assertTrue($location->is_active);

        $duplicateResponse = $this->actingAs($admin)->post(route('admin.locations.store'), [
            'building_name' => 'Gedung Inovasi',
            'floor' => 'Lantai 3',
            'room_name' => 'Lab Jaringan 302',
            'is_active' => '1',
        ]);
        $duplicateResponse->assertSessionHasErrors('room_name');

        $updateResponse = $this->actingAs($admin)->patch(route('admin.locations.update', $location), [
            'building_name' => 'Gedung Inovasi',
            'floor' => 'Lantai 3',
            'room_name' => 'Lab Keamanan Siber 302',
            'is_active' => '1',
        ]);
        $updateResponse->assertRedirect(route('admin.locations.index'));
        $this->assertSame('Lab Keamanan Siber 302', $location->refresh()->room_name);

        $toggleOffResponse = $this->actingAs($admin)->patch(route('admin.locations.toggle', $location));
        $toggleOffResponse->assertRedirect(route('admin.locations.index'));
        $this->assertFalse($location->refresh()->is_active);

        $toggleOnResponse = $this->actingAs($admin)->patch(route('admin.locations.toggle', $location));
        $toggleOnResponse->assertRedirect(route('admin.locations.index'));
        $this->assertTrue($location->refresh()->is_active);

        // Zero-DELETE: DELETE HTTP method must not exist
        $deleteResponse = $this->actingAs($admin)->delete('/admin/locations/'.$location->id);
        $deleteResponse->assertStatus(405);
        $this->assertDatabaseHas('locations', ['id' => $location->id]);
    }

    public function test_admin_can_crud_categories_with_soft_deactivation_and_zero_delete(): void
    {
        $admin = User::factory()->admin()->create();

        $createResponse = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Tata Udara & HVAC',
            'type' => Category::TYPE_FASILITAS,
            'description' => 'Pendingin ruangan dan sirkulasi udara.',
            'is_active' => '1',
        ]);

        $createResponse->assertRedirect(route('admin.categories.index'));
        $category = Category::query()->where('name', 'Tata Udara & HVAC')->firstOrFail();
        $this->assertTrue($category->is_active);

        $duplicateResponse = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Tata Udara & HVAC',
            'type' => Category::TYPE_FASILITAS,
        ]);
        $duplicateResponse->assertSessionHasErrors('name');

        $updateResponse = $this->actingAs($admin)->patch(route('admin.categories.update', $category), [
            'name' => 'Pendingin Ruangan (AC)',
            'type' => Category::TYPE_FASILITAS,
            'description' => 'Unit AC split dan sentral.',
            'is_active' => '1',
        ]);
        $updateResponse->assertRedirect(route('admin.categories.index'));
        $this->assertSame('Pendingin Ruangan (AC)', $category->refresh()->name);

        $toggleResponse = $this->actingAs($admin)->patch(route('admin.categories.toggle', $category));
        $toggleResponse->assertRedirect(route('admin.categories.index'));
        $this->assertFalse($category->refresh()->is_active);

        $deleteResponse = $this->actingAs($admin)->delete('/admin/categories/'.$category->id);
        $deleteResponse->assertStatus(405);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_admin_csv_recap_export_streams_and_neutralizes_csv_formula_injection(): void
    {
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->pelaporMahasiswa()->create([
            'phone_number' => '081234509876',
        ]);
        $location = Location::factory()->create([
            'building_name' => '+Gedung Bahaya',
            'floor' => 'Lantai 1',
            'room_name' => '@Ruang Uji',
        ]);
        $category = Category::factory()->fasilitas()->create([
            'name' => '-Kategori Formula',
        ]);

        FacilityReport::factory()
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'SIGAP-FAS-20261214-0199',
                'title' => '=CMD|\' /C calc\'!A0',
                'admin_note' => '  =HYPERLINK("http://evil.test","Klik")',
                'technician_note' => '+2+5',
                'rating' => 5,
                'rating_comment' => '@SUM(1+1)',
                'status' => FacilityReport::STATUS_SELESAI,
            ]);

        $response = $this->actingAs($admin)->get(route('admin.rekap.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csvContent = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvContent);
        $this->assertStringContainsString('SIGAP-FAS-20261214-0199', $csvContent);
        $this->assertStringContainsString("'=CMD|' /C calc'!A0", $csvContent);
        $this->assertStringContainsString("'+Gedung Bahaya", $csvContent);
        $this->assertStringContainsString("'@Ruang Uji", $csvContent);
        $this->assertStringContainsString("'-Kategori Formula", $csvContent);
        $this->assertStringContainsString("'  =HYPERLINK", $csvContent);
        $this->assertStringContainsString("'+2+5", $csvContent);
        $this->assertStringContainsString("'@SUM(1+1)", $csvContent);
        $this->assertStringNotContainsString('081234509876', $csvContent);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function nonAdminRolesProvider(): array
    {
        return [
            'superadmin blocked from admin facility list' => ['superadmin', 'admin.fasilitas.index'],
            'superadmin blocked from admin locations' => ['superadmin', 'admin.locations.index'],
            'superadmin blocked from admin categories' => ['superadmin', 'admin.categories.index'],
            'superadmin blocked from admin csv export' => ['superadmin', 'admin.rekap.export'],
            'petugas blocked from admin facility list' => ['petugas', 'admin.fasilitas.index'],
            'pelapor blocked from admin csv export' => ['pelapor', 'admin.rekap.export'],
        ];
    }

    #[DataProvider('nonAdminRolesProvider')]
    public function test_non_admin_roles_are_blocked_from_admin_routes_with_403_and_audit_log(string $role, string $routeName): void
    {
        $actor = match ($role) {
            'superadmin' => User::factory()->superadmin()->create(),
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
