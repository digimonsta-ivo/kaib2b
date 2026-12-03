<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;
use App\Modules\Companies\CompanyRepository;

/**
 * Controller masuk/keluar dan pendaftaran mandiri perusahaan.
 * Pendaftaran membuat perusahaan berstatus "pending" + akun PIC; pemesanan aktif setelah diverifikasi KAI.
 */
final class AuthController
{
    public function showLogin(Request $request): string
    {
        return View::render('Auth::login', ['title' => 'Masuk'], 'auth');
    }

    public function login(Request $request): void
    {
        $input = $request->only(['email', 'password']);
        $errors = Validator::make($input, ['email' => 'required|email', 'password' => 'required'], [
            'email' => 'Email', 'password' => 'Kata sandi',
        ]);
        if ($errors !== []) {
            back_with_errors($errors, $input, '/login');
        }

        // Batasi percobaan gagal per session untuk memperlambat tebak kata sandi
        $attempts = (int) Session::get('login_attempts', 0);
        if ($attempts >= 5 && time() - (int) Session::get('login_locked_at', 0) < 60) {
            back_with_errors(['email' => 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.'], $input, '/login');
        }

        if (!Auth::attempt($input['email'], $input['password'])) {
            Session::put('login_attempts', $attempts + 1);
            Session::put('login_locked_at', time());
            back_with_errors(['email' => 'Email atau kata sandi salah, atau akun dinonaktifkan.'], $input, '/login');
        }

        Session::forget('login_attempts');
        $user = Auth::user();
        ActivityLog::record('auth.login', 'Masuk ke aplikasi', $user['company_id'] !== null ? (int) $user['company_id'] : null, null, null, (int) $user['id']);
        flash('success', 'Selamat datang, ' . $user['name'] . '!');

        $intended = (string) Session::pull('intended', '');
        redirect(str_starts_with($intended, '/') && !str_starts_with($intended, '//') ? $intended : Auth::homeUrl());
    }

    public function logout(Request $request): void
    {
        Auth::logout();
        Session::start($request->isSecure());
        flash('success', 'Anda sudah keluar. Sampai jumpa!');
        redirect('/login');
    }

    public function showRegister(Request $request): string
    {
        return View::render('Auth::register', ['title' => 'Daftar perusahaan'], 'auth');
    }

    public function register(Request $request): void
    {
        $input = $request->only(['company_name', 'npwp', 'industry', 'city', 'address', 'pic_name', 'email', 'phone', 'password', 'password_confirmation']);
        $input['agree'] = $request->string('agree');

        $errors = Validator::make($input, [
            'company_name' => 'required|min:3|max:150',
            'npwp'         => 'max:30',
            'industry'     => 'required|max:80',
            'city'         => 'required|max:80',
            'address'      => 'max:255',
            'pic_name'     => 'required|min:3|max:120',
            'email'        => 'required|email|max:150',
            'phone'        => 'required|phone',
            'password'     => 'required|min:8|confirmed:password_confirmation',
            'agree'        => 'required',
        ], [
            'company_name' => 'Nama perusahaan', 'industry' => 'Bidang usaha', 'city' => 'Kota', 'address' => 'Alamat',
            'pic_name' => 'Nama PIC', 'email' => 'Email kerja', 'phone' => 'Nomor telepon', 'password' => 'Kata sandi',
            'agree' => 'Persetujuan syarat layanan',
        ]);

        $companies = new CompanyRepository();
        if (!isset($errors['email']) && $companies->emailTaken($input['email'])) {
            $errors['email'] = 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.';
        }
        if ($errors !== []) {
            back_with_errors($errors, $input, '/daftar');
        }

        $companyId = $companies->register($input);
        ActivityLog::record('company.registered', "Pendaftaran perusahaan baru: {$input['company_name']}", $companyId, 'company', $companyId, 0);

        Auth::attempt($input['email'], $input['password']);
        flash('success', 'Pendaftaran berhasil! Tim Sales B2B KAI akan memverifikasi akun Anda dalam 1×24 jam kerja.');
        redirect('/dashboard');
    }
}
