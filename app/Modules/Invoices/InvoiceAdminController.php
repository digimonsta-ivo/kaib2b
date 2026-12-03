<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Core\Auth;
use App\Core\BusinessException;
use App\Core\Request;
use App\Core\View;
use App\Modules\Companies\CompanyRepository;

/**
 * Admin KAI: daftar invoice semua perusahaan, verifikasi / tolak bukti transfer.
 */
final class InvoiceAdminController
{
    private const STATUSES = ['unpaid', 'waiting_verification', 'paid', 'void', 'credit'];

    public function __construct(
        private readonly InvoiceRepository $invoices = new InvoiceRepository(),
        private readonly InvoiceService $service = new InvoiceService(),
    ) {
    }

    public function index(Request $request): string
    {
        $status = in_array($request->query('status'), self::STATUSES, true) ? $request->query('status') : 'waiting_verification';
        if ($request->query('status') === 'semua') {
            $status = '';
        }
        return View::render('Invoices::admin-index', [
            'title'     => 'Pembayaran',
            'pageCss'   => 'invoice',
            'paginator' => $this->invoices->paginate(null, ['status' => $status, 'q' => $request->query('q')], $request->int('page', 1), 15),
            'summary'   => $this->invoices->summary(null),
            'status'    => $status,
            'search'    => $request->query('q'),
        ]);
    }

    public function show(Request $request, string $id): string
    {
        $invoice = $this->invoices->find((int) $id) ?? abort(404, 'Invoice tidak ditemukan.');
        return View::render('Invoices::admin-show', [
            'title'   => 'Invoice ' . $invoice['number'],
            'pageCss' => 'invoice',
            'invoice' => $invoice,
            'company' => (new CompanyRepository())->find((int) $invoice['company_id']),
        ]);
    }

    public function proof(Request $request, string $id): void
    {
        $invoice = $this->invoices->find((int) $id) ?? abort(404, 'Invoice tidak ditemukan.');
        ProofStorage::stream($invoice['proof_path']);
    }

    public function verify(Request $request, string $id): void
    {
        try {
            $this->service->verifyTransfer((int) $id, Auth::id());
        } catch (BusinessException $e) {
            flash('error', $e->getMessage());
            redirect('/admin/pembayaran/' . $id);
        }
        flash('success', 'Pembayaran diverifikasi. Invoice lunas dan e-tiket perusahaan sudah terbit.');
        redirect('/admin/pembayaran');
    }

    public function reject(Request $request, string $id): void
    {
        $reason = $request->string('reason');
        if (mb_strlen($reason) < 3) {
            flash('error', 'Alasan penolakan wajib diisi.');
            redirect('/admin/pembayaran/' . $id);
        }
        try {
            $this->service->rejectTransfer((int) $id, Auth::id(), mb_substr($reason, 0, 255));
        } catch (BusinessException $e) {
            flash('error', $e->getMessage());
            redirect('/admin/pembayaran/' . $id);
        }
        flash('success', 'Bukti transfer ditolak. Perusahaan akan melihat alasan penolakan di invoice.');
        redirect('/admin/pembayaran');
    }
}
