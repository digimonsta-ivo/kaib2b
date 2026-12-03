<?php

declare(strict_types=1);

namespace App\Modules\Users;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;

/**
 * Kelola akun pengguna perusahaan (khusus PIC/Finance):
 * tambah staf pemesan / PIC lain, ubah peran, reset kata sandi, aktif/nonaktifkan.
 */
final class UserController
{
    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    public function index(Request $request): string
    {
        return View::render('Users::index', [
            'title' => 'Pengguna',
            'users' => $this->users->forCompany(Auth::companyId()),
        ]);
    }

    public function create(Request $request): string
    {
        return View::render('Users::form', ['title' => 'Tambah pengguna', 'user' => null]);
    }

    public function store(Request $request): void
    {
        $data = $this->validated($request, null, '/pengguna/tambah');
        $id = $this->users->create(Auth::companyId(), $data, $data['password']);
        ActivityLog::record('user.created', "Menambah pengguna {$data['name']} (" . role_label($data['role']) . ')', Auth::companyId(), 'user', $id);
        flash('success', "Akun {$data['name']} dibuat. Bagikan email dan kata sandi awal secara langsung, minta ia menggantinya setelah login.");
        redirect('/pengguna');
    }

    public function edit(Request $request, string $id): string
    {
        $user = $this->users->find((int) $id, Auth::companyId()) ?? abort(404, 'Pengguna tidak ditemukan.');
        return View::render('Users::form', ['title' => 'Ubah pengguna', 'user' => $user]);
    }

    public function update(Request $request, string $id): void
    {
        $user = $this->users->find((int) $id, Auth::companyId()) ?? abort(404, 'Pengguna tidak ditemukan.');
        $data = $this->validated($request, $user, "/pengguna/{$id}/edit");

        $changes = ['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'phone' => $data['phone'] ?: null, 'role' => $data['role']];
        if ($data['password'] !== '') {
            $changes['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $this->users->update((int) $id, Auth::companyId(), $changes);
        ActivityLog::record('user.updated', "Memperbarui pengguna {$data['name']}", Auth::companyId(), 'user', (int) $id);
        flash('success', 'Data pengguna disimpan.' . ($data['password'] !== '' ? ' Kata sandi baru sudah berlaku.' : ''));
        redirect('/pengguna');
    }

    public function toggle(Request $request, string $id): void
    {
        $user = $this->users->find((int) $id, Auth::companyId()) ?? abort(404, 'Pengguna tidak ditemukan.');
        $activate = !(int) $user['is_active'];
        if (!$activate && (int) $user['id'] === Auth::id()) {
            flash('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
            redirect('/pengguna');
        }
        if (!$activate && $user['role'] === 'company_admin' && $this->users->otherActiveAdmins(Auth::companyId(), (int) $id) === 0) {
            flash('error', 'Perusahaan harus memiliki minimal satu PIC/Finance aktif.');
            redirect('/pengguna');
        }
        $this->users->update((int) $id, Auth::companyId(), ['is_active' => $activate ? 1 : 0]);
        ActivityLog::record('user.' . ($activate ? 'activated' : 'deactivated'), ($activate ? 'Mengaktifkan' : 'Menonaktifkan') . " akun {$user['name']}", Auth::companyId(), 'user', (int) $id);
        flash('success', $activate ? "Akun {$user['name']} aktif kembali." : "Akun {$user['name']} dinonaktifkan dan tidak bisa login.");
        redirect('/pengguna');
    }

    /**
     * Validasi form pengguna; kembali ke form jika ada error.
     * @param array<string, mixed>|null $existing
     * @return array<string, string>
     */
    private function validated(Request $request, ?array $existing, string $fallback): array
    {
        $input = $request->only(['name', 'email', 'phone', 'role', 'password', 'password_confirmation']);
        $errors = Validator::make($input, [
            'name' => 'required|min:3|max:120', 'email' => 'required|email|max:150', 'phone' => 'phone',
            'role' => 'required|in:company_admin,booker',
            'password' => ($existing === null ? 'required|' : '') . 'min:8|confirmed:password_confirmation',
        ], ['name' => 'Nama', 'email' => 'Email', 'phone' => 'Telepon', 'role' => 'Peran', 'password' => 'Kata sandi']);

        if (!isset($errors['email']) && $this->users->emailTaken($input['email'], (int) ($existing['id'] ?? 0))) {
            $errors['email'] = 'Email sudah dipakai akun lain.';
        }
        if ($existing !== null && (int) $existing['id'] === Auth::id() && $input['role'] !== 'company_admin') {
            $errors['role'] = 'Anda tidak bisa menurunkan peran akun sendiri.';
        }
        if (!isset($errors['role']) && $existing !== null && $existing['role'] === 'company_admin' && $input['role'] === 'booker'
            && $this->users->otherActiveAdmins(Auth::companyId(), (int) $existing['id']) === 0) {
            $errors['role'] = 'Perusahaan harus memiliki minimal satu PIC/Finance aktif.';
        }
        if ($errors !== []) {
            unset($input['password'], $input['password_confirmation']);
            back_with_errors($errors, $input, $fallback);
        }
        return $input;
    }
}
