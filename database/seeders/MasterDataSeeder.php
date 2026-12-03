<?php

declare(strict_types=1);

/**
 * Seeder data master: stasiun, kereta + gerbong, dan jadwal (H-30 s.d. H+120 dari hari ini).
 * Dipanggil oleh bin/seed.php. Harga naik saat libur Nataru dan musim mudik Lebaran 2027.
 */

use App\Core\Database;

return static function (): void {
    $stations = [
        ['GMR', 'Gambir', 'Jakarta'],
        ['PSE', 'Pasar Senen', 'Jakarta'],
        ['BD', 'Bandung', 'Bandung'],
        ['SMT', 'Semarang Tawang', 'Semarang'],
        ['YK', 'Yogyakarta', 'Yogyakarta'],
        ['LPN', 'Lempuyangan', 'Yogyakarta'],
        ['SBI', 'Surabaya Pasarturi', 'Surabaya'],
    ];
    $stationIds = [];
    foreach ($stations as [$code, $name, $city]) {
        $stationIds[$code] = Database::insert('stations', ['code' => $code, 'name' => $name, 'city' => $city]);
    }

    // [nomor, nama, gerbong [kelas, jumlah, baris, layout], rute, jam berangkat pergi, jam berangkat pulang, menit, tarif, kuota]
    $trains = [
        ['7', 'Argo Parahyangan', [['eksekutif', 4, 13, '2-2'], ['ekonomi', 4, 18, '2-2']], ['GMR', 'BD'], ['06:30', '15:05'], ['05:00', '17:40'], 185,
            ['eksekutif' => 250000, 'ekonomi' => 150000], ['eksekutif' => 120, 'ekonomi' => 160]],
        ['42', 'Argo Sindoro', [['eksekutif', 6, 13, '2-2']], ['GMR', 'SMT'], ['06:00', '16:10'], ['05:45', '15:30'], 330,
            ['eksekutif' => 470000], ['eksekutif' => 150]],
        ['148', 'Menoreh', [['ekonomi', 8, 20, '2-3']], ['PSE', 'SMT'], ['07:10'], ['14:55'], 360,
            ['ekonomi' => 230000], ['ekonomi' => 240]],
        ['68', 'Taksaka', [['eksekutif', 7, 13, '2-2']], ['GMR', 'YK'], ['08:50', '20:45'], ['10:10', '21:00'], 410,
            ['eksekutif' => 520000], ['eksekutif' => 150]],
        ['172', 'Progo', [['ekonomi', 8, 20, '2-3']], ['PSE', 'LPN'], ['22:15'], ['14:10'], 460,
            ['ekonomi' => 260000], ['ekonomi' => 240]],
        ['2', 'Argo Bromo Anggrek', [['eksekutif', 8, 13, '2-2']], ['GMR', 'SBI'], ['08:20', '20:30'], ['08:00', '20:15'], 500,
            ['eksekutif' => 690000], ['eksekutif' => 160]],
        ['110', 'Kertajaya', [['ekonomi', 8, 18, '2-2']], ['PSE', 'SBI'], ['14:05'], ['17:55'], 610,
            ['ekonomi' => 350000], ['ekonomi' => 220]],
    ];

    $today = new DateTimeImmutable('today');
    $start = $today->modify('-30 days');
    $days = 151;

    Database::transaction(function () use ($trains, $stationIds, $start, $days): void {
        foreach ($trains as [$number, $name, $carGroups, $route, $departTimes, $returnTimes, $minutes, $prices, $quotas]) {
            $trainId = Database::insert('trains', ['number' => $number, 'name' => $name]);

            $order = 1;
            foreach ($carGroups as [$class, $count, $rows, $layout]) {
                $prefix = ['eksekutif' => 'EKS', 'bisnis' => 'BIS', 'ekonomi' => 'EKO'][$class];
                for ($i = 1; $i <= $count; $i++) {
                    Database::insert('train_cars', [
                        'train_id' => $trainId, 'car_code' => "{$prefix}-{$i}", 'class' => $class,
                        'seat_rows' => $rows, 'seat_layout' => $layout, 'sort_order' => $order++,
                    ]);
                }
            }

            $legs = [
                [$stationIds[$route[0]], $stationIds[$route[1]], $departTimes],
                [$stationIds[$route[1]], $stationIds[$route[0]], $returnTimes],
            ];
            for ($d = 0; $d < $days; $d++) {
                $date = $start->modify("+{$d} days");
                $multiplier = seasonMultiplier($date);
                foreach ($legs as [$from, $to, $times]) {
                    foreach ($times as $time) {
                        $depart = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $time);
                        $scheduleId = Database::insert('schedules', [
                            'train_id' => $trainId, 'origin_id' => $from, 'destination_id' => $to,
                            'depart_at' => $depart->format('Y-m-d H:i:s'),
                            'arrive_at' => $depart->modify("+{$minutes} minutes")->format('Y-m-d H:i:s'),
                            'status' => 'open',
                        ]);
                        foreach ($prices as $class => $price) {
                            Database::insert('schedule_fares', [
                                'schedule_id' => $scheduleId, 'class' => $class,
                                'price' => (int) (round($price * $multiplier / 5000) * 5000),
                                'corporate_quota' => $quotas[$class],
                            ]);
                        }
                    }
                }
            }
        }
    });
};

/** Musim ramai: Lebaran 2027 (+30%), Natal & Tahun Baru (+15%). */
function seasonMultiplier(DateTimeImmutable $date): float
{
    $ymd = $date->format('Y-m-d');
    return match (true) {
        $ymd >= '2027-03-01' && $ymd <= '2027-03-20' => 1.30,
        $ymd >= '2026-12-20' && $ymd <= '2027-01-04' => 1.15,
        default => 1.0,
    };
}
