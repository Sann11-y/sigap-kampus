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

class PelaporFacilityReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_pelapor_dashboard_displays_personal_statistics_and_only_own_recent_reports(): void
    {
        $pelaporA = User::factory()->pelaporMahasiswa()->create();
        $pelaporB = User::factory()->pelaporDosen()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->fasilitas()->create();

        FacilityReport::factory()
            ->for($pelaporA, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-101',
                'title' => 'Lampu Kelas B101 Padam',
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        FacilityReport::factory()
            ->completed(null)
            ->for($pelaporA, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-102',
                'title' => 'Proyektor Lab 1 Redup',
            ]);

        FacilityReport::factory()
            ->for($pelaporB, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-999',
                'title' => 'Laporan Rahasia Pelapor Lain',
            ]);

        $response = $this->actingAs($pelaporA)->get(route('pelapor.dashboard'));

        $response->assertOk();
        $response->assertSee('FAC-202612-101');
        $response->assertSee('Lampu Kelas B101 Padam');
        $response->assertSee('FAC-202612-102');
        $response->assertSee('Beri Rating Sekarang');
        $response->assertDontSee('FAC-202612-999');
        $response->assertDontSee('Laporan Rahasia Pelapor Lain');
    }

    public function test_pelapor_index_lists_only_own_reports_and_supports_status_and_search_filters(): void
    {
        $pelaporA = User::factory()->pelaporMahasiswa()->create();
        $pelaporB = User::factory()->pelaporMahasiswa()->create();
        $location = Location::factory()->create(['building_name' => 'Gedung B', 'room_name' => 'Lab Jaringan']);
        $category = Category::factory()->fasilitas()->create(['name' => 'Jaringan & Multimedia']);

        FacilityReport::factory()
            ->for($pelaporA, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-201',
                'title' => 'Router Wi-Fi Putus Terus',
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        FacilityReport::factory()
            ->completed(4)
            ->for($pelaporA, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-202',
                'title' => 'Kabel HDMI Rusak',
            ]);

        FacilityReport::factory()
            ->for($pelaporB, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'ticket_code' => 'FAC-202612-203',
                'title' => 'Router Pelapor Lain',
            ]);

        $filteredByStatus = $this->actingAs($pelaporA)
            ->get(route('pelapor.fasilitas.index', ['status' => FacilityReport::STATUS_SELESAI]));

        $filteredByStatus->assertOk();
        $filteredByStatus->assertSee('FAC-202612-202');
        $filteredByStatus->assertDontSee('FAC-202612-201');
        $filteredByStatus->assertDontSee('FAC-202612-203');

        $filteredBySearch = $this->actingAs($pelaporA)
            ->get(route('pelapor.fasilitas.index', ['q' => 'Router']));

        $filteredBySearch->assertOk();
        $filteredBySearch->assertSee('FAC-202612-201');
        $filteredBySearch->assertDontSee('FAC-202612-202');
        $filteredBySearch->assertDontSee('FAC-202612-203');

        $sqlInjectionProbe = $this->actingAs($pelaporA)
            ->get(route('pelapor.fasilitas.index', ['q' => "' OR '1'='1"]));

        $sqlInjectionProbe->assertOk();
        $sqlInjectionProbe->assertDontSee('FAC-202612-201');
        $sqlInjectionProbe->assertDontSee('FAC-202612-203');
    }

    public function test_pelapor_can_create_report_with_randomized_photo_unique_ticket_code_and_ignores_priority_injection(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $otherUser = User::factory()->pelaporDosen()->create();
        $technician = User::factory()->petugas()->create();
        $activeAdmin = User::factory()->admin()->create(['is_active' => true]);
        $inactiveAdmin = User::factory()->admin()->inactive()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->fasilitas()->create();

        $createPage = $this->actingAs($pelapor)->get(route('pelapor.fasilitas.create'));
        $createPage->assertOk();
        $createPage->assertDontSee('name="priority"', false);

        $response1 = $this->actingAs($pelapor)->post(route('pelapor.fasilitas.store'), [
            'location_id' => $location->id,
            'category_id' => $category->id,
            'title' => 'AC Ruang B101 Tidak Dingin',
            'description' => 'Unit AC menyala namun hanya mengeluarkan angin panas dan meneteskan air.',
            'damage_photo' => UploadedFile::fake()->image('original-malicious-name.png', 800, 500),
            'priority' => FacilityReport::PRIORITY_DARURAT,
            'status' => FacilityReport::STATUS_SELESAI,
            'assigned_to' => $technician->id,
            'reporter_id' => $otherUser->id,
            'ticket_code' => 'FAC-CUSTOM-999',
        ]);

        $firstReport = FacilityReport::query()->first();

        $this->assertNotNull($firstReport);
        $response1->assertRedirect(route('pelapor.fasilitas.show', $firstReport));
        $this->assertSame('FAC-'.now()->format('Ym').'-001', $firstReport->ticket_code);
        $this->assertSame($pelapor->id, $firstReport->reporter_id);
        $this->assertSame(FacilityReport::PRIORITY_SEDANG, $firstReport->priority);
        $this->assertSame(FacilityReport::STATUS_MENUNGGU_VERIFIKASI, $firstReport->status);
        $this->assertNull($firstReport->assigned_to);
        $this->assertNotNull($firstReport->damage_photo_path);
        $this->assertStringStartsWith('facility-reports/damage/', $firstReport->damage_photo_path);
        $this->assertStringNotContainsString('original-malicious-name', $firstReport->damage_photo_path);
        $disk->assertExists($firstReport->damage_photo_path);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $activeAdmin->id,
            'type' => Notification::TYPE_FASILITAS,
            'reference_code' => $firstReport->ticket_code,
            'target_url' => route('admin.fasilitas.show', $firstReport, false),
            'is_read' => false,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $inactiveAdmin->id,
            'reference_code' => $firstReport->ticket_code,
        ]);

        $this->actingAs($pelapor)->post(route('pelapor.fasilitas.store'), [
            'location_id' => $location->id,
            'category_id' => $category->id,
            'title' => 'Stop Kontak Meja Baris Belakang Lepas',
            'description' => 'Stop kontak dinding bagian belakang terlepas dan berpotensi membahayakan mahasiswa.',
            'damage_photo' => UploadedFile::fake()->image('stop-kontak.jpg', 640, 480),
        ])->assertRedirect();

        $secondReport = FacilityReport::query()->latest('id')->first();
        $this->assertSame('FAC-'.now()->format('Ym').'-002', $secondReport->ticket_code);
    }

    public function test_store_report_requires_initial_damage_photo(): void
    {
        Storage::fake('public');

        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->fasilitas()->create();

        $response = $this->actingAs($pelapor)->post(route('pelapor.fasilitas.store'), [
            'location_id' => $location->id,
            'category_id' => $category->id,
            'title' => 'Kipas Angin Ruang C201 Mati',
            'description' => 'Kipas angin dinding tidak berputar saat sakelar dinyalakan sejak pagi.',
        ]);

        $response->assertSessionHasErrors([
            'damage_photo' => 'Foto kerusakan awal (Before) wajib diunggah.',
        ]);
        $this->assertSame(0, FacilityReport::query()->count());
    }

    public function test_store_report_validates_photo_mime_size_active_location_and_facility_category(): void
    {
        Storage::fake('public');

        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $inactiveLocation = Location::factory()->inactive()->create();
        $itemCategory = Category::factory()->barang()->create();

        $response = $this->actingAs($pelapor)->post(route('pelapor.fasilitas.store'), [
            'location_id' => $inactiveLocation->id,
            'category_id' => $itemCategory->id,
            'title' => 'Pend',
            'description' => 'Terlalu pendek',
            'damage_photo' => UploadedFile::fake()->create('exploit.pdf', 100, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors([
            'location_id',
            'category_id',
            'title',
            'description',
            'damage_photo',
        ]);
        $this->assertSame(0, FacilityReport::query()->count());

        $activeLocation = Location::factory()->create();
        $facilityCategory = Category::factory()->fasilitas()->create();

        $oversizedResponse = $this->actingAs($pelapor)->post(route('pelapor.fasilitas.store'), [
            'location_id' => $activeLocation->id,
            'category_id' => $facilityCategory->id,
            'title' => 'Lampu Koridor Berkedip Keras',
            'description' => 'Lampu LED di koridor lantai dua berkedip terus-menerus sejak pagi hari.',
            'damage_photo' => UploadedFile::fake()->image('besar.jpg')->size(2500),
        ]);

        $oversizedResponse->assertSessionHasErrors('damage_photo');
        $this->assertSame(0, FacilityReport::query()->count());
    }

    public function test_pelapor_can_edit_own_report_when_status_is_menunggu_verifikasi(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $location1 = Location::factory()->create();
        $location2 = Location::factory()->create();
        $category = Category::factory()->fasilitas()->create();

        $oldPhoto = UploadedFile::fake()->image('lama.jpg')->store('facility-reports/damage', 'public');

        $report = FacilityReport::factory()
            ->for($pelapor, 'reporter')
            ->for($location1)
            ->for($category)
            ->create([
                'title' => 'Judul Awal Kerusakan',
                'description' => 'Deskripsi awal kerusakan fasilitas kampus yang cukup panjang.',
                'damage_photo_path' => $oldPhoto,
                'priority' => FacilityReport::PRIORITY_SEDANG,
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        $this->actingAs($pelapor)
            ->get(route('pelapor.fasilitas.edit', $report))
            ->assertOk()
            ->assertSee($report->ticket_code);

        $response = $this->actingAs($pelapor)->patch(route('pelapor.fasilitas.update', $report), [
            'location_id' => $location2->id,
            'category_id' => $category->id,
            'title' => 'Judul Diperbarui Lebih Jelas',
            'description' => 'Deskripsi kerusakan diperbarui dengan detail titik posisi yang lebih spesifik.',
            'damage_photo' => UploadedFile::fake()->image('baru.webp', 640, 400),
            'priority' => FacilityReport::PRIORITY_DARURAT,
            'status' => FacilityReport::STATUS_SELESAI,
        ]);

        $response->assertRedirect(route('pelapor.fasilitas.show', $report));

        $fresh = $report->fresh();
        $this->assertSame($location2->id, $fresh->location_id);
        $this->assertSame('Judul Diperbarui Lebih Jelas', $fresh->title);
        $this->assertSame(FacilityReport::PRIORITY_SEDANG, $fresh->priority);
        $this->assertSame(FacilityReport::STATUS_MENUNGGU_VERIFIKASI, $fresh->status);
        $this->assertNotSame($oldPhoto, $fresh->damage_photo_path);
        $disk->assertMissing($oldPhoto);
        $disk->assertExists($fresh->damage_photo_path);
    }

    public function test_pelapor_cannot_edit_own_report_after_verification_and_logs_access_denied(): void
    {
        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $report = FacilityReport::factory()
            ->assigned()
            ->for($pelapor, 'reporter')
            ->create([
                'title' => 'Judul Asli Sudah Ditugaskan',
            ]);

        $this->actingAs($pelapor)
            ->get(route('pelapor.fasilitas.edit', $report))
            ->assertForbidden();

        $this->actingAs($pelapor)
            ->patch(route('pelapor.fasilitas.update', $report), [
                'location_id' => $report->location_id,
                'category_id' => $report->category_id,
                'title' => 'Percobaan Ubah Setelah Ditugaskan',
                'description' => 'Mencoba memodifikasi tiket setelah ditugaskan ke teknisi.',
            ])
            ->assertForbidden();

        $this->assertSame('Judul Asli Sudah Ditugaskan', $report->fresh()->title);
        $this->assertSame(
            2,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $pelapor->id)
                ->where('table_name', 'facility_reports')
                ->where('record_id', $report->id)
                ->count()
        );
    }

    public function test_pelapor_can_rate_own_completed_report_once_and_cannot_rate_uncompleted_or_duplicate(): void
    {
        $pelapor = User::factory()->pelaporDosen()->create();

        $inProgressReport = FacilityReport::factory()
            ->for($pelapor, 'reporter')
            ->create(['status' => FacilityReport::STATUS_SEDANG_DIKERJAKAN]);

        $this->actingAs($pelapor)
            ->post(route('pelapor.fasilitas.rating.store', $inProgressReport), [
                'rating' => 5,
                'rating_comment' => 'Belum selesai.',
            ])
            ->assertForbidden();

        $this->assertNull($inProgressReport->fresh()->rating);

        $completedReport = FacilityReport::factory()
            ->completed(null)
            ->for($pelapor, 'reporter')
            ->create();

        $this->actingAs($pelapor)
            ->post(route('pelapor.fasilitas.rating.store', $completedReport), [
                'rating' => 5,
                'rating_comment' => 'Teknisi sangat responsif dan hasil perbaikan rapi.',
            ])
            ->assertRedirect(route('pelapor.fasilitas.show', $completedReport));

        $freshCompleted = $completedReport->fresh();
        $this->assertSame(5, $freshCompleted->rating);
        $this->assertSame('Teknisi sangat responsif dan hasil perbaikan rapi.', $freshCompleted->rating_comment);

        $this->actingAs($pelapor)
            ->post(route('pelapor.fasilitas.rating.store', $completedReport), [
                'rating' => 1,
                'rating_comment' => 'Mencoba ubah rating.',
            ])
            ->assertForbidden();

        $this->assertSame(5, $completedReport->fresh()->rating);
        $this->assertSame(
            2,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $pelapor->id)
                ->where('table_name', 'facility_reports')
                ->count()
        );
    }

    public function test_anti_idor_forbids_other_pelapor_from_viewing_editing_updating_or_rating_and_logs_access_denied(): void
    {
        $owner = User::factory()->pelaporMahasiswa()->create();
        $attacker = User::factory()->pelaporMahasiswa()->create();

        $editableReport = FacilityReport::factory()
            ->for($owner, 'reporter')
            ->create([
                'title' => 'Laporan Milik Owner',
                'status' => FacilityReport::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        $completedReport = FacilityReport::factory()
            ->completed(null)
            ->for($owner, 'reporter')
            ->create();

        $this->actingAs($attacker)
            ->get(route('pelapor.fasilitas.show', $editableReport))
            ->assertForbidden();

        $this->actingAs($attacker)
            ->get(route('pelapor.fasilitas.edit', $editableReport))
            ->assertForbidden();

        $this->actingAs($attacker)
            ->patch(route('pelapor.fasilitas.update', $editableReport), [
                'location_id' => $editableReport->location_id,
                'category_id' => $editableReport->category_id,
                'title' => 'Judul Dibajak IDOR',
                'description' => 'Deskripsi percobaan pembajakan IDOR oleh pelapor lain.',
            ])
            ->assertForbidden();

        $this->actingAs($attacker)
            ->post(route('pelapor.fasilitas.rating.store', $completedReport), [
                'rating' => 1,
                'rating_comment' => 'Rating palsu IDOR',
            ])
            ->assertForbidden();

        $this->assertSame('Laporan Milik Owner', $editableReport->fresh()->title);
        $this->assertNull($completedReport->fresh()->rating);

        $this->assertSame(
            4,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $attacker->id)
                ->where('table_name', 'facility_reports')
                ->count()
        );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonPelaporRoleProvider(): array
    {
        return [
            'petugas' => [User::ROLE_PETUGAS],
            'admin' => [User::ROLE_ADMIN],
            'superadmin' => [User::ROLE_SUPERADMIN],
        ];
    }

    #[DataProvider('nonPelaporRoleProvider')]
    public function test_non_pelapor_roles_are_forbidden_from_pelapor_facility_routes(string $role): void
    {
        $user = match ($role) {
            User::ROLE_PETUGAS => User::factory()->petugas()->create(),
            User::ROLE_ADMIN => User::factory()->admin()->create(),
            default => User::factory()->superadmin()->create(),
        };

        $this->actingAs($user)
            ->get(route('pelapor.fasilitas.index'))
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

    public function test_delete_endpoint_does_not_exist_and_detail_page_renders_stepper_before_after_and_escapes_xss(): void
    {
        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $technician = User::factory()->petugas()->create(['name' => 'Budi Santoso']);

        $report = FacilityReport::factory()
            ->completed(null)
            ->for($pelapor, 'reporter')
            ->for($technician, 'assignee')
            ->create([
                'title' => "Kursi Patah <script>alert('xss')</script>",
                'description' => "Deskripsi <b>berbahaya</b> <script>alert('desc')</script>",
                'damage_photo_path' => 'facility-reports/damage/before-sample.jpg',
                'repair_proof_path' => 'facility-reports/repair/after-sample.jpg',
                'technician_note' => 'Engsel kursi sudah diganti baru.',
            ]);

        $this->actingAs($pelapor)
            ->delete("/pelapor/fasilitas/{$report->id}")
            ->assertMethodNotAllowed();

        $this->assertModelExists($report);

        $response = $this->actingAs($pelapor)->get(route('pelapor.fasilitas.show', $report));

        $response->assertOk();
        $response->assertSee('Progres Penanganan');
        $response->assertSee('Dokumentasi Foto Before');
        $response->assertSee('before-sample.jpg');
        $response->assertSee('after-sample.jpg');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Engsel kursi sudah diganti baru.');
        $response->assertSee('Kirim Penilaian');
        $response->assertSee('&lt;script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
        $response->assertDontSee("<script>alert('desc')</script>", false);
    }
}
