-- Stasiun, kereta, dan gerbong (rangkaian) beserta tata letak kursinya.
CREATE TABLE stations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(6) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL,
    city VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trains (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- seat_layout '2-2' = kursi A B | C D per baris; '2-3' = A B | C D E
CREATE TABLE train_cars (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    train_id INT UNSIGNED NOT NULL,
    car_code VARCHAR(10) NOT NULL,
    class ENUM('eksekutif','bisnis','ekonomi') NOT NULL,
    seat_rows TINYINT UNSIGNED NOT NULL,
    seat_layout VARCHAR(5) NOT NULL DEFAULT '2-2',
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_train_car (train_id, car_code),
    CONSTRAINT fk_cars_train FOREIGN KEY (train_id) REFERENCES trains(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
