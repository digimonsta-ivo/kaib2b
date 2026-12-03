<?php

declare(strict_types=1);

/**
 * Seeder perusahaan fiktif, akun pengguna, dan data karyawan.
 * Dipanggil oleh bin/seed.php. Semua akun demo memakai password: password123
 * Mengembalikan peta id agar BookingSeeder bisa memakainya.
 */

use App\Core\Database;

return static function (): array {
    $password = password_hash('password123', PASSWORD_DEFAULT);
    $now = date('Y-m-d H:i:s');

    $kaiAdminId = Database::insert('users', [
        'company_id' => null, 'name' => 'Ratna Kusumawati', 'email' => 'sales@kaib2b.test',
        'password_hash' => $password, 'role' => 'kai_admin', 'phone' => '0812-1100-2200', 'created_at' => $now,
    ]);

    $companies = [
        'nds' => [
            'company' => ['code' => 'CORP-0001', 'name' => 'PT Nusantara Digital Solusi', 'npwp' => '01.234.567.8-012.000',
                'industry' => 'Teknologi Informasi', 'address' => 'Jl. Jend. Sudirman Kav. 52-53, Senayan', 'city' => 'Jakarta Selatan',
                'email' => 'finance@nusantaradigital.test', 'phone' => '021-5790-1234', 'status' => 'active',
                'payment_scheme' => 'credit', 'credit_limit' => 250000000, 'payment_term_days' => 30, 'discount_pct' => 10,
                'deposit_balance' => 0],
            'users' => [['Rina Maharani', 'rina@nusantaradigital.test', 'company_admin'], ['Dimas Pratama', 'dimas@nusantaradigital.test', 'booker']],
            'prefix' => 'NDS', 'count' => 64, 'region' => '3174',
            'divisions' => ['Engineering', 'Product', 'Sales', 'Marketing', 'Finance', 'People & Culture'],
        ],
        'sam' => [
            'company' => ['code' => 'CORP-0002', 'name' => 'PT Sinar Abadi Manufaktur', 'npwp' => '02.345.678.9-431.000',
                'industry' => 'Manufaktur Otomotif', 'address' => 'Kawasan Industri MM2100 Blok C-7, Cikarang Barat', 'city' => 'Bekasi',
                'email' => 'hrga@sinarabadi.test', 'phone' => '021-8998-2345', 'status' => 'active',
                'payment_scheme' => 'deposit', 'deposit_balance' => 150000000, 'payment_term_days' => 14, 'discount_pct' => 12,
                'credit_limit' => 0],
            'users' => [['Hendra Wijaya', 'hendra@sinarabadi.test', 'company_admin'], ['Sari Lestari', 'sari@sinarabadi.test', 'booker']],
            'prefix' => 'SAM', 'count' => 170, 'region' => '3216',
            'divisions' => ['Produksi Line A', 'Produksi Line B', 'Quality Control', 'Gudang & Logistik', 'Maintenance', 'HRGA'],
        ],
        'bha' => [
            'company' => ['code' => 'CORP-0003', 'name' => 'PT Bumi Hijau Agro', 'npwp' => '03.456.789.0-421.000',
                'industry' => 'Agribisnis', 'address' => 'Jl. Soekarno-Hatta No. 590', 'city' => 'Bandung',
                'email' => 'admin@bumihijau.test', 'phone' => '022-7530-3456', 'status' => 'active',
                'payment_scheme' => 'credit', 'credit_limit' => 100000000, 'payment_term_days' => 14, 'discount_pct' => 8,
                'deposit_balance' => 5000000],
            'users' => [['Yoga Saputra', 'yoga@bumihijau.test', 'company_admin']],
            'prefix' => 'BHA', 'count' => 32, 'region' => '3273',
            'divisions' => ['Operasional Kebun', 'Riset & Pengembangan', 'Penjualan', 'Keuangan'],
        ],
        'cli' => [
            'company' => ['code' => 'CORP-0004', 'name' => 'PT Cahaya Logistik Indonesia', 'npwp' => '04.567.890.1-055.000',
                'industry' => 'Logistik', 'address' => 'Jl. Raya Cakung Cilincing No. 12', 'city' => 'Jakarta Utara',
                'email' => 'ops@cahayalogistik.test', 'phone' => '021-4400-4567', 'status' => 'pending',
                'payment_scheme' => 'deposit', 'deposit_balance' => 0, 'payment_term_days' => 14, 'discount_pct' => 0,
                'credit_limit' => 0],
            'users' => [['Fajar Nugroho', 'fajar@cahayalogistik.test', 'company_admin']],
            'prefix' => 'CLI', 'count' => 12, 'region' => '3172',
            'divisions' => ['Operasional', 'Armada', 'Customer Service'],
        ],
    ];

    $map = ['kai_admin' => $kaiAdminId];
    mt_srand(2027); // nama karyawan selalu sama setiap seed
    $nikSequence = 1;

    foreach ($companies as $key => $definition) {
        $company = $definition['company'];
        $company['verified_at'] = $company['status'] === 'active' ? date('Y-m-d H:i:s', strtotime('-90 days')) : null;
        $company['created_at'] = date('Y-m-d H:i:s', strtotime($company['status'] === 'active' ? '-120 days' : '-2 days'));
        $companyId = Database::insert('companies', $company);
        $map[$key] = ['id' => $companyId, 'users' => [], 'employees' => []];

        foreach ($definition['users'] as [$name, $email, $role]) {
            $map[$key]['users'][$role] = Database::insert('users', [
                'company_id' => $companyId, 'name' => $name, 'email' => $email, 'password_hash' => $password,
                'role' => $role, 'phone' => '0813-' . random_int(1000, 9999) . '-' . random_int(1000, 9999), 'created_at' => $now,
            ]);
        }

        for ($i = 1; $i <= $definition['count']; $i++) {
            $person = fakePerson();
            $map[$key]['employees'][] = Database::insert('employees', [
                'company_id'  => $companyId,
                'employee_no' => sprintf('%s-%04d', $definition['prefix'], $i),
                'full_name'   => $person['name'],
                'id_number'   => fakeNik($definition['region'], $person['birth'], $person['gender'], $nikSequence++),
                'gender'      => $person['gender'],
                'birth_date'  => $person['birth'],
                'phone'       => '08' . mt_rand(11, 59) . '-' . mt_rand(1000, 9999) . '-' . mt_rand(1000, 9999),
                'email'       => strtolower(str_replace(' ', '.', $person['name'])) . $i . '@' . explode('@', $company['email'])[1],
                'division'    => $definition['divisions'][($i - 1) % count($definition['divisions'])],
                'created_at'  => $now,
            ]);
        }
    }
    return $map;
};

/** @return array{name:string, gender:string, birth:string} */
function fakePerson(): array
{
    $male = ['Andi', 'Budi', 'Rizky', 'Agus', 'Fajar', 'Dedi', 'Eko', 'Hendra', 'Irfan', 'Joko', 'Kurniawan', 'Lukman', 'Muhammad', 'Nanda', 'Oki', 'Putra', 'Reza', 'Surya', 'Taufik', 'Wahyu', 'Yusuf', 'Bayu', 'Galih', 'Ilham', 'Arif', 'Dimas', 'Rendi', 'Teguh'];
    $female = ['Ayu', 'Bunga', 'Citra', 'Dewi', 'Eka', 'Fitri', 'Gita', 'Hani', 'Indah', 'Julia', 'Kartika', 'Lina', 'Maya', 'Nur', 'Putri', 'Rani', 'Sinta', 'Tari', 'Utami', 'Wulan', 'Yuni', 'Anisa', 'Dian', 'Ratna', 'Siti', 'Laras', 'Nadia', 'Vina'];
    $last = ['Saputra', 'Wijaya', 'Hidayat', 'Kusuma', 'Pratama', 'Santoso', 'Setiawan', 'Gunawan', 'Nugroho', 'Lestari', 'Wahyuni', 'Rahmawati', 'Siregar', 'Nasution', 'Simanjuntak', 'Harahap', 'Purnomo', 'Susanto', 'Firmansyah', 'Ramadhan', 'Permana', 'Hakim', 'Utomo', 'Suryani', 'Anggraini', 'Halim', 'Tanjung', 'Prasetyo'];

    $gender = mt_rand(0, 1) === 0 ? 'L' : 'P';
    $first = $gender === 'L' ? $male[mt_rand(0, count($male) - 1)] : $female[mt_rand(0, count($female) - 1)];
    $birth = sprintf('%04d-%02d-%02d', mt_rand(1972, 2001), mt_rand(1, 12), mt_rand(1, 28));
    return ['name' => $first . ' ' . $last[mt_rand(0, count($last) - 1)], 'gender' => $gender, 'birth' => $birth];
}

/** NIK fiktif 16 digit: kode wilayah (6) + tgl lahir DDMMYY (perempuan +40) + urut (4). */
function fakeNik(string $region, string $birth, string $gender, int $sequence): string
{
    [$year, $month, $day] = explode('-', $birth);
    $day = (int) $day + ($gender === 'P' ? 40 : 0);
    return $region . sprintf('%02d', mt_rand(1, 20)) . sprintf('%02d%s%s', $day, $month, substr($year, 2)) . sprintf('%04d', $sequence);
}
