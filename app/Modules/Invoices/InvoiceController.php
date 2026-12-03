<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Core\Auth;
use App\Core\BusinessException;
use App\Core\Request;
use App\Core\View;
use App\Modules\Bookings\BookingService;
use App\Modules\Companies\CompanyRepository;

/**
 * Tagihan perusahaan: daftar, detail + pilihan pembayaran, cetak invoice, dan lihat bukti transfer.
 */
final class InvoiceController
{
    private const STATUSES = ['unpaid', 'waiting_verification', 'paid', 'void', 'credit'];

    public function __construct(
        private readonly InvoiceRepository $invoices = new InvoiceRepository(),
        private readonly InvoiceService $service = new InvoiceService(),
    ) {
    }

    public function index(Request $request): string
    {
        (new BookingService())->expireStale();
        $companyId = Auth::companyId();
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : '';

        return View::render('Invoices::index', [
            'title'     => 'Tagihan',
            'pageCss'   => 'invoice',
            'paginator' => $this->invoices->paginate($companyId, ['status' => $status, 'q' => $request->query('q')], $request->int('page', 1)),
            'summary'   => $this->invoices->summary($companyId),
            'company'   => (new CompanyRepository())->find($companyId),
            'status'    => $status,
            'search'    => $request->query('q'),
        ]);
    }

    public function show(Request $request, string $id): string
    {
        $invoice = $this->invoices->find((int) $id, Auth::companyId()) ?? abort(404, 'Invoice tidak ditemukan.');
        return View::render('Invoices::show', [
            'title'   => 'Invoice ' . $invoice['number'],
            'pageCss' => 'invoice',
            'invoice' => $invoice,
            'company' => (new CompanyRepository())->find(Auth::companyId()),
        ]);
    }

    public function printable(Request $request, string $id): string
    {
        $invoice = $this->invoices->find((int) $id, Auth::companyId()) ?? abort(404, 'Invoice tidak ditemukan.');
        return View::render('Invoices::print', [
            'title'   => 'Invoice ' . $invoice['number'],
            'pageCss' => 'invoice',
            'invoice' => $invoice,
            'company' => (new CompanyRepository())->find(Auth::companyId()),
        ], 'print');
    }

    public function proof(Request $request, string $id): void
    {
        $invoice = $this->invoices->find((int) $id, Auth::companyId()) ?? abort(404, 'Invoice tidak ditemukan.');
        ProofStorage::stream($invoice['proof_path']);
    }

    public function payCredit(Request $request, string $id): void
    {
        $this->run(fn () => $this->service->issueWithCredit((int) $id, Auth::companyId(), Auth::id()),
            'E-tiket terbit! Tagihan masuk ke limit kredit dan dibayar sesuai tempo.', $id, true);
    }

    public function payDeposit(Request $request, string $id): void
    {
        $this->run(fn () => $this->service->payWithDeposit((int) $id, Auth::companyId(), Auth::id()),
            'Pembayaran dengan saldo deposit berhasil. E-tiket sudah terbit.', $id, true);
    }

    public function createVa(Request $request, string $id): void
    {
        $this->run(fn () => $this->service->generateVa((int) $id, Auth::companyId(), Auth::id()),
            'Nomor virtual account dibuat. Lakukan pembayaran sebelum jatuh tempo.', $id, false);
    }

    public function simulateVa(Request $request, string $id): void
    {
        $this->run(fn () => $this->service->simulateVaPaid((int) $id, Auth::companyId(), Auth::id()),
            'Pembayaran VA diterima. Invoice lunas.', $id, true);
    }

    public function uploadTransfer(Request $request, string $id): void
    {
        $this->run(function () use ($request, $id): void {
            $path = ProofStorage::store($request->file('proof'));
            $this->service->submitTransferProof((int) $id, Auth::companyId(), Auth::id(), $path);
        }, 'Bukti transfer terkirim. Tim KAI akan memverifikasi maksimal 1×24 jam kerja.', $id, false);
    }

    /** Jalankan aksi pembayaran lalu kembali ke invoice (atau ke pesanan bila tiket baru terbit). */
    private function run(callable $action, string $success, string $id, bool $goToBooking): void
    {
        try {
            $action();
        } catch (BusinessException $e) {
            flash('error', $e->getMessage());
            redirect('/invoice/' . $id);
        }
        flash('success', $success);
        $invoice = $this->invoices->find((int) $id, Auth::companyId());
        redirect($goToBooking && $invoice !== null && $invoice['booking_status'] === 'ticketed' ? '/pesanan/' . $invoice['booking_id'] : '/invoice/' . $id);
    }
}
