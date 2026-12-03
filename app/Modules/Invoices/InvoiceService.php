<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Core\BusinessException;
use App\Core\Database;
use App\Modules\Activity\ActivityLog;

/**
 * Aturan pembayaran invoice perusahaan:
 *  - credit   : tiket terbit sekarang, bayar sesuai tempo (memakai limit kredit)
 *  - deposit  : potong saldo deposit, langsung lunas
 *  - va       : nomor virtual account, lunas otomatis saat bank mengonfirmasi (disimulasikan)
 *  - transfer : unggah bukti, lunas setelah diverifikasi admin KAI
 * Pesanan dianggap "dibayar dengan kredit" bila tiket sudah terbit sementara invoice belum lunas.
 */
final class InvoiceService
{
    public function __construct(
        private readonly InvoiceRepository $invoices = new InvoiceRepository(),
    ) {
    }

    public function issueWithCredit(int $invoiceId, int $companyId, int $userId): void
    {
        Database::transaction(function () use ($invoiceId, $companyId, $userId): void {
            [$invoice, $booking, $company] = $this->lockAll($invoiceId, $companyId);
            if ($booking['status'] !== 'awaiting_payment' || $invoice['status'] !== 'unpaid') {
                throw new BusinessException('Invoice ini tidak bisa diproses dengan limit kredit.');
            }
            if ($company['payment_scheme'] !== 'credit') {
                throw new BusinessException('Perusahaan Anda tidak memakai skema kredit (bayar belakangan).');
            }
            $available = (int) $company['credit_limit'] - (int) $company['credit_used'];
            if ($available < (int) $invoice['amount']) {
                throw new BusinessException('Sisa limit kredit (' . rupiah($available) . ') tidak cukup. Bayar dengan VA atau transfer.');
            }

            Database::execute('UPDATE companies SET credit_used = credit_used + ? WHERE id = ?', [(int) $invoice['amount'], $companyId]);
            Database::update('invoices', [
                'method'   => 'credit',
                'due_date' => date('Y-m-d', strtotime('+' . (int) $company['payment_term_days'] . ' days')),
            ], 'id = ?', [$invoiceId]);
            $this->issueTickets((int) $booking['id']);
            ActivityLog::record('invoice.credit', "Tiket {$booking['code']} diterbitkan dengan limit kredit (tempo {$company['payment_term_days']} hari)", $companyId, 'invoice', $invoiceId, $userId);
        });
    }

    public function payWithDeposit(int $invoiceId, int $companyId, int $userId): void
    {
        Database::transaction(function () use ($invoiceId, $companyId, $userId): void {
            [$invoice, , $company] = $this->lockAll($invoiceId, $companyId);
            $this->assertPayable($invoice);
            if ((int) $company['deposit_balance'] < (int) $invoice['amount']) {
                throw new BusinessException('Saldo deposit (' . rupiah($company['deposit_balance']) . ') tidak cukup.');
            }
            Database::execute('UPDATE companies SET deposit_balance = deposit_balance - ? WHERE id = ?', [(int) $invoice['amount'], $companyId]);
            Database::update('invoices', ['method' => 'deposit'], 'id = ?', [$invoiceId]);
            $this->markPaid($invoiceId, $userId);
        });
    }

    public function generateVa(int $invoiceId, int $companyId, int $userId): string
    {
        return Database::transaction(function () use ($invoiceId, $companyId, $userId): string {
            [$invoice] = $this->lockAll($invoiceId, $companyId);
            $this->assertPayable($invoice);
            // Format VA demo: 8808 + id perusahaan (4 digit) + id invoice (8 digit)
            $va = $invoice['va_number'] ?: sprintf('8808%04d%08d', $companyId, $invoiceId);
            Database::update('invoices', ['method' => 'va', 'va_number' => $va], 'id = ?', [$invoiceId]);
            ActivityLog::record('invoice.va', "Membuat virtual account untuk {$invoice['number']}", $companyId, 'invoice', $invoiceId, $userId);
            return $va;
        });
    }

    /** Simulasi notifikasi bank bahwa VA sudah dibayar (pada sistem nyata: callback payment gateway). */
    public function simulateVaPaid(int $invoiceId, int $companyId, int $userId): void
    {
        Database::transaction(function () use ($invoiceId, $companyId, $userId): void {
            [$invoice] = $this->lockAll($invoiceId, $companyId);
            if ($invoice['method'] !== 'va' || $invoice['va_number'] === null) {
                throw new BusinessException('Buat nomor virtual account terlebih dahulu.');
            }
            $this->assertPayable($invoice);
            $this->markPaid($invoiceId, $userId);
        });
    }

    public function submitTransferProof(int $invoiceId, int $companyId, int $userId, string $storedPath): void
    {
        Database::transaction(function () use ($invoiceId, $companyId, $userId, $storedPath): void {
            [$invoice] = $this->lockAll($invoiceId, $companyId);
            $this->assertPayable($invoice);
            Database::update('invoices', [
                'method'     => 'transfer',
                'proof_path' => $storedPath,
                'status'     => 'waiting_verification',
                'note'       => null,
            ], 'id = ?', [$invoiceId]);
            ActivityLog::record('invoice.proof', "Mengunggah bukti transfer {$invoice['number']}", $companyId, 'invoice', $invoiceId, $userId);
        });
    }

    /** Admin KAI: bukti transfer valid -> lunas. */
    public function verifyTransfer(int $invoiceId, int $adminId): void
    {
        Database::transaction(function () use ($invoiceId, $adminId): void {
            $invoice = $this->invoices->lock($invoiceId);
            if ($invoice === null || $invoice['status'] !== 'waiting_verification') {
                throw new BusinessException('Invoice ini tidak sedang menunggu verifikasi.');
            }
            $this->markPaid($invoiceId, $adminId);
        });
    }

    /** Admin KAI: bukti transfer tidak valid -> kembali belum dibayar dengan catatan. */
    public function rejectTransfer(int $invoiceId, int $adminId, string $reason): void
    {
        Database::transaction(function () use ($invoiceId, $adminId, $reason): void {
            $invoice = $this->invoices->lock($invoiceId);
            if ($invoice === null || $invoice['status'] !== 'waiting_verification') {
                throw new BusinessException('Invoice ini tidak sedang menunggu verifikasi.');
            }
            Database::update('invoices', ['status' => 'unpaid', 'note' => $reason, 'verified_by' => $adminId], 'id = ?', [$invoiceId]);
            ActivityLog::record('invoice.rejected', "Bukti transfer {$invoice['number']} ditolak: {$reason}", (int) $invoice['company_id'], 'invoice', $invoiceId, $adminId);
        });
    }

    /** Tandai lunas. Jika tiket sudah terbit dengan kredit, limit kredit dikembalikan. */
    private function markPaid(int $invoiceId, int $userId): void
    {
        $invoice = $this->invoices->lock($invoiceId);
        $booking = Database::first('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [(int) $invoice['booking_id']]);

        if ($booking['status'] === 'ticketed') {
            Database::execute(
                'UPDATE companies SET credit_used = GREATEST(credit_used - ?, 0) WHERE id = ?',
                [(int) $invoice['amount'], (int) $invoice['company_id']]
            );
        } else {
            $this->issueTickets((int) $booking['id']);
        }
        Database::update('invoices', [
            'status'      => 'paid',
            'paid_at'     => date('Y-m-d H:i:s'),
            'verified_by' => $userId,
            'note'        => null,
        ], 'id = ?', [$invoiceId]);
        ActivityLog::record('invoice.paid', "Invoice {$invoice['number']} lunas (" . rupiah($invoice['amount']) . ')', (int) $invoice['company_id'], 'invoice', $invoiceId, $userId);
    }

    private function issueTickets(int $bookingId): void
    {
        Database::update('bookings', ['status' => 'ticketed', 'ticketed_at' => date('Y-m-d H:i:s'), 'hold_until' => null], 'id = ?', [$bookingId]);
    }

    /** @param array<string, mixed> $invoice */
    private function assertPayable(array $invoice): void
    {
        if (!in_array($invoice['status'], ['unpaid'], true)) {
            throw new BusinessException($invoice['status'] === 'waiting_verification'
                ? 'Bukti transfer sedang diverifikasi tim KAI.'
                : 'Invoice ini sudah tidak bisa dibayar.');
        }
        $bookingStatus = Database::value('SELECT status FROM bookings WHERE id = ?', [(int) $invoice['booking_id']]);
        if (!in_array($bookingStatus, ['awaiting_payment', 'ticketed'], true)) {
            throw new BusinessException('Pesanan untuk invoice ini sudah tidak aktif.');
        }
    }

    /** @return array{0:array<string,mixed>,1:array<string,mixed>,2:array<string,mixed>} */
    private function lockAll(int $invoiceId, int $companyId): array
    {
        $invoice = Database::first('SELECT * FROM invoices WHERE id = ? AND company_id = ? FOR UPDATE', [$invoiceId, $companyId]);
        if ($invoice === null) {
            throw new BusinessException('Invoice tidak ditemukan.');
        }
        $booking = Database::first('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [(int) $invoice['booking_id']]);
        $company = Database::first('SELECT * FROM companies WHERE id = ? FOR UPDATE', [$companyId]);
        return [$invoice, $booking, $company];
    }
}
