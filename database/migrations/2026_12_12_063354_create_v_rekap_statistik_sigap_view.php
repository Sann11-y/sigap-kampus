<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $selectSql = <<<'SQL'
SELECT
    fr.total_laporan_fasilitas,
    fr.laporan_menunggu_verifikasi,
    fr.laporan_ditugaskan,
    fr.laporan_sedang_dikerjakan,
    fr.laporan_menunggu_konfirmasi_admin,
    fr.laporan_selesai,
    fr.laporan_ditolak,
    fr.laporan_darurat_aktif,
    fr.laporan_tinggi_aktif,
    fr.laporan_prioritas_kritis_aktif,
    fr.rata_rata_rating,
    fr.total_laporan_terrating,
    lf.total_barang_lost_found,
    lf.barang_dicari,
    lf.barang_diamankan,
    lf.barang_proses_klaim,
    lf.barang_sudah_dikembalikan,
    ic.klaim_menunggu_verifikasi,
    ic.klaim_disetujui,
    ic.klaim_ditolak
FROM (
    SELECT
        COUNT(*) AS total_laporan_fasilitas,
        COALESCE(SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS laporan_menunggu_verifikasi,
        COALESCE(SUM(CASE WHEN status = 'ditugaskan' THEN 1 ELSE 0 END), 0) AS laporan_ditugaskan,
        COALESCE(SUM(CASE WHEN status = 'sedang_dikerjakan' THEN 1 ELSE 0 END), 0) AS laporan_sedang_dikerjakan,
        COALESCE(SUM(CASE WHEN status = 'menunggu_konfirmasi_admin' THEN 1 ELSE 0 END), 0) AS laporan_menunggu_konfirmasi_admin,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS laporan_selesai,
        COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) AS laporan_ditolak,
        COALESCE(SUM(CASE WHEN priority = 'darurat' AND status NOT IN ('selesai', 'ditolak') THEN 1 ELSE 0 END), 0) AS laporan_darurat_aktif,
        COALESCE(SUM(CASE WHEN priority = 'tinggi' AND status NOT IN ('selesai', 'ditolak') THEN 1 ELSE 0 END), 0) AS laporan_tinggi_aktif,
        COALESCE(SUM(CASE WHEN priority IN ('darurat', 'tinggi') AND status NOT IN ('selesai', 'ditolak') THEN 1 ELSE 0 END), 0) AS laporan_prioritas_kritis_aktif,
        COALESCE(ROUND(AVG(rating), 2), 0.00) AS rata_rata_rating,
        COALESCE(SUM(CASE WHEN rating IS NOT NULL THEN 1 ELSE 0 END), 0) AS total_laporan_terrating
    FROM facility_reports
) AS fr
CROSS JOIN (
    SELECT
        COUNT(*) AS total_barang_lost_found,
        COALESCE(SUM(CASE WHEN status = 'dicari' THEN 1 ELSE 0 END), 0) AS barang_dicari,
        COALESCE(SUM(CASE WHEN status = 'diamankan_di_sarpras' THEN 1 ELSE 0 END), 0) AS barang_diamankan,
        COALESCE(SUM(CASE WHEN status = 'proses_klaim' THEN 1 ELSE 0 END), 0) AS barang_proses_klaim,
        COALESCE(SUM(CASE WHEN status = 'sudah_dikembalikan' THEN 1 ELSE 0 END), 0) AS barang_sudah_dikembalikan
    FROM lost_found_items
) AS lf
CROSS JOIN (
    SELECT
        COALESCE(SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS klaim_menunggu_verifikasi,
        COALESCE(SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END), 0) AS klaim_disetujui,
        COALESCE(SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END), 0) AS klaim_ditolak
    FROM item_claims
) AS ic
SQL;

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::unprepared("CREATE OR REPLACE SQL SECURITY DEFINER VIEW v_rekap_statistik_sigap AS\n{$selectSql}");

            return;
        }

        DB::unprepared('DROP VIEW IF EXISTS v_rekap_statistik_sigap');
        DB::unprepared("CREATE VIEW v_rekap_statistik_sigap AS\n{$selectSql}");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_rekap_statistik_sigap');
    }
};
