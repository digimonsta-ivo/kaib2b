-- Jadwal perjalanan dan tarif korporat per kelas.
CREATE TABLE schedules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    train_id INT UNSIGNED NOT NULL,
    origin_id INT UNSIGNED NOT NULL,
    destination_id INT UNSIGNED NOT NULL,
    depart_at DATETIME NOT NULL,
    arrive_at DATETIME NOT NULL,
    status ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_schedule_search (origin_id, destination_id, depart_at),
    CONSTRAINT fk_sched_train FOREIGN KEY (train_id) REFERENCES trains(id),
    CONSTRAINT fk_sched_origin FOREIGN KEY (origin_id) REFERENCES stations(id),
    CONSTRAINT fk_sched_dest FOREIGN KEY (destination_id) REFERENCES stations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- corporate_quota = jumlah kursi yang boleh dijual lewat kanal B2B untuk kelas ini
CREATE TABLE schedule_fares (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT UNSIGNED NOT NULL,
    class ENUM('eksekutif','bisnis','ekonomi') NOT NULL,
    price INT UNSIGNED NOT NULL,
    corporate_quota SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_fare (schedule_id, class),
    CONSTRAINT fk_fare_schedule FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
