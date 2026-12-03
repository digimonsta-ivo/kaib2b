<?php

declare(strict_types=1);

namespace App\Modules\Bookings;

/**
 * Logika kursi tanpa SQL: daftar nomor kursi per gerbong dan alokasi otomatis rombongan.
 * Dipakai BookingService (saat membuat pesanan) dan view peta kursi.
 */
final class SeatMap
{
    /** @return list<string> huruf kursi per baris, mis. ['A','B','C','D'] */
    public static function letters(string $layout): array
    {
        return $layout === '2-3' ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
    }

    /** Posisi lorong (setelah huruf ke-n) untuk tampilan peta kursi. */
    public static function aisleAfter(string $layout): int
    {
        return 2;
    }

    /** @return list<string> semua nomor kursi gerbong: 1A, 1B, ... 13D */
    public static function seatsOf(array $car): array
    {
        $seats = [];
        for ($row = 1; $row <= (int) $car['seat_rows']; $row++) {
            foreach (self::letters((string) $car['seat_layout']) as $letter) {
                $seats[] = $row . $letter;
            }
        }
        return $seats;
    }

    public static function capacityOf(array $car): int
    {
        return (int) $car['seat_rows'] * count(self::letters((string) $car['seat_layout']));
    }

    /**
     * Alokasikan $pax kursi supaya rombongan duduk berdekatan:
     *  1) cari satu gerbong yang masih cukup untuk semua penumpang;
     *  2) jika tidak ada, isi gerbong secara berurutan.
     *
     * @param list<array<string, mixed>>     $cars  gerbong kelas yang dipesan (urut)
     * @param array<int, array<string,bool>> $taken [car_id => [seat_no => true]]
     * @return list<array{car_id:int, seat_no:string}>|null null jika kursi tidak cukup
     */
    public static function allocate(array $cars, array $taken, int $pax): ?array
    {
        $freeByCar = [];
        foreach ($cars as $car) {
            $carId = (int) $car['id'];
            $freeByCar[$carId] = array_values(array_filter(
                self::seatsOf($car),
                static fn (string $seat): bool => !isset($taken[$carId][$seat])
            ));
        }

        // Langkah 1: satu gerbong cukup
        foreach ($freeByCar as $carId => $free) {
            if (count($free) >= $pax) {
                return self::pick($carId, array_slice($free, 0, $pax));
            }
        }

        // Langkah 2: isi berurutan lintas gerbong
        $result = [];
        foreach ($freeByCar as $carId => $free) {
            foreach ($free as $seat) {
                if (count($result) === $pax) {
                    break 2;
                }
                $result[] = ['car_id' => $carId, 'seat_no' => $seat];
            }
        }
        return count($result) === $pax ? $result : null;
    }

    /**
     * @param list<string> $seats
     * @return list<array{car_id:int, seat_no:string}>
     */
    private static function pick(int $carId, array $seats): array
    {
        return array_map(static fn (string $seat): array => ['car_id' => $carId, 'seat_no' => $seat], $seats);
    }
}
