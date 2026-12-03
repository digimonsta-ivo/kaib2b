<?php

declare(strict_types=1);

namespace App\Modules\Companies;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;

/**
 * Profil perusahaan untuk pengguna perusahaan: data penagihan (ubah oleh PIC),
 * ketentuan komersial dari KAI (hanya baca), dan ganti kata sandi akun sendiri.
 */
final class CompanyProfileController
{
    public function __construct(private readonly CompanyRepository $companies = new CompanyRepository())
    {
    }

    public function show(Request $request): string
    {
        $companyId = Auth::companyId();
        return View::render('Companies::profile', [
            'title'   => 'Profil perusahaan',
            'company' => $this->companies->find($companyId),
            'stats'   => $this->companies->stats($companyId),
        ]);
    }

    public function update(Request $request): void
    {
        $input = $request->only(['industry', 'npwp', 'address', 'city', 'email', 'phone']);
        $errors = Validator::make($input, [
            'industry' => 'required|max:80', 'npwp' => 'max:30', 'address' => 'required|max:255',
            'city' => 'required|max:80', 'email' => 'required|email|max:150', 'phone' => 'required|phone',
        ], ['industry' => 'Bidang usaha', 'npwp' => 'NPWP', 'address' => 'Alamat', 'city' => 'Kota',
            'email' => 'Email penagihan', 'phone' => 'Telepon']);
        if ($errors !== []) {
            back_with_errors($errors, $input, '/profil-perusahaan');
        }
        $this->companies->update(Auth::companyId(), [...$input, 'email' => mb_strtolower($input['email']), 'npwp' => $input['npwp'] ?: null]);
        ActivityLog::record('company.profile', 'Memperbarui profil & data penagihan', Auth::companyId(), 'company', Auth::companyId());
        flash('success', 'Profil perusahaan disimpan.');
        redirect('/profil-perusahaan');
    }

    public function changePassword(Request $request): void
    {
        $input = $request->only(['current_password', 'password', 'password_confirmation']);
        $errors = Validator::make($input, ['current_password' => 'required', 'password' => 'required|min:8|confirmed:password_confirmation'],
            ['current_password' => 'Kata sandi saat ini', 'password' => 'Kata sandi baru']);
        $hash = (string) Database::value('SELECT password_hash FROM users WHERE id = ?', [Auth::id()]);
        if (!isset($errors['current_password']) && !password_verify($input['current_password'], $hash)) {
            $errors['current_password'] = 'Kata sandi saat ini salah.';
        }
        if ($errors !== []) {
            back_with_errors($errors, [], '/profil-perusahaan#kata-sandi');
        }
        Database::update('users', ['password_hash' => password_hash($input['password'], PASSWORD_DEFAULT)], 'id = ?', [Auth::id()]);
        flash('success', 'Kata sandi berhasil diganti. Gunakan kata sandi baru saat login berikutnya.');
        redirect('/profil-perusahaan');
    }
}
