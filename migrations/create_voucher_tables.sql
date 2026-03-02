-- ============================================
-- Voucher System Tables
-- Supports tiered pricing for partners (mitra)
-- Date: 2026-02-28
-- ============================================

-- Voucher batches - each batch has a tier and package type
CREATE TABLE IF NOT EXISTS voucher_batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_name VARCHAR(100) NOT NULL COMMENT 'Nama batch, eg: Mitra A - Jan 2026',
    tier ENUM('min10','bundling50','bundling75') NOT NULL COMMENT 'Tier harga voucher',
    package_type ENUM('full','listening','structure_reading') NOT NULL COMMENT 'Tipe paket',
    discount_price INT NOT NULL DEFAULT 0 COMMENT 'Harga setelah diskon',
    total_vouchers INT NOT NULL DEFAULT 0 COMMENT 'Jumlah voucher di batch ini',
    used_vouchers INT NOT NULL DEFAULT 0 COMMENT 'Jumlah voucher yang sudah terpakai',
    validity_days INT NOT NULL DEFAULT 30 COMMENT 'Masa berlaku voucher setelah di-generate (hari)',
    expires_at DATETIME DEFAULT NULL COMMENT 'Tanggal kedaluwarsa seluruh batch',
    status ENUM('active','inactive','expired') NOT NULL DEFAULT 'active',
    created_by INT DEFAULT NULL COMMENT 'Admin yang membuat',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tier (tier),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Individual voucher codes
CREATE TABLE IF NOT EXISTS vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    batch_id INT NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE COMMENT 'Kode voucher unik',
    status ENUM('available','used','expired') NOT NULL DEFAULT 'available',
    used_by INT DEFAULT NULL COMMENT 'User ID yang menggunakan',
    used_at DATETIME DEFAULT NULL,
    package_id VARCHAR(100) DEFAULT NULL COMMENT 'Package ID yang dibeli dengan voucher ini',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_batch (batch_id),
    INDEX idx_status (status),
    INDEX idx_used_by (used_by),
    FOREIGN KEY (batch_id) REFERENCES voucher_batches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'Voucher tables migration completed!' AS status;
