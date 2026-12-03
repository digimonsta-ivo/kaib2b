<?php

declare(strict_types=1);

/**
 * Seeder program & pesanan contoh dengan berbagai status (terbit, menunggu persetujuan,
 * menunggu pembayaran, verifikasi transfer, kredit jatuh tempo, perjalanan yang sudah lewat).
 * Pesanan mendatang dibuat lewat BookingService/InvoiceService asli agar datanya konsisten.
 */

use App\Core\Database;
use App\Modules\Bookings\BookingService;
use App\Modules\Bookings\CancellationService;
use App\Modules\Bookings\SeatMap;
use App\Modules\Invoices\InvoiceService;

return static function (array $map): void {
    $bookingService = new BookingService();
    $invoiceService = new InvoiceService();
    $today = new DateTimeImmutable('today');
    $day = static fn (int $offset): string => $today->modify("{$offset} days")->format('Y-m-d');
    $lebaranGo = '2027-03-06';

    $nds = $map['nds'];
    $sam = $map['sam'];
    $bha = $map['bha'];

    // ---------- PT Nusantara Digital Solusi (skema kredit) ----------
    $outing = program($nds, 'Outing Akhir Tahun Bandung 2026', 'outing', $day(9), $day(10), 40000000,
        'Gathering seluruh karyawan di Lembang. Berangkat pagi dari Gambir, pulang sore hari berikutnya.');
    $outingPax = array_slice($nds['employees'], 0, 48);

    $b1 = $bookingService->create($nds['id'], $nds['users']['company_admin'], 'company_admin',
        scheduleId('GMR', 'BD', $day(9), '06:30'), 'eksekutif', $outingPax, $outing, 'Rombongan wajib kumpul di Gambir pukul 05.45.');
    $invoiceService->issueWithCredit(invoiceOf($b1), $nds['id'], $nds['users']['company_admin']);

    $b2 = $bookingService->create($nds['id'], $nds['users']['booker'], 'booker',
        scheduleId('BD', 'GMR', $day(10), '17:40'), 'eksekutif', $outingPax, $outing, 'Perjalanan pulang outing.');
    extendHold($b2, 6);

    $raker = program($nds, 'Rapat Kerja Tahunan Yogyakarta 2027', 'dinas', $day(40), $day(42), 25000000,
        'Raker manajemen dan kepala divisi.');
    $b3 = $bookingService->create($nds['id'], $nds['users']['company_admin'], 'company_admin',
        scheduleId('GMR', 'YK', $day(40), '08:50'), 'eksekutif', array_slice($nds['employees'], 48, 15), $raker);
    extendHold($b3, 14);
    $invoiceService->generateVa(invoiceOf($b3), $nds['id'], $nds['users']['company_admin']);

    $klien = program($nds, 'Kunjungan Klien Semarang', 'dinas', $day(-12), $day(-11), 6000000, 'Presentasi proyek ke klien BUMD.');
    pastBooking($nds, $klien, scheduleId('GMR', 'SMT', $day(-12), '06:00'), 'eksekutif', array_slice($nds['employees'], 0, 8), 'va', true);

    // ---------- PT Sinar Abadi Manufaktur (skema deposit) ----------
    $mudik = program($sam, 'Mudik Bareng Lebaran 2027', 'mudik', '2027-03-05', '2027-03-15', 120000000,
        'Program mudik gratis untuk karyawan dan keluarga ke Jawa Tengah, DIY, dan Jawa Timur.');

    $b4 = $bookingService->create($sam['id'], $sam['users']['company_admin'], 'company_admin',
        scheduleId('PSE', 'SMT', $lebaranGo, '07:10'), 'ekonomi', array_slice($sam['employees'], 0, 60), $mudik, 'Tujuan Semarang, Kendal, Demak.');
    $invoiceService->payWithDeposit(invoiceOf($b4), $sam['id'], $sam['users']['company_admin']);
    // Dua karyawan batal ikut -> refund 75% masuk saldo deposit
    $cancellation = new CancellationService();
    foreach (array_slice(Database::select('SELECT id FROM tickets WHERE booking_id = ? ORDER BY id DESC LIMIT 2', [$b4]), 0, 2) as $ticket) {
        $cancellation->cancelTicket($b4, (int) $ticket['id'], $sam['id'], $sam['users']['company_admin']);
    }

    $b5 = $bookingService->create($sam['id'], $sam['users']['company_admin'], 'company_admin',
        scheduleId('PSE', 'SBI', $lebaranGo, '14:05'), 'ekonomi', array_slice($sam['employees'], 60, 45), $mudik, 'Tujuan Surabaya, Lamongan, Gresik.');
    extendHold($b5, 14);
    $proof = 'proofs/demo-transfer-' . $b5 . '.pdf';
    writeDemoProof($proof);
    $invoiceService->submitTransferProof(invoiceOf($b5), $sam['id'], $sam['users']['company_admin'], $proof);

    $b6 = $bookingService->create($sam['id'], $sam['users']['booker'], 'booker',
        scheduleId('PSE', 'LPN', $lebaranGo, '22:15'), 'ekonomi', array_slice($sam['employees'], 105, 40), $mudik, 'Tujuan Yogyakarta, Klaten, Magelang.');
    extendHold($b6, 14);

    $gathering = program($sam, 'Family Gathering Bandung', 'outing', $day(-20), $day(-19), 15000000, null);
    pastBooking($sam, $gathering, scheduleId('GMR', 'BD', $day(-20), '06:30'), 'ekonomi', array_slice($sam['employees'], 0, 30), 'deposit', true);

    // ---------- PT Bumi Hijau Agro (skema kredit, tempo 14 hari) ----------
    $pelatihan = program($bha, 'Pelatihan Tim Penjualan Surabaya', 'dinas', $day(20), $day(23), 20000000, 'Pelatihan distributor wilayah Jawa Timur.');
    $b7 = $bookingService->create($bha['id'], $bha['users']['company_admin'], 'company_admin',
        scheduleId('GMR', 'SBI', $day(20), '08:20'), 'eksekutif', array_slice($bha['employees'], 0, 12), $pelatihan);
    $invoiceService->issueWithCredit(invoiceOf($b7), $bha['id'], $bha['users']['company_admin']);

    $kunjungan = program($bha, 'Kunjungan Kebun Mitra Jawa Tengah', 'dinas', $day(-25), $day(-23), 8000000, null);
    pastBooking($bha, $kunjungan, scheduleId('GMR', 'SMT', $day(-25), '16:10'), 'eksekutif', array_slice($bha['employees'], 12, 10), 'credit', false);
};

/* ---------- Fungsi bantu khusus seeder ---------- */

function program(array $company, string $name, string $type, string $start, string $end, int $budget, ?string $description): int
{
    return Database::insert('programs', [
        'company_id' => $company['id'], 'name' => $name, 'type' => $type, 'start_date' => $start, 'end_date' => $end,
        'budget' => $budget, 'description' => $description, 'created_by' => $company['users']['company_admin'],
        'created_at' => date('Y-m-d H:i:s', strtotime('-14 days')),
    ]);
}

function scheduleId(string $from, string $to, string $date, string $time): int
{
    $id = Database::value(
        'SELECT s.id FROM schedules s JOIN stations o ON o.id = s.origin_id JOIN stations d ON d.id = s.destination_id
         WHERE o.code = ? AND d.code = ? AND s.depart_at = ?',
        [$from, $to, "{$date} {$time}:00"]
    );
    if ($id === null) {
        throw new RuntimeException("Jadwal {$from}-{$to} {$date} {$time} tidak ditemukan.");
    }
    return (int) $id;
}

function invoiceOf(int $bookingId): int
{
    return (int) Database::value('SELECT id FROM invoices WHERE booking_id = ?', [$bookingId]);
}

/** Data demo: perpanjang batas tahan kursi agar pesanan tidak langsung kedaluwarsa. */
function extendHold(int $bookingId, int $days): void
{
    $departAt = (string) Database::value('SELECT s.depart_at FROM bookings b JOIN schedules s ON s.id = b.schedule_id WHERE b.id = ?', [$bookingId]);
    $hold = min(strtotime("+{$days} days"), strtotime($departAt) - 3 * 3600);
    Database::update('bookings', ['hold_until' => date('Y-m-d H:i:s', $hold)], 'id = ?', [$bookingId]);
    Database::update('invoices', ['due_date' => date('Y-m-d', $hold)], 'booking_id = ? AND method IS NULL', [$bookingId]);
}

/**
 * Perjalanan yang sudah lewat dibuat langsung (service menolak jadwal masa lalu).
 * @param list<int> $employeeIds
 */
function pastBooking(array $company, int $programId, int $scheduleId, string $class, array $employeeIds, string $method, bool $paid): void
{
    $schedule = Database::first('SELECT * FROM schedules WHERE id = ?', [$scheduleId]);
    $fare = Database::first('SELECT * FROM schedule_fares WHERE schedule_id = ? AND class = ?', [$scheduleId, $class]);
    $companyRow = Database::first('SELECT * FROM companies WHERE id = ?', [$company['id']]);
    $net = (int) $fare['price'] - (int) round((int) $fare['price'] * (float) $companyRow['discount_pct'] / 100);
    $pax = count($employeeIds);
    $createdAt = date('Y-m-d H:i:s', strtotime((string) $schedule['depart_at']) - 10 * 86400);

    $bookingId = Database::insert('bookings', [
        'code' => 'KB' . date('ymd', strtotime($createdAt)) . '-' . BookingService::generateCode(4),
        'company_id' => $company['id'], 'program_id' => $programId, 'schedule_id' => $scheduleId, 'class' => $class,
        'pax_count' => $pax, 'unit_price' => (int) $fare['price'], 'discount_pct' => (float) $companyRow['discount_pct'],
        'subtotal' => (int) $fare['price'] * $pax, 'total' => $net * $pax, 'discount_amount' => ((int) $fare['price'] - $net) * $pax,
        'status' => 'ticketed', 'created_by' => $company['users']['company_admin'], 'approved_by' => $company['users']['company_admin'],
        'approved_at' => $createdAt, 'ticketed_at' => $createdAt, 'created_at' => $createdAt,
    ]);

    $cars = Database::select('SELECT * FROM train_cars WHERE train_id = ? AND class = ? ORDER BY sort_order', [$schedule['train_id'], $class]);
    $seats = SeatMap::allocate($cars, [], $pax);
    foreach (Database::select('SELECT * FROM employees WHERE id IN (' . implode(',', array_map('intval', $employeeIds)) . ')') as $i => $employee) {
        Database::insert('tickets', [
            'booking_id' => $bookingId, 'schedule_id' => $scheduleId, 'employee_id' => $employee['id'],
            'passenger_name' => $employee['full_name'], 'id_number' => $employee['id_number'],
            'car_id' => $seats[$i]['car_id'], 'seat_no' => $seats[$i]['seat_no'],
            'ticket_code' => BookingService::generateCode(10), 'price' => $net, 'created_at' => $createdAt,
        ]);
    }

    $dueDate = date('Y-m-d', strtotime($createdAt) + (int) $companyRow['payment_term_days'] * 86400);
    $invoiceId = Database::insert('invoices', [
        'number' => 'TMP-' . $bookingId, 'company_id' => $company['id'], 'booking_id' => $bookingId,
        'amount' => $net * $pax, 'due_date' => $dueDate, 'method' => $method,
        'va_number' => $method === 'va' ? sprintf('8808%04d%08d', $company['id'], $bookingId) : null,
        'status' => $paid ? 'paid' : 'unpaid', 'paid_at' => $paid ? $createdAt : null, 'created_at' => $createdAt,
    ]);
    Database::update('invoices', ['number' => sprintf('INV/%s/%06d', date('ym', strtotime($createdAt)), $invoiceId)], 'id = ?', [$invoiceId]);

    if (!$paid && $method === 'credit') {
        Database::execute('UPDATE companies SET credit_used = credit_used + ? WHERE id = ?', [$net * $pax, $company['id']]);
    }
}

function writeDemoProof(string $relativePath): void
{
    $path = BASE_PATH . '/storage/uploads/' . $relativePath;
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    // PDF minimal satu halaman sebagai contoh bukti transfer
    $text = 'BUKTI TRANSFER (DEMO) - PT Sinar Abadi Manufaktur ke Rekening Penampungan KAI B2B';
    $stream = "BT /F1 12 Tf 40 760 Td ({$text}) Tj ET";
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n{$object}\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    file_put_contents($path, $pdf);
}
