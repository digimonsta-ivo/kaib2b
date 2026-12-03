<?php

declare(strict_types=1);

namespace App\Modules\Schedules;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Modules\Bookings\BookingRepository;
use App\Modules\Companies\CompanyRepository;
use App\Modules\Programs\ProgramRepository;

/**
 * Pencarian jadwal untuk perusahaan: pilih rute + tanggal, lihat tarif korporat dan sisa kuota per kelas.
 * Parameter opsional ?program= dan ?dari= (pesanan asal, untuk perjalanan pulang) diteruskan ke form pesanan.
 */
final class ScheduleController
{
    public function search(Request $request): string
    {
        $schedules = new ScheduleRepository();
        $originCode = strtoupper($request->query('asal', 'GMR'));
        $destCode = strtoupper($request->query('tujuan', 'BD'));
        $date = $this->validDate($request->query('tanggal'));

        $originId = $schedules->stationIdByCode($originCode);
        $destId = $schedules->stationIdByCode($destCode);
        $results = [];
        $error = null;

        if ($originId === null || $destId === null) {
            $error = 'Stasiun tidak dikenal. Pilih dari daftar.';
        } elseif ($originId === $destId) {
            $error = 'Stasiun asal dan tujuan tidak boleh sama.';
        } else {
            $bookings = new BookingRepository();
            foreach ($schedules->search($originId, $destId, $date) as $schedule) {
                $schedule['fares'] = $bookings->faresWithAvailability((int) $schedule['id']);
                $results[] = $schedule;
            }
        }

        $stripStart = max(date('Y-m-d'), date('Y-m-d', strtotime($date . ' -3 days')));
        $stripEnd = date('Y-m-d', strtotime($stripStart . ' +10 days'));
        $company = (new CompanyRepository())->find(Auth::companyId());

        return View::render('Schedules::search', [
            'title'      => 'Cari jadwal',
            'pageCss'    => 'booking',
            'stations'   => $schedules->stations(),
            'originCode' => $originCode,
            'destCode'   => $destCode,
            'date'       => $date,
            'results'    => $results,
            'error'      => $error,
            'dayCounts'  => $originId && $destId ? $schedules->countPerDay($originId, $destId, $stripStart, $stripEnd) : [],
            'stripStart' => $stripStart,
            'discount'   => (float) ($company['discount_pct'] ?? 0),
            'canBook'    => ($company['status'] ?? '') === 'active',
            'programId'  => $request->int('program'),
            'fromBooking' => $request->int('dari'),
            'programs'   => (new ProgramRepository())->options(Auth::companyId()),
        ]);
    }

    private function validDate(string $value): string
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value || $value < date('Y-m-d')) {
            return date('Y-m-d', strtotime('+1 day'));
        }
        return $value;
    }
}
