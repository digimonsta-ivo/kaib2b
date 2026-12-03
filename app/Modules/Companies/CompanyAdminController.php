<?php

declare(strict_types=1);

namespace App\Modules\Companies;

use App\Core\Request;
use App\Core\Validator;
use App\Core\View;
use App\Modules\Activity\ActivityLog;
use App\Modules\Bookings\BookingRepository;
use App\Modules\Invoices\InvoiceRepository;

/**
 * Admin KAI: daftar perusahaan pelanggan, verifikasi pendaftaran, tangguhkan,
 * atur skema bayar / limit kredit / diskon, dan top up deposit.
 */
final class CompanyAdminController
{
    private const STATUSES = ['pending', 'active', 'suspended'];

    public function __construct(private readonly CompanyRepository $companies = new CompanyRepository())
    {
    }

    public function index(Request $request): string
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '';
        return View::render('Companies::admin-index', [
            'title'     => 'Perusahaan',
            'paginator' => $this->companies->paginate(['status' => $status, 'q' => $request->query('q')], $request->int('page', 1), 15),
            'counts'    => $this->companies->countByStatus(),
            'status'    => $status,
            'search'    => $request->query('q'),
        ]);
    }

    public function show(Request $request, string $id): string
    {
        $company = $this->findOrFail($id);
        $companyId = (int) $company['id'];
        return View::render('Companies::admin-show', [
            'title'    => $company['name'],
            'pageCss'  => ['booking', 'invoice'],
            'company'  => $company,
            'stats'    => $this->companies->stats($companyId),
            'users'    => $this->companies->users($companyId),
            'bookings' => (new BookingRepository())->paginate($companyId, [], 1, 5)->items,
            'invoices' => (new InvoiceRepository())->paginate($companyId, [], 1, 5)->items,
            'activity' => ActivityLog::forSubject('company', $companyId, 10),
        ]);
    }

    public function verify(Request $request, string $id): void
    {
        $company = $this->findOrFail($id);
        if ($company['status'] !== 'pending') {
            flash('error', 'Perusahaan ini sudah diverifikasi sebelumnya.');
            redirect('/admin/perusahaan/' . $id);
        }
        $this->companies->update((int) $id, ['status' => 'active', 'verified_at' => date('Y-m-d H:i:s')]);
        ActivityLog::record('company.verified', "Memverifikasi perusahaan {$company['name']}", (int) $id, 'company', (int) $id);
        flash('success', $company['name'] . ' aktif. PIC sudah bisa memesan tiket rombongan.');
        redirect('/admin/perusahaan/' . $id);
    }

    public function suspend(Request $request, string $id): void
    {
        $company = $this->findOrFail($id);
        $reason = mb_substr($request->string('reason'), 0, 200);
        if (mb_strlen($reason) < 3) {
            flash('error', 'Alasan penangguhan wajib diisi.');
            redirect('/admin/perusahaan/' . $id);
        }
        $this->companies->update((int) $id, ['status' => 'suspended']);
        ActivityLog::record('company.suspended', "Menangguhkan {$company['name']}: {$reason}", (int) $id, 'company', (int) $id);
        flash('success', 'Akun perusahaan ditangguhkan. Mereka tidak bisa membuat pesanan baru, tiket yang sudah terbit tetap berlaku.');
        redirect('/admin/perusahaan/' . $id);
    }

    public function activate(Request $request, string $id): void
    {
        $company = $this->findOrFail($id);
        $this->companies->update((int) $id, ['status' => 'active', 'verified_at' => $company['verified_at'] ?? date('Y-m-d H:i:s')]);
        ActivityLog::record('company.activated', "Mengaktifkan kembali {$company['name']}", (int) $id, 'company', (int) $id);
        flash('success', 'Akun perusahaan aktif kembali.');
        redirect('/admin/perusahaan/' . $id);
    }

    public function updateTerms(Request $request, string $id): void
    {
        $company = $this->findOrFail($id);
        $input = $request->only(['payment_scheme', 'credit_limit', 'payment_term_days', 'discount_pct']);
        $input['credit_limit'] = preg_replace('/\D/', '', (string) $input['credit_limit']) ?: '0';
        $input['discount_pct'] = str_replace(',', '.', (string) $input['discount_pct']);

        $errors = Validator::make($input, [
            'payment_scheme'    => 'required|in:deposit,credit',
            'credit_limit'      => 'required|integer|min_value:0|max_value:100000000000',
            'payment_term_days' => 'required|integer|min_value:7|max_value:60',
            'discount_pct'      => 'required|numeric|min_value:0|max_value:30',
        ], ['payment_scheme' => 'Skema pembayaran', 'credit_limit' => 'Limit kredit', 'payment_term_days' => 'Tempo', 'discount_pct' => 'Diskon']);

        if (!isset($errors['credit_limit']) && (int) $input['credit_limit'] < (int) $company['credit_used']) {
            $errors['credit_limit'] = 'Limit tidak boleh di bawah kredit terpakai (' . rupiah($company['credit_used']) . ').';
        }
        if ($input['payment_scheme'] === 'deposit' && (int) $company['credit_used'] > 0) {
            $errors['payment_scheme'] = 'Masih ada tagihan kredit berjalan. Lunasi dulu sebelum pindah ke skema deposit.';
        }
        if ($errors !== []) {
            back_with_errors($errors, $input, '/admin/perusahaan/' . $id);
        }

        $this->companies->update((int) $id, [
            'payment_scheme'    => $input['payment_scheme'],
            'credit_limit'      => $input['payment_scheme'] === 'credit' ? (int) $input['credit_limit'] : 0,
            'payment_term_days' => (int) $input['payment_term_days'],
            'discount_pct'      => round((float) $input['discount_pct'], 2),
        ]);
        ActivityLog::record('company.terms', 'Memperbarui ketentuan: ' . payment_scheme_label($input['payment_scheme'])
            . ', limit ' . rupiah((int) $input['credit_limit']) . ', tempo ' . $input['payment_term_days'] . ' hari, diskon ' . (float) $input['discount_pct'] . '%',
            (int) $id, 'company', (int) $id);
        flash('success', 'Ketentuan komersial diperbarui. Diskon baru berlaku untuk pesanan berikutnya.');
        redirect('/admin/perusahaan/' . $id);
    }

    public function topUp(Request $request, string $id): void
    {
        $company = $this->findOrFail($id);
        $amount = (int) preg_replace('/\D/', '', $request->string('amount'));
        $reference = mb_substr($request->string('reference'), 0, 60);
        $errors = [];
        if ($amount < 100000 || $amount > 10000000000) {
            $errors['amount'] = 'Nominal top up antara Rp100.000 dan Rp10 miliar.';
        }
        if (mb_strlen($reference) < 3) {
            $errors['reference'] = 'Isi nomor referensi transfer.';
        }
        if ($errors !== []) {
            back_with_errors($errors, ['amount' => $request->string('amount'), 'reference' => $reference], '/admin/perusahaan/' . $id);
        }
        $this->companies->topUpDeposit((int) $id, $amount);
        ActivityLog::record('company.topup', 'Top up deposit ' . rupiah($amount) . " (ref. {$reference})", (int) $id, 'company', (int) $id);
        flash('success', 'Saldo deposit ' . $company['name'] . ' bertambah ' . rupiah($amount) . '.');
        redirect('/admin/perusahaan/' . $id);
    }

    /** @return array<string, mixed> */
    private function findOrFail(string $id): array
    {
        return $this->companies->find((int) $id) ?? abort(404, 'Perusahaan tidak ditemukan.');
    }
}
