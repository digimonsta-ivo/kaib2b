<?php

declare(strict_types=1);

namespace App\Modules\Reports;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Modules\Companies\CompanyRepository;

/**
 * Laporan: biaya perjalanan perusahaan (per program, divisi, bulan, rute) dan
 * laporan admin KAI (pendapatan, okupansi kuota korporat, umur piutang, top perusahaan).
 */
final class ReportController
{
    public function __construct(private readonly ReportRepository $reports = new ReportRepository())
    {
    }

    public function company(Request $request): string
    {
        [$from, $to] = $this->period($request);
        $companyId = Auth::companyId();
        return View::render('Reports::company', [
            'title'     => 'Laporan biaya',
            'from'      => $from,
            'to'        => $to,
            'presets'   => self::presets(),
            'summary'   => $this->reports->summary($companyId, $from, $to),
            'months'    => $this->reports->byMonth($companyId, $from, $to),
            'programs'  => $this->reports->byProgram($companyId, $from, $to),
            'divisions' => $this->reports->byDivision($companyId, $from, $to),
            'routes'    => $this->reports->byRoute($companyId, $from, $to),
            'company'   => (new CompanyRepository())->find($companyId),
        ]);
    }

    public function companyCsv(Request $request): void
    {
        [$from, $to] = $this->period($request);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="laporan-perjalanan-' . $from . '-sd-' . $to . '.csv"');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        fputcsv($out, ['Kode pesanan', 'Program', 'Berangkat', 'Rute', 'Kereta', 'Kelas', 'Penumpang', 'Total', 'Refund', 'Biaya bersih', 'Status pesanan', 'No. invoice', 'Status invoice'], ',', '"', '\\');
        foreach ($this->reports->bookingRows(Auth::companyId(), $from, $to) as $row) {
            fputcsv($out, [
                $row['code'], $row['program_name'], $row['depart_at'], $row['origin_code'] . '-' . $row['dest_code'], $row['train_name'],
                class_label((string) $row['class']), $row['pax_count'], $row['total'], $row['refund_total'],
                (int) $row['total'] - (int) $row['refund_total'], status_meta((string) $row['status'])[0],
                $row['invoice_number'] ?? '', $row['invoice_status'] ? status_meta((string) $row['invoice_status'])[0] : '',
            ], ',', '"', '\\');
        }
        fclose($out);
        exit;
    }

    public function kai(Request $request): string
    {
        [$from, $to] = $this->period($request);
        return View::render('Reports::kai', [
            'title'     => 'Laporan B2B',
            'from'      => $from,
            'to'        => $to,
            'presets'   => self::presets(),
            'summary'   => $this->reports->summary(null, $from, $to),
            'months'    => $this->reports->byMonth(null, $from, $to),
            'routes'    => $this->reports->byRoute(null, $from, $to),
            'companies' => $this->reports->topCompanies($from, $to),
            'occupancy' => $this->reports->occupancyByTrain($from, $to),
            'aging'     => $this->reports->receivablesAging(),
        ]);
    }

    /**
     * Periode laporan dari query ?dari=&sampai= (default: 2 bulan lalu s.d. 4 bulan ke depan).
     * Tanggal tidak valid atau terbalik dikembalikan ke default; rentang maksimal 1 tahun.
     * @return array{0:string, 1:string}
     */
    private function period(Request $request): array
    {
        $default = [date('Y-m-01', strtotime('first day of -2 months')), date('Y-m-t', strtotime('first day of +4 months'))];
        $from = $request->query('dari');
        $to = $request->query('sampai');
        $valid = static fn (string $date): bool => ($parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date)) !== false && $parsed->format('Y-m-d') === $date;
        if (!$valid($from) || !$valid($to) || $to < $from) {
            return $default;
        }
        if ((strtotime($to) - strtotime($from)) > 366 * 86400) {
            $to = date('Y-m-d', strtotime($from . ' +1 year -1 day'));
        }
        return [$from, $to];
    }

    /** Pintasan periode yang sering dipakai. @return array<string, array{0:string,1:string}> */
    private static function presets(): array
    {
        return [
            'Bulan ini'        => [date('Y-m-01'), date('Y-m-t')],
            '3 bulan terakhir' => [date('Y-m-d', strtotime('-3 months')), date('Y-m-d')],
            'Tahun ini'        => [date('Y-01-01'), date('Y-12-31')],
            '3 bulan ke depan' => [date('Y-m-d'), date('Y-m-d', strtotime('+3 months'))],
        ];
    }
}
