<?php

namespace App\Http\Controllers;

use App\Models\LostFoundItem;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

/** Beranda publik: baca rekap dari view SQL & pratinjau barang tanpa identitas pelapor. */
class HomeController extends Controller
{
    public function index(): View
    {
        $stats = DB::table('v_rekap_statistik_sigap')->first();

        // Sengaja select kolom eksplisit tanpa reporter_id agar privasi penemu tidak pernah terkirim ke view.
        $previewItems = LostFoundItem::query()
            ->select([
                'id',
                'item_code',
                'location_id',
                'category_id',
                'type',
                'item_name',
                'public_description',
                'incident_date',
                'storage_location',
                'item_photo_path',
                'status',
                'created_at',
            ])
            ->with([
                'location:id,building_name,floor,room_name',
                'category:id,name',
            ])
            ->where('status', '!=', LostFoundItem::STATUS_SUDAH_DIKEMBALIKAN)
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('home', [
            'stats' => $stats,
            'previewItems' => $previewItems,
        ]);
    }
}
