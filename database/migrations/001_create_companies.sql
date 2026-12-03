-- Perusahaan pelanggan B2B. Status 'pending' sampai diverifikasi admin KAI.
CREATE TABLE companies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    npwp VARCHAR(30) NULL,
    industry VARCHAR(80) NULL,
    address VARCHAR(255) NULL,
    city VARCHAR(80) NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NULL,
    status ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
    payment_scheme ENUM('deposit','credit') NOT NULL DEFAULT 'deposit',
    deposit_balance BIGINT NOT NULL DEFAULT 0,
    credit_limit BIGINT NOT NULL DEFAULT 0,
    credit_used BIGINT NOT NULL DEFAULT 0,
    payment_term_days SMALLINT UNSIGNED NOT NULL DEFAULT 14,
    discount_pct DECIMAL(5,2) NOT NULL DEFAULT 0,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
