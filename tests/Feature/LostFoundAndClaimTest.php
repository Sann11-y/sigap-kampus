<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ItemClaim;
use App\Models\Location;
use App\Models\LostFoundItem;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LostFoundAndClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_and_detail_never_expose_reporter_identity_email_or_phone(): void
    {
        $reporter = User::factory()->pelaporMahasiswa()->create([
            'name' => 'Identitas Rahasia Pelapor',
            'identity_number' => '220199999',
            'email' => 'privasi.pelapor@sigap.kampus.ac.id',
            'phone_number' => '081987654321',
        ]);
        $location = Location::factory()->create(['building_name' => 'Perpustakaan Pusat', 'room_name' => 'Area Baca']);
        $category = Category::factory()->barang()->create(['name' => 'Elektronik & Gadget']);

        $item = LostFoundItem::factory()
            ->found('Pos Sarpras Gedung A Lantai 1')
            ->for($reporter, 'reporter')
            ->for($location)
            ->for($category)
            ->create([
                'item_code' => 'LNF-202612-101',
                'item_name' => 'Earphone Wireless Putih',
                'public_description' => 'Ditemukan di meja baca lantai satu dekat jendela.',
            ]);

        $catalogResponse = $this->get(route('lost-found.index', ['type' => 'found', 'q' => 'Earphone']));

        $catalogResponse->assertOk();
        $catalogResponse->assertSee('LNF-202612-101');
        $catalogResponse->assertSee('Earphone Wireless Putih');
        $catalogResponse->assertSee('Pos Sarpras Gedung A Lantai 1');
        $catalogResponse->assertDontSee('Identitas Rahasia Pelapor');
        $catalogResponse->assertDontSee('220199999');
        $catalogResponse->assertDontSee('privasi.pelapor@sigap.kampus.ac.id');
        $catalogResponse->assertDontSee('081987654321');

        $detailResponse = $this->get(route('lost-found.show', $item));

        $detailResponse->assertOk();
        $detailResponse->assertSee('LNF-202612-101');
        $detailResponse->assertSee('Earphone Wireless Putih');
        $detailResponse->assertDontSee('Identitas Rahasia Pelapor');
        $detailResponse->assertDontSee('220199999');
        $detailResponse->assertDontSee('privasi.pelapor@sigap.kampus.ac.id');
        $detailResponse->assertDontSee('081987654321');
    }

    public function test_conditional_storage_location_is_required_only_for_found_and_cleared_for_lost(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->barang()->create();

        // Missing storage_location on found item -> rejected
        $this->actingAs($pelapor)
            ->post(route('pelapor.lost-found.store'), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Dompet Hitam',
                'public_description' => 'Ditemukan di ruang kuliah lantai dua.',
                'incident_date' => now()->toDateString(),
                'storage_location' => '',
            ])
            ->assertSessionHasErrors('storage_location');

        // Future incident_date -> rejected
        $this->actingAs($pelapor)
            ->post(route('pelapor.lost-found.store'), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Dompet Hitam',
                'public_description' => 'Ditemukan di ruang kuliah lantai dua.',
                'incident_date' => now()->addDay()->toDateString(),
                'storage_location' => 'Pos Sarpras',
            ])
            ->assertSessionHasErrors('incident_date');

        // Valid found item with randomized photo
        $this->actingAs($pelapor)
            ->post(route('pelapor.lost-found.store'), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Dompet Hitam Kulit',
                'public_description' => 'Ditemukan di meja depan ruang kuliah B101.',
                'incident_date' => now()->toDateString(),
                'storage_location' => 'Pos Sarpras Gedung A',
                'item_photo' => UploadedFile::fake()->image('nama-asli-barang.png', 640, 480),
            ])
            ->assertRedirect();

        $foundItem = LostFoundItem::query()->firstOrFail();
        $this->assertSame('LNF-'.now()->format('Ym').'-001', $foundItem->item_code);
        $this->assertSame(LostFoundItem::TYPE_FOUND, $foundItem->type);
        $this->assertSame(LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS, $foundItem->status);
        $this->assertSame('Pos Sarpras Gedung A', $foundItem->storage_location);
        $this->assertNotNull($foundItem->item_photo_path);
        $this->assertStringNotContainsString('nama-asli-barang', $foundItem->item_photo_path);
        $disk->assertExists($foundItem->item_photo_path);

        // Lost item -> storage_location optional and always normalized to null
        $this->actingAs($pelapor)
            ->post(route('pelapor.lost-found.store'), [
                'type' => LostFoundItem::TYPE_LOST,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Kunci Motor Honda',
                'public_description' => 'Hilang di sekitar area parkiran kantin pusat.',
                'incident_date' => now()->toDateString(),
                'storage_location' => 'Seharusnya Diabaikan',
            ])
            ->assertRedirect();

        $lostItem = LostFoundItem::query()->latest('id')->firstOrFail();
        $this->assertSame('LNF-'.now()->format('Ym').'-002', $lostItem->item_code);
        $this->assertSame(LostFoundItem::TYPE_LOST, $lostItem->type);
        $this->assertSame(LostFoundItem::STATUS_DICARI, $lostItem->status);
        $this->assertNull($lostItem->storage_location);
    }

    public function test_pelapor_edit_enforces_anti_idor_and_blocks_returned_items_with_audit_logs(): void
    {
        $owner = User::factory()->pelaporMahasiswa()->create();
        $attacker = User::factory()->pelaporDosen()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->barang()->create();

        $editableItem = LostFoundItem::factory()
            ->found('Pos Sarpras Awal')
            ->for($owner, 'reporter')
            ->for($location)
            ->for($category)
            ->create(['item_name' => 'Tas Ransel Biru']);

        $returnedItem = LostFoundItem::factory()
            ->found('Pos Sarpras')
            ->returned()
            ->for($owner, 'reporter')
            ->for($location)
            ->for($category)
            ->create();

        // Owner can edit unreturned item, status injection ignored
        $this->actingAs($owner)
            ->patch(route('pelapor.lost-found.update', $editableItem), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Tas Ransel Biru Tua',
                'public_description' => 'Deskripsi diperbarui oleh pemilik postingan.',
                'incident_date' => now()->toDateString(),
                'storage_location' => 'Pos Sarpras Gedung B',
                'status' => LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN,
            ])
            ->assertRedirect(route('lost-found.show', $editableItem));

        $this->assertSame('Tas Ransel Biru Tua', $editableItem->fresh()->item_name);
        $this->assertSame(LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS, $editableItem->fresh()->status);

        // Attacker blocked on edit & update (IDOR)
        $this->actingAs($attacker)
            ->get(route('pelapor.lost-found.edit', $editableItem))
            ->assertForbidden();

        $this->actingAs($attacker)
            ->patch(route('pelapor.lost-found.update', $editableItem), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Dibajak',
                'public_description' => 'Percobaan IDOR mengubah data orang lain.',
                'incident_date' => now()->toDateString(),
                'storage_location' => 'Pos Palsu',
            ])
            ->assertForbidden();

        // Owner blocked on already returned item
        $this->actingAs($owner)
            ->get(route('pelapor.lost-found.edit', $returnedItem))
            ->assertForbidden();

        $this->assertSame(
            3,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('table_name', 'lost_found_items')
                ->count()
        );
    }

    public function test_pelapor_claim_encrypts_secret_proof_prevents_flash_leak_and_blocks_duplicate_or_unclaimable(): void
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::fake('public');

        $admin = User::factory()->admin()->create(['is_active' => true]);
        $claimant = User::factory()->pelaporMahasiswa()->create();

        $foundItem = LostFoundItem::factory()->found()->create([
            'item_code' => 'LNF-202612-301',
        ]);
        $lostItem = LostFoundItem::factory()->create([
            'type' => LostFoundItem::TYPE_LOST,
            'status' => LostFoundItem::STATUS_DICARI,
        ]);

        $secretText = 'Stiker kucing biru di balik casing dan IMEI berakhiran 4481.';

        $response = $this->actingAs($claimant)->post(route('pelapor.claims.store', $foundItem), [
            'secret_proof_description' => $secretText,
            'ownership_proof_photo' => UploadedFile::fake()->image('nota-pembelian.jpg', 500, 400),
        ]);

        $response->assertRedirect(route('pelapor.claims.index'));

        $claim = ItemClaim::query()->firstOrFail();
        $rawSecret = DB::table('item_claims')->where('id', $claim->id)->value('secret_proof_description');

        $this->assertNotSame($secretText, $rawSecret);
        $this->assertSame($secretText, Crypt::decryptString($rawSecret));
        $this->assertSame($secretText, $claim->secret_proof_description);
        $this->assertArrayNotHasKey('secret_proof_description', $claim->toArray());
        $this->assertSame(LostFoundItem::STATUS_PROSES_KLAIM, $foundItem->fresh()->status);
        $this->assertNotNull($claim->ownership_proof_photo);
        $disk->assertExists($claim->ownership_proof_photo);

        // Admin notified without leaking secret proof
        $adminNotif = Notification::query()->where('user_id', $admin->id)->first();
        $this->assertNotNull($adminNotif);
        $this->assertStringNotContainsString($secretText, $adminNotif->message);

        // Pelapor's /pelapor/klaim-saya does not render plaintext secret proof in list
        $this->actingAs($claimant)
            ->get(route('pelapor.claims.index'))
            ->assertOk()
            ->assertSee('LNF-202612-301')
            ->assertDontSee($secretText);

        // Duplicate pending claim fails validation AND secret_proof_description is NOT flashed to session
        $dupResponse = $this->actingAs($claimant)->post(route('pelapor.claims.store', $foundItem), [
            'secret_proof_description' => 'RAHASIA-TIDAK-BOLEH-TERFLASH-9988',
        ]);
        $dupResponse->assertSessionHasErrors('secret_proof_description');
        $this->assertNull(session()->getOldInput('secret_proof_description'));

        // Claiming a lost item returns 403 + ACCESS_DENIED
        $this->actingAs($claimant)
            ->post(route('pelapor.claims.store', $lostItem), [
                'secret_proof_description' => 'Mencoba klaim barang bertipe hilang yang bukan temuan.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => $claimant->id,
            'table_name' => 'lost_found_items',
            'record_id' => $lostItem->id,
        ]);
    }

    public function test_pelapor_cannot_claim_own_reported_found_item_and_records_access_denied(): void
    {
        $finder = User::factory()->pelaporMahasiswa()->create();
        $foundItem = LostFoundItem::factory()
            ->found('Pos Sarpras Gedung A')
            ->for($finder, 'reporter')
            ->create();

        // Detail page hides claim form for the finder themselves
        $this->actingAs($finder)
            ->get(route('lost-found.show', $foundItem))
            ->assertOk()
            ->assertSee('Anda Pelapor Barang Temuan Ini')
            ->assertDontSee('Kirim Klaim Terenkripsi');

        // Direct POST claim submission is rejected with 403 and logged
        $this->actingAs($finder)
            ->post(route('pelapor.claims.store', $foundItem), [
                'secret_proof_description' => 'Mencoba mengklaim barang temuan yang saya laporkan sendiri.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('item_claims', 0);
        $this->assertDatabaseHas('audit_logs', [
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => $finder->id,
            'table_name' => 'lost_found_items',
            'record_id' => $foundItem->id,
        ]);
    }

    public function test_admin_can_decrypt_and_approve_claim_updating_item_to_sudah_dikembalikan_and_notifying_claimants(): void
    {
        $admin = User::factory()->admin()->create();
        $winner = User::factory()->pelaporMahasiswa()->create();
        $otherClaimant = User::factory()->pelaporDosen()->create();

        $item = LostFoundItem::factory()->found()->create([
            'item_code' => 'LNF-202612-401',
            'status' => LostFoundItem::STATUS_PROSES_KLAIM,
        ]);

        $secretProof = 'Ada ukiran nama AISYAH pada bagian dalam tutup termos.';

        $winnerClaim = ItemClaim::factory()
            ->for($item, 'item')
            ->for($winner, 'claimant')
            ->create([
                'secret_proof_description' => $secretProof,
                'status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        $otherClaim = ItemClaim::factory()
            ->for($item, 'item')
            ->for($otherClaimant, 'claimant')
            ->create([
                'secret_proof_description' => 'Ciri klaim pesaing lain yang kurang spesifik.',
                'status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI,
            ]);

        // Queue table does not expose decrypted secret proof
        $this->actingAs($admin)
            ->get(route('admin.claims.index'))
            ->assertOk()
            ->assertSee('LNF-202612-401')
            ->assertDontSee($secretProof);

        // Verification detail screen decrypts secret_proof_description for Admin Sarpras
        $this->actingAs($admin)
            ->get(route('admin.claims.show', $winnerClaim))
            ->assertOk()
            ->assertSee($secretProof);

        // Approve winner claim
        $this->actingAs($admin)
            ->patch(route('admin.claims.verify', $winnerClaim), [
                'decision' => ItemClaim::STATUS_DISETUJUI,
                'admin_verification_note' => 'Cocok dengan fisik barang, diserahkan di Pos Sarpras.',
            ])
            ->assertRedirect(route('admin.claims.show', $winnerClaim));

        $freshWinnerClaim = $winnerClaim->fresh();
        $this->assertSame(ItemClaim::STATUS_DISETUJUI, $freshWinnerClaim->status);
        $this->assertSame($admin->id, $freshWinnerClaim->verified_by);
        $this->assertNotNull($freshWinnerClaim->handed_over_at);

        $this->assertSame(LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN, $item->fresh()->status);
        $this->assertSame(ItemClaim::STATUS_DITOLAK, $otherClaim->fresh()->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $winner->id,
            'type' => Notification::TYPE_LOST_FOUND,
            'title' => 'Klaim Barang Disetujui',
            'reference_code' => 'LNF-202612-401',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $otherClaimant->id,
            'type' => Notification::TYPE_LOST_FOUND,
            'title' => 'Klaim Barang Ditolak',
            'reference_code' => 'LNF-202612-401',
        ]);
    }

    public function test_admin_rejecting_claim_requires_note_reverts_item_status_and_blocks_reverification(): void
    {
        $admin = User::factory()->admin()->create();
        $claimant = User::factory()->pelaporMahasiswa()->create();

        $item = LostFoundItem::factory()->found()->create([
            'item_code' => 'LNF-202612-402',
            'status' => LostFoundItem::STATUS_PROSES_KLAIM,
        ]);

        $claim = ItemClaim::factory()
            ->for($item, 'item')
            ->for($claimant, 'claimant')
            ->create(['status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI]);

        // Reject without note -> validation error
        $this->actingAs($admin)
            ->patch(route('admin.claims.verify', $claim), [
                'decision' => ItemClaim::STATUS_DITOLAK,
                'admin_verification_note' => '',
            ])
            ->assertSessionHasErrors('admin_verification_note');

        // Reject with reason
        $this->actingAs($admin)
            ->patch(route('admin.claims.verify', $claim), [
                'decision' => ItemClaim::STATUS_DITOLAK,
                'admin_verification_note' => 'Warna stiker dan nomor seri tidak sesuai dengan barang temuan.',
            ])
            ->assertRedirect(route('admin.claims.show', $claim));

        $this->assertSame(ItemClaim::STATUS_DITOLAK, $claim->fresh()->status);
        $this->assertNull($claim->fresh()->handed_over_at);
        $this->assertSame(LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS, $item->fresh()->status);

        $notification = Notification::query()
            ->where('user_id', $claimant->id)
            ->where('reference_code', 'LNF-202612-402')
            ->first();
        $this->assertNotNull($notification);
        $this->assertStringContainsString('Warna stiker dan nomor seri tidak sesuai', $notification->message);

        // Re-verifying already decided claim -> 403 + ACCESS_DENIED
        $this->actingAs($admin)
            ->patch(route('admin.claims.verify', $claim), [
                'decision' => ItemClaim::STATUS_DISETUJUI,
                'admin_verification_note' => 'Ubah keputusan.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('audit_logs', [
            'source' => AuditLog::SOURCE_LARAVEL_APP,
            'action' => AuditLog::ACTION_ACCESS_DENIED,
            'user_id' => $admin->id,
            'table_name' => 'item_claims',
            'record_id' => $claim->id,
        ]);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonAdminRolesProvider(): array
    {
        return [
            'superadmin' => [User::ROLE_SUPERADMIN],
            'petugas' => [User::ROLE_PETUGAS],
            'pelapor' => [User::ROLE_PELAPOR],
        ];
    }

    #[DataProvider('nonAdminRolesProvider')]
    public function test_separation_of_duties_forbids_non_admin_roles_from_decrypting_claims_or_accessing_admin_panel(
        string $role,
    ): void {
        $user = match ($role) {
            User::ROLE_SUPERADMIN => User::factory()->superadmin()->create(),
            User::ROLE_PETUGAS => User::factory()->petugas()->create(),
            default => User::factory()->pelaporMahasiswa()->create(),
        };

        $secretProof = 'RAHASIA-KHUSUS-ADMIN-ONLY-77123';
        $claim = ItemClaim::factory()->create([
            'secret_proof_description' => $secretProof,
            'status' => ItemClaim::STATUS_MENUNGGU_VERIFIKASI,
        ]);

        $this->actingAs($user)
            ->get(route('admin.claims.index'))
            ->assertForbidden();

        $showResponse = $this->actingAs($user)->get(route('admin.claims.show', $claim));
        $showResponse->assertForbidden();
        $showResponse->assertDontSee($secretProof);

        $this->actingAs($user)
            ->patch(route('admin.claims.verify', $claim), [
                'decision' => ItemClaim::STATUS_DISETUJUI,
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.lost-found.index'))
            ->assertForbidden();

        $this->assertSame(ItemClaim::STATUS_MENUNGGU_VERIFIKASI, $claim->fresh()->status);
        $this->assertSame(
            4,
            AuditLog::query()
                ->where('source', AuditLog::SOURCE_LARAVEL_APP)
                ->where('action', AuditLog::ACTION_ACCESS_DENIED)
                ->where('user_id', $user->id)
                ->count()
        );
    }

    public function test_admin_can_manage_catalog_and_zero_delete_is_enforced_across_all_routes(): void
    {
        $admin = User::factory()->admin()->create();
        $pelapor = User::factory()->pelaporMahasiswa()->create();
        $location = Location::factory()->create();
        $category = Category::factory()->barang()->create();

        $this->actingAs($admin)
            ->post(route('admin.lost-found.store'), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Kalkulator Ilmiah Casio',
                'public_description' => 'Ditemukan di ruang ujian C204.',
                'incident_date' => now()->toDateString(),
                'storage_location' => 'Lemari Pos Sarpras A1',
            ])
            ->assertRedirect(route('admin.lost-found.index'));

        $item = LostFoundItem::query()->firstOrFail();
        $claim = ItemClaim::factory()->for($item, 'item')->for($pelapor, 'claimant')->create();

        $this->actingAs($admin)
            ->patch(route('admin.lost-found.update', $item), [
                'type' => LostFoundItem::TYPE_FOUND,
                'location_id' => $location->id,
                'category_id' => $category->id,
                'item_name' => 'Kalkulator Ilmiah Casio fx-991',
                'public_description' => 'Ditemukan di ruang ujian C204 baris tengah.',
                'incident_date' => now()->toDateString(),
                'storage_location' => 'Lemari Pos Sarpras A2',
                'status' => LostFoundItem::STATUS_DIAMANKAN_DI_SARPRAS,
            ])
            ->assertRedirect(route('admin.lost-found.index'));

        $this->assertSame('Kalkulator Ilmiah Casio fx-991', $item->fresh()->item_name);

        // Zero-DELETE verification across Pelapor & Admin routes
        $this->actingAs($pelapor)->delete("/pelapor/lost-found/{$item->id}")->assertMethodNotAllowed();
        $this->actingAs($admin)->delete("/admin/lost-found/{$item->id}")->assertMethodNotAllowed();
        $this->actingAs($admin)->delete("/admin/claims/{$claim->id}")->assertMethodNotAllowed();

        $this->assertModelExists($item);
        $this->assertModelExists($claim);
    }
}
