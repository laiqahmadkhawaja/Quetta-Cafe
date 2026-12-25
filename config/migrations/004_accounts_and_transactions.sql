CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    account_type ENUM('Cash','JazzCash','EasyPaisa','Bank') NOT NULL DEFAULT 'Cash',
    account_number VARCHAR(60) DEFAULT '',
    opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    current_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    is_default TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS account_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    account_id INT NOT NULL,
    txn_type ENUM('IN','OUT') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    reference_type VARCHAR(40) NOT NULL,
    reference_id INT NULL,
    description VARCHAR(255) NOT NULL,
    txn_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders ADD COLUMN account_id INT NULL AFTER payment_status;
ALTER TABLE expenses ADD COLUMN account_id INT NULL AFTER payment_method;
ALTER TABLE supplier_payments ADD COLUMN account_id INT NULL AFTER payment_method;
ALTER TABLE customer_payments ADD COLUMN account_id INT NULL AFTER payment_method;
