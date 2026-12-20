<?php

namespace App\Services;

use App\Models\FacilityReport;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ekspor CSV rekap fasilitas via streaming dengan sanitasi formula injection. */
class CsvRecapExportService
{
    /**
     * Awalan formula spreadsheet yang wajib dinetralkan (mitigasi OWASP CSV Injection).
     *
     * @var array<int, string>
     */
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    /** Netralkan payload formula agar sel teks tidak dieksekusi saat dibuka di Excel. */
    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = str_replace(["\r\n", "\r", "\n"], ' ', (string) $value);

        if ($text === '') {
            return '';
        }

        $firstChar = $text[0];
        $trimmedLeft = ltrim($text, " \t\r\n");
        $firstNonSpace = $trimmedLeft !== '' ? $trimmedLeft[0] : '';

        if (
            in_array($firstChar, self::FORMULA_PREFIXES, true)
            || in_array($firstNonSpace, ['=', '+', '-', '@'], true)
        ) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * Stream CSV per 200 baris agar hemat memori; kolom PII/rahasia sengaja dikecualikan.
     *
     * @param  array{status?: string, priority?: string, date_from?: string, date_to?: string}  $filters
     */
    public function streamFacilityRecap(array $filters = []): StreamedResponse
    {
        $filename = 'rekap-fasilitas-sigap-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                return;
            }

            // BOM UTF-8 agar karakter non-ASCII terbaca rapi saat dibuka langsung di Excel.
            fwrite($output, "\xEF\xBB\xBF");

            fputcsv($output, [
                'Kode Tiket',
                'Judul Laporan',
                'Kategori',
                'Gedung',
                'Lantai',
                'Ruangan',
                'Prioritas',
                'Status',
                'Teknisi Ditugaskan',
                'Catatan Admin',
                'Catatan Teknisi',
                'Rating',
                'Komentar Rating',
                'Tanggal Lapor',
                'Tanggal Selesai',
            ]);

            $query = FacilityReport::query()
                ->with([
                    'category:id,name',
                    'location:id,building_name,floor,room_name',
                    'assignee:id,name,identity_number',
                ]);

            $status = (string) ($filters['status'] ?? '');
            if (in_array($status, AdminFacilityReportService::FILTERABLE_STATUSES, true)) {
                $query->withStatus($status);
            }

            $priority = (string) ($filters['priority'] ?? '');
            if (in_array($priority, AdminFacilityReportService::FILTERABLE_PRIORITIES, true)) {
                $query->where('priority', $priority);
            }

            $dateFrom = $this->parseDateFilter($filters['date_from'] ?? null);
            if ($dateFrom !== null) {
                $query->where('created_at', '>=', $dateFrom->copy()->startOfDay());
            }

            $dateTo = $this->parseDateFilter($filters['date_to'] ?? null);
            if ($dateTo !== null) {
                $query->where('created_at', '<=', $dateTo->copy()->endOfDay());
            }

            $query->chunkById(200, function ($reports) use ($output): void {
                foreach ($reports as $report) {
                    fputcsv($output, array_map(
                        fn (mixed $cell): string => $this->sanitizeCell($cell),
                        [
                            $report->ticket_code,
                            $report->title,
                            $report->category?->name ?? '',
                            $report->location?->building_name ?? '',
                            $report->location?->floor ?? '',
                            $report->location?->room_name ?? '',
                            $report->priorityLabel(),
                            $report->statusLabel(),
                            $report->assignee?->name ?? 'Belum ditugaskan',
                            $report->admin_note ?? '',
                            $report->technician_note ?? '',
                            $report->rating !== null ? (string) $report->rating : '',
                            $report->rating_comment ?? '',
                            $report->created_at?->format('Y-m-d H:i:s') ?? '',
                            $report->completed_at?->format('Y-m-d H:i:s') ?? '',
                        ],
                    ));
                }

                fflush($output);
            });

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function parseDateFilter(?string $date): ?Carbon
    {
        if ($date === null || trim($date) === '') {
            return null;
        }

        $parsed = Carbon::createFromFormat('Y-m-d', trim($date));

        if ($parsed === false || $parsed->format('Y-m-d') !== trim($date)) {
            return null;
        }

        return $parsed;
    }
}
