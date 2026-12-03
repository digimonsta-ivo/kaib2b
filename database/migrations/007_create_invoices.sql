-- Invoice per pesanan, ditagihkan ke perusahaan.
-- method: va (virtual account), transfer (upload bukti), credit (bayar belakangan sesuai tempo), deposit (potong saldo)
CREATE TABLE invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(30) NOT NULL UNIQUE,
    company_id INT UNSIGNED NOT NULL,
    booking_id INT UNSIGNED NOT NULL UNIQUE,
    amount BIGINT NOT NULL,
    due_date DATE NOT NULL,
    method ENUM('va','transfer','credit','deposit') NULL,
    va_number VARCHAR(30) NULL,
    proof_path VARCHAR(255) NULL,
    status ENUM('unpaid','waiting_verification','paid','void') NOT NULL DEFAULT 'unpaid',
    note VARCHAR(255) NULL,
    paid_at DATETIME NULL,
    verified_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_invoice_company (company_id, status),
    CONSTRAINT fk_inv_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
    CONSTRAINT fk_inv_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_inv_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
