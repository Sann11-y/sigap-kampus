<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\FacilityReport;
use App\Models\Location;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PetugasTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_petugas_index_lists_only_assigned_tasks_and_supports_tabs_priority_status_and_search(): void
    {
        $petugasA = User::factory()->petugas()->create();
        $petugasB = User::factory()->petugas()->create();
        $location = Location::factory()->create(['building_name' => 'Gedung B', 'room_name' => 'Ruang B101']);
        $category = Category::factory()->fasilitas()->create(['name' => 'Kelistrikan']);

        FacilityReport::factory()
            ->assigned($petugasA)
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-301',
                'title' => 'Panel Listrik Berasap',
                'priority' => FacilityReport::PRIORITY_DARURAT,
                'status' => FacilityReport::STATUS_DITUGASKAN,
            ]);

        FacilityReport::factory()
            ->assigned($petugasA)
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-302',
                'title' => 'Stop Kontak Longgar',
                'priority' => FacilityReport::PRIORITY_SEDANG,
                'status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN,
            ]);

        FacilityReport::factory()
            ->completed(5)
            ->for($petugasA, 'assignee')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-303',
                'title' => 'Lampu Koridor Sudah Diganti',
            ]);

        FacilityReport::factory()
            ->assigned($petugasB)
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-901',
                'title' => 'Tugas Milik Petugas Lain',
            ]);

        FacilityReport::factory()
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-902',
                'title' => 'Laporan Belum Ditugaskan',
                'assigned_to' => null,
            ]);

        $activeResponse = $this->actingAs($petugasA)->get(route('petugas.tasks.index'));

        $activeResponse->assertOk();
        $activeResponse->assertSee('id="sigap-sidebar"', false);
        $activeResponse->assertSee('Navigasi Bawah Petugas');
        $activeResponse->assertSee('pb-24');
        $activeResponse->assertSeeInOrder(['FAC-202612-301', 'FAC-202612-302']);
        $activeResponse->assertDontSee('FAC-202612-303');
        $activeResponse->assertDontSee('FAC-202612-901');
        $activeResponse->assertDontSee('FAC-202612-902');

        $completedResponse = $this->actingAs($petugasA)
            ->get(route('petugas.tasks.index', ['tab' => 'selesai']));

        $completedResponse->assertOk();
        $completedResponse->assertSee('FAC-202612-303');
        $completedResponse->assertDontSee('FAC-202612-301');
        $completedResponse->assertDontSee('FAC-202612-901');

        $priorityFiltered = $this->actingAs($petugasA)
            ->get(route('petugas.tasks.index', ['priority' => FacilityReport::PRIORITY_DARURAT]));

        $priorityFiltered->assertOk();
        $priorityFiltered->assertSee('FAC-202612-301');
        $priorityFiltered->assertDontSee('FAC-202612-302');

        $searchFiltered = $this->actingAs($petugasA)
            ->get(route('petugas.tasks.index', ['q' => 'Stop Kontak']));

        $searchFiltered->assertOk();
        $searchFiltered->assertSee('FAC-202612-302');
        $searchFiltered->assertDontSee('FAC-202612-301');
    }

    public function test_petugas_can_start_assigned_task_transitioning_to_sedang_dikerjakan_and_notifying_reporter(): void
    {
        $reporter = User::factory()->pelaporMahasiswa()->create();
        $petugas = User::factory()->petugas()->create(['name' => 'Budi Santoso']);

        $report = FacilityReport::factory()
            ->assigned($petugas)
            ->for($reporter, 'reporter')
            ->create([
                'ticket_code' => 'FAC-202612-401',
                'title' => 'AC Bocor di Ruang C204',
                'status' => FacilityReport::STATUS_DITUGASKAN,
            ]);

        $this->actingAs($petugas)
            ->get(route('petugas.tasks.show', $report))
            ->assertOk()
            ->assertSee('Mulai Kerjakan');

        $response = $this->actingAs($petugas)
            ->patch(route('petugas.tasks.start', $report));

        $response->assertRedirect(route('petugas.tasks.show', $report));
        $this->assertSame(FacilityReport::STATUS_SEDANG_DIKERJAKAN, $report->fresh()->status);

        $notification = Notification::query()
            ->where('user_id', $reporter->id)
            ->where('reference_code', 'FAC-202612-401')
            ->first();

        $this->assertNotNull($notification);
        $this->assertSame(Notification::TYPE_FASILITAS, $notification->type);
        $this->assertFalse($notification->is_read);
        $this->assertStringContainsString('Budi Santoso', $notification->message);
    }

    public function test_petugas_can_complete_in_progress_task_with_randomized_after_photo_and_notifies_reporter_and_active_admins(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $reporter = User::factory()->pelaporDosen()->create();
        $petugas = User::factory()->petugas()->create(['name' => 'Rizky Pratama']);
        $otherPetugas = User::factory()->petugas()->create();
        $activeAdmin = User::factory()->admin()->create(['is_active' => true]);
        $inactiveAdmin = User::factory()->admin()->inactive()->create();

        $report = FacilityReport::factory()
            ->assigned($petugas)
            ->for($reporter, 'reporter')
            ->create([
                'ticket_code' => 'FAC-202612-402',
                'title' => 'Proyektor Lab Tidak Menyala',
                'priority' => FacilityReport::PRIORITY_TINGGI,
                'status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN,
            ]);

        $response = $this->actingAs($petugas)->post(route('petugas.tasks.complete', $report), [
            'repair_proof' => UploadedFile::fake()->image('nama-asli-rahasia.webp', 800, 500),
            'technician_note' => 'Kabel power proyektor dan lampu telah diganti baru lalu diuji menyala normal.',
            'status' => FacilityReport::STATUS_SELESAI,
            'priority' => FacilityReport::PRIORITY_RENDAH,
            'assigned_to' => $otherPetugas->id,
            'completed_at' => now()->toDateTimeString(),
        ]);

        $response->assertRedirect(route('petugas.tasks.show', $report));

        $fresh = $report->fresh();
        $this->assertSame(FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN, $fresh->status);
        $this->assertSame(FacilityReport::PRIORITY_TINGGI, $fresh->priority);
        $this->assertSame($petugas->id, $fresh->assigned_to);
        $this->assertNull($fresh->completed_at);
        $this->assertSame('Kabel power proyektor dan lampu telah diganti baru lalu diuji menyala normal.', $fresh->technician_note);
        $this->assertNotNull($fresh->repair_proof_path);
        $this->assertStringStartsWith('facility-reports/repair/', $fresh->repair_proof_path);
        $this->assertStringNotContainsString('nama-asli-rahasia', $fresh->repair_proof_path);
        $disk->assertExists($fresh->repair_proof_path);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $reporter->id,
            'type' => Notification::TYPE_FASILITAS,
            'reference_code' => 'FAC-202612-402',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $activeAdmin->id,
            'type' => Notification::TYPE_FASILITAS,
            'reference_code' => 'FAC-202612-402',
            'target_url' => route('admin.fasilitas.show', $report, false),
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveAdmin->id,
            'reference_code' => 'FAC-202612-402',
        ]);
    }

    public function test_complete_task_validates_repair_proof_mimes_size_and_technician_note(): void
    {
        Storage::fake('public');

        $petugas = User::factory()->petugas()->create();
        $report = FacilityReport::factory()
            ->assigned($petugas)
            ->create(['status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN]);

        $this->actingAs($petugas)
            ->post(route('petugas.tasks.complete', $report), [
                'repair_proof' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                'technician_note' => 'Pendek',
            ])
            ->assertSessionHasErrors(['repair_proof', 'technician_note']);

        $this->actingAs($petugas)
            ->post(route('petugas.tasks.complete', $report), [
                'repair_proof' => UploadedFile::fake()->image('oversize.jpg')->size(2500),
                'technician_note' => 'Catatan perbaikan sudah cukup panjang untuk diuji.',
            ])
            ->assertSessionHasErrors('repair_proof');

        $this->assertSame(FacilityReport::STATUS_SEDANG_DIKERJAKAN, $report->fresh()->status);
        $this->assertNull($report->fresh()->repair_proof_path);
    }

    public function test_petugas_cannot_start_or_complete_task_in_invalid_status_and_logs_access_denied(): void
    {
        Storage::fake('public');

        $petugas = User::factory()->petugas()->create();

        $assignedReport = FacilityReport::factory()
            ->assigned($petugas)
            ->create(['status' => FacilityReport::STATUS_DITUGASKAN]);

        $inProgressReport = FacilityReport::factory()
            ->assigned($petugas)
            ->create(['status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN]);

        $waitingAdminReport = FacilityReport::factory()
            ->assigned($petugas)
            ->create(['status' => FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN]);

        $this->actingAs($petugas)
            ->post(route('petugas.tasks.complete', $assignedReport), [
                'repair_proof' => UploadedFile::fake()->image('bukti.jpg'),
                'technician_note' => 'Mencoba menyelesaikan sebelum klik mulai.',
            ])
            ->assertForbidden();

        $this->actingAs($petugas)
            ->patch(route('petugas.tasks.start', $inProgressReport))
            ->assertForbidden();

        $this->actingAs($petugas)
            ->post(route('petugas.tasks.complete', $waitingAdminReport), [
                'repair_proof' => UploadedFile::fake()->image('bukti2.jpg'),
                'technician_note' => 'Mencoba kirim ulang saat menunggu konfirmasi.',
            ])
            ->assertForbidden();

        $this->assertSame(
            3,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $petugas->id)
                ->where('table_name', 'facility_reports')
                ->count()
        );
    }

    public function test_anti_idor_forbids_petugas_from_accessing_or_mutating_other_or_unassigned_tasks_and_logs_access_denied(): void
    {
        Storage::fake('public');

        $ownerPetugas = User::factory()->petugas()->create();
        $attackerPetugas = User::factory()->petugas()->create();

        $othersAssigned = FacilityReport::factory()
            ->assigned($ownerPetugas)
            ->create(['status' => FacilityReport::STATUS_DITUGASKAN]);

        $othersInProgress = FacilityReport::factory()
            ->assigned($ownerPetugas)
            ->create(['status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN]);

        $unassigned = FacilityReport::factory()->create([
            'assigned_to' => null,
            'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $this->actingAs($attackerPetugas)
            ->get(route('petugas.tasks.show', $othersAssigned))
            ->assertForbidden();

        $this->actingAs($attackerPetugas)
            ->patch(route('petugas.tasks.start', $othersAssigned))
            ->assertForbidden();

        $this->actingAs($attackerPetugas)
            ->post(route('petugas.tasks.complete', $othersInProgress), [
                'repair_proof' => UploadedFile::fake()->image('idor.jpg'),
                'technician_note' => 'Percobaan IDOR menyelesaikan tiket petugas lain.',
            ])
            ->assertForbidden();

        $this->actingAs($attackerPetugas)
            ->get(route('petugas.tasks.show', $unassigned))
            ->assertForbidden();

        $this->assertSame(FacilityReport::STATUS_DITUGASKAN, $othersAssigned->fresh()->status);
        $this->assertSame(FacilityReport::STATUS_SEDANG_DIKERJAKAN, $othersInProgress->fresh()->status);
        $this->assertSame(
            4,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $attackerPetugas->id)
                ->where('table_name', 'facility_reports')
                ->count()
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonPetugasRoleProvider(): array
    {
        return [
            'pelapor' => [User::ROLE_PELAPOR],
            'admin' => [User::ROLE_ADMIN],
            'superadmin' => [User::ROLE_SUPERADMIN],
        ];
    }

    #[DataProvider('nonPetugasRoleProvider')]
    public function test_non_petugas_roles_are_forbidden_from_petugas_routes(string $role): void
    {
        $user = match ($role) {
            User::ROLE_ADMIN => User::factory()->admin()->create(),
            User::ROLE_SUPERADMIN => User::factory()->superadmin()->create(),
            default => User::factory()->pelaporMahasiswa()->create(),
        };

        $this->actingAs($user)
            ->get(route('petugas.tasks.index'))
            ->assertForbidden();

        $this->assertSame(
            1,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $user->id)
                ->count()
        );
    }

    public function test_delete_endpoint_does_not_exist_and_task_detail_escapes_xss(): void
    {
        $petugas = User::factory()->petugas()->create();

        $report = FacilityReport::factory()
            ->assigned($petugas)
            ->create([
                'status' => FacilityReport::STATUS_MENUNGGU_KONFIRMASI_ADMIN,
                'title' => "AC Rusak <script>alert('title')</script>",
                'description' => "Deskripsi <script>alert('desc')</script>",
                'admin_note' => "Catatan <script>alert('admin')</script>",
                'technician_note' => "Selesai <script>alert('tech')</script>",
            ]);

        $this->actingAs($petugas)
            ->delete("/petugas/tasks/{$report->id}")
            ->assertMethodNotAllowed();

        $this->assertModelExists($report);

        $response = $this->actingAs($petugas)->get(route('petugas.tasks.show', $report));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('title')</script>", false);
        $response->assertDontSee("<script>alert('desc')</script>", false);
        $response->assertDontSee("<script>alert('admin')</script>", false);
        $response->assertDontSee("<script>alert('tech')</script>", false);
    }
}
