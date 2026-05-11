<?php
/**
 * Voucher System Helper
 * Handles voucher validation, pricing tiers, and code generation
 * 
 * Pricing is DYNAMIC — all prices are derived from actual package prices in the database.
 * 
 * Tier discount ratios (relative to normal package price):
 * - min10: Mitra ~75% dari harga normal
 * - bundling50: ~62.5% dari harga normal  
 * - bundling75: 50% dari harga normal (fixed rule)
 * 
 * Admin can override the discount price when generating a batch.
 */

require_once __DIR__ . '/config.php';

class VoucherHelper
{
    /**
     * Get actual package prices from database by package type
     * Returns price in Rupiah as stored in DB (e.g., 200000 = Rp 200.000)
     * @deprecated Use getAvailablePackagesForVoucher() for per-package vouchers
     */
    public static function getPackagePriceByType($conn, $packageType)
    {
        $searchTerms = match($packageType) {
            'full' => ['full', 'simulation'],
            'listening' => ['listening'],
            'structure_reading' => ['structure', 'reading'],
            default => []
        };

        if (empty($searchTerms)) return 0;

        // Search in test_packages by tags or name
        try {
            $result = $conn->query("SELECT price, tags, name FROM test_packages WHERE status = 'active' ORDER BY priority ASC");
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $tags = strtolower($row['tags'] ?? '');
                    $name = strtolower($row['name'] ?? '');
                    foreach ($searchTerms as $term) {
                        if (strpos($tags, $term) !== false || strpos($name, $term) !== false) {
                            return (int)$row['price'];
                        }
                    }
                }
            }
        } catch (Exception $e) {}

        return 0;
    }

    /**
     * Get all active packages suitable for voucher generation
     * Returns array of packages with id, name, price
     */
    public static function getAvailablePackagesForVoucher($conn)
    {
        $packages = [];
        try {
            $result = $conn->query("SELECT id, name, price, tags FROM test_packages WHERE status = 'active' AND price > 0 ORDER BY priority ASC, name ASC");
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $packages[] = $row;
                }
            }
        } catch (Exception $e) {}
        return $packages;
    }

    /**
     * Get all package prices from database
     * Returns ['full' => price, 'listening' => price, 'structure_reading' => price]
     * @deprecated Kept for backward compatibility with old batches
     */
    public static function getAllPackagePrices($conn)
    {
        return [
            'full' => self::getPackagePriceByType($conn, 'full'),
            'listening' => self::getPackagePriceByType($conn, 'listening'),
            'structure_reading' => self::getPackagePriceByType($conn, 'structure_reading'),
        ];
    }

    /**
     * Get suggested voucher price for a tier based on actual package price
     * These are SUGGESTIONS — admin can override when generating batch
     */
    public static function getSuggestedPrice($normalPrice, $tier)
    {
        if ($normalPrice <= 0) return 0;

        return match($tier) {
            'retail' => $normalPrice,                          // 100% of normal (no auto discount)
            'min10' => (int)round($normalPrice * 0.75),       // ~75% of normal
            'bundling50' => (int)round($normalPrice * 0.625),  // ~62.5% of normal
            'bundling75' => (int)round($normalPrice * 0.50),   // 50% of normal (fixed rule)
            default => $normalPrice
        };
    }

    /**
     * Ensure voucher tables exist
     */
    public static function ensureTablesExist($conn)
    {
        $conn->query("CREATE TABLE IF NOT EXISTS voucher_batches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            batch_name VARCHAR(100) NOT NULL,
            tier ENUM('min10','bundling50','bundling75','retail') NOT NULL,
            package_type ENUM('full','listening','structure_reading') NOT NULL DEFAULT 'full',
            package_id VARCHAR(100) DEFAULT NULL,
            discount_price INT NOT NULL DEFAULT 0,
            total_vouchers INT NOT NULL DEFAULT 0,
            used_vouchers INT NOT NULL DEFAULT 0,
            validity_days INT NOT NULL DEFAULT 30,
            expires_at DATETIME DEFAULT NULL,
            status ENUM('active','inactive','expired') NOT NULL DEFAULT 'active',
            created_by INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_tier (tier),
            INDEX idx_status (status),
            INDEX idx_package_id (package_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $conn->query("CREATE TABLE IF NOT EXISTS vouchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            batch_id INT NOT NULL,
            code VARCHAR(20) NOT NULL UNIQUE,
            status ENUM('available','used','expired') NOT NULL DEFAULT 'available',
            used_by INT DEFAULT NULL,
            used_at DATETIME DEFAULT NULL,
            package_id VARCHAR(100) DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_code (code),
            INDEX idx_batch (batch_id),
            INDEX idx_status (status),
            INDEX idx_used_by (used_by),
            FOREIGN KEY (batch_id) REFERENCES voucher_batches(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Validate a voucher code
     * Returns: ['valid' => bool, 'message' => string, 'voucher' => array|null, 'discount_price' => int]
     */
    public static function validateVoucher($conn, $code, $packageId = null)
    {
        self::ensureTablesExist($conn);

        $code = strtoupper(trim($code));
        if (empty($code)) {
            return ['valid' => false, 'message' => 'Kode voucher tidak boleh kosong.', 'voucher' => null, 'discount_price' => 0];
        }

        // Find voucher (including package_id for per-package vouchers)
        $stmt = $conn->prepare("
            SELECT v.*, vb.tier, vb.package_type, vb.package_id as batch_package_id, vb.discount_price, vb.expires_at, vb.status as batch_status
            FROM vouchers v
            JOIN voucher_batches vb ON v.batch_id = vb.id
            WHERE v.code = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $voucher = $stmt->get_result()->fetch_assoc();

        if (!$voucher) {
            return ['valid' => false, 'message' => 'Kode voucher tidak ditemukan.', 'voucher' => null, 'discount_price' => 0];
        }

        if ($voucher['status'] !== 'available') {
            return ['valid' => false, 'message' => 'Voucher ini sudah digunakan.', 'voucher' => null, 'discount_price' => 0];
        }

        if ($voucher['batch_status'] !== 'active') {
            return ['valid' => false, 'message' => 'Batch voucher ini sudah tidak aktif.', 'voucher' => null, 'discount_price' => 0];
        }

        if (!empty($voucher['expires_at']) && strtotime($voucher['expires_at']) !== false && strtotime($voucher['expires_at']) < time()) {
            return ['valid' => false, 'message' => 'Voucher ini sudah kedaluwarsa.', 'voucher' => null, 'discount_price' => 0];
        }

        // Check package compatibility
        if ($packageId) {
            // NEW: per-package voucher (exact match)
            if (!empty($voucher['batch_package_id'])) {
                if ($packageId !== $voucher['batch_package_id']) {
                    $pkgName = $voucher['batch_package_id'];
                    try {
                        $pStmt = $conn->prepare("SELECT name FROM test_packages WHERE id = ?");
                        $pStmt->bind_param("s", $voucher['batch_package_id']);
                        $pStmt->execute();
                        $pRow = $pStmt->get_result()->fetch_assoc();
                        if ($pRow) $pkgName = $pRow['name'];
                    } catch (Exception $e) {}
                    return [
                        'valid' => false,
                        'message' => "Voucher ini hanya berlaku untuk paket \"$pkgName\".",
                        'voucher' => null,
                        'discount_price' => 0
                    ];
                }
            } else {
                // OLD: category-based voucher (backward compatibility)
                $packageType = self::detectPackageType($conn, $packageId);
                if ($packageType && $packageType !== $voucher['package_type']) {
                    $expectedLabel = self::getPackageTypeLabel($voucher['package_type']);
                    return [
                        'valid' => false,
                        'message' => "Voucher ini hanya berlaku untuk paket $expectedLabel.",
                        'voucher' => null,
                        'discount_price' => 0
                    ];
                }
            }
        }

        return [
            'valid' => true,
            'message' => 'Voucher valid! Diskon akan diterapkan.',
            'voucher' => $voucher,
            'discount_price' => (int)$voucher['discount_price']
        ];
    }

    /**
     * Apply voucher - mark as used and return discount price
     */
    public static function applyVoucher($conn, $code, $userId, $packageId)
    {
        $validation = self::validateVoucher($conn, $code, $packageId);
        if (!$validation['valid']) {
            return $validation;
        }

        $voucher = $validation['voucher'];

        $stmt = $conn->prepare("UPDATE vouchers SET status = 'used', used_by = ?, used_at = NOW(), package_id = ? WHERE id = ? AND status = 'available'");
        $stmt->bind_param("isi", $userId, $packageId, $voucher['id']);
        $stmt->execute();

        // If no row was updated, the voucher was already consumed (race condition)
        if ($stmt->affected_rows === 0) {
            return [
                'valid' => false,
                'message' => 'Maaf, voucher ini baru saja digunakan oleh orang lain.',
                'voucher' => null,
                'discount_price' => 0
            ];
        }

        $conn->query("UPDATE voucher_batches SET used_vouchers = used_vouchers + 1 WHERE id = " . (int)$voucher['batch_id']);

        return [
            'valid' => true,
            'message' => 'Voucher berhasil digunakan!',
            'voucher' => $voucher,
            'discount_price' => (int)$voucher['discount_price']
        ];
    }

    /**
     * Rollback voucher - restore to available when payment expires/fails
     * Returns true if rollback was successful
     */
    public static function rollbackVoucher($conn, $voucherCode)
    {
        if (empty($voucherCode)) return false;

        $code = strtoupper(trim($voucherCode));

        // Find the voucher that was marked as used
        $stmt = $conn->prepare("SELECT v.id, v.batch_id, v.status FROM vouchers v WHERE v.code = ? LIMIT 1");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $voucher = $stmt->get_result()->fetch_assoc();

        if (!$voucher || $voucher['status'] !== 'used') {
            return false; // Nothing to rollback
        }

        // Restore voucher to available
        $stmt2 = $conn->prepare("UPDATE vouchers SET status = 'available', used_by = NULL, used_at = NULL, package_id = NULL WHERE id = ? AND status = 'used'");
        $stmt2->bind_param("i", $voucher['id']);
        $stmt2->execute();

        if ($stmt2->affected_rows === 0) {
            return false; // Voucher was already rolled back (idempotency)
        }

        // Decrement used_vouchers counter in batch
        $conn->query("UPDATE voucher_batches SET used_vouchers = GREATEST(used_vouchers - 1, 0) WHERE id = " . (int)$voucher['batch_id']);

        error_log("Voucher rollback: code=$code restored to available (payment expired/failed)");

        return true;
    }

    /**
     * Detect package type from package ID or tags
     */
    public static function detectPackageType($conn, $packageId)
    {
        try {
            $stmt = $conn->prepare("SELECT tags, name FROM test_packages WHERE id = ?");
            $stmt->bind_param("s", $packageId);
            $stmt->execute();
            $pkg = $stmt->get_result()->fetch_assoc();
            if (!$pkg) return null;

            $tags = strtolower($pkg['tags'] ?? '');
            $name = strtolower($pkg['name'] ?? '');

            if (strpos($tags, 'full') !== false || strpos($tags, 'simulation') !== false) return 'full';
            if (strpos($tags, 'listening') !== false || strpos($name, 'listening') !== false) return 'listening';
            if (strpos($tags, 'structure') !== false || strpos($tags, 'reading') !== false ||
                strpos($name, 'structure') !== false || strpos($name, 'reading') !== false) return 'structure_reading';

            return 'full';
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Generate a batch of voucher codes
     * $params['discount_price'] is SET BY ADMIN (dynamic, not hardcoded)
     */
    public static function generateBatch($conn, $params)
    {
        self::ensureTablesExist($conn);

        $batchName = $params['batch_name'] ?? 'Batch ' . date('Y-m-d H:i');
        $tier = $params['tier'] ?? 'min10';
        $packageId = $params['package_id'] ?? null;
        $packageType = $params['package_type'] ?? 'full';
        $quantity = (int)($params['quantity'] ?? 10);
        $validityDays = (int)($params['validity_days'] ?? 30);
        $createdBy = (int)($params['created_by'] ?? 0);

        // Distinguish "not set" (auto-calculate) from "explicitly 0" (free)
        $discountPriceRaw = $params['discount_price'] ?? null;
        $discountPrice = is_numeric($discountPriceRaw) ? (int)$discountPriceRaw : null;

        // Validate minimum quantity per tier
        $minQty = match($tier) {
            'retail' => 1,
            'min10' => 10,
            'bundling50' => 50,
            'bundling75' => 75,
            default => 10
        };

        if ($quantity < $minQty) {
            return ['success' => false, 'message' => "Minimum pembuatan voucher tier " . self::getTierLabel($tier) . " adalah $minQty buah."];
        }

        // If discount price not provided (null/empty), auto-calculate from DB
        if ($discountPrice === null) {
            if ($packageId) {
                // Per-package: get exact price
                $pStmt = $conn->prepare("SELECT price FROM test_packages WHERE id = ? AND status = 'active'");
                $pStmt->bind_param("s", $packageId);
                $pStmt->execute();
                $pRow = $pStmt->get_result()->fetch_assoc();
                $normalPrice = $pRow ? (int)$pRow['price'] : 0;
            } else {
                // Legacy: use category-based price
                $normalPrice = self::getPackagePriceByType($conn, $packageType);
            }
            $discountPrice = self::getSuggestedPrice($normalPrice, $tier);
        }

        if ($discountPrice < 0) {
            return ['success' => false, 'message' => 'Harga voucher tidak valid. Harga tidak boleh negatif.'];
        }

        $expiresAt = date('Y-m-d H:i:s', strtotime("+{$validityDays} days"));

        // NEW: insert with package_id
        $stmt = $conn->prepare("INSERT INTO voucher_batches (batch_name, tier, package_type, package_id, discount_price, total_vouchers, validity_days, expires_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssiiisi", $batchName, $tier, $packageType, $packageId, $discountPrice, $quantity, $validityDays, $expiresAt, $createdBy);

        if (!$stmt->execute()) {
            return ['success' => false, 'message' => 'Gagal membuat batch: ' . $conn->error];
        }

        $batchId = $conn->insert_id;

        $codes = [];
        $attempts = 0;
        $maxAttempts = $quantity * 3;

        $insertStmt = $conn->prepare("INSERT INTO vouchers (batch_id, code) VALUES (?, ?)");

        while (count($codes) < $quantity && $attempts < $maxAttempts) {
            $code = self::generateCode();
            $checkStmt = $conn->prepare("SELECT id FROM vouchers WHERE code = ?");
            $checkStmt->bind_param("s", $code);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows === 0) {
                $codes[] = $code;
                $insertStmt->bind_param("is", $batchId, $code);
                if (!$insertStmt->execute()) {
                    return ['success' => false, 'message' => 'Gagal menyimpan kode voucher: ' . $conn->error];
                }
            }
            $attempts++;
        }

        if (empty($codes)) {
            return ['success' => false, 'message' => 'Gagal menghasilkan kode voucher unik.'];
        }

        return [
            'success' => true,
            'message' => "Berhasil membuat " . count($codes) . " voucher.",
            'batch_id' => $batchId,
            'codes' => $codes,
            'discount_price' => $discountPrice
        ];
    }

    /**
     * Generate a random voucher code
     */
    private static function generateCode()
    {
        $prefix = 'ITP';
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = $prefix . '-';
        for ($i = 0; $i < 8; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $code;
    }

    /**
     * Get all batches with stats
     */
    public static function getAllBatches($conn)
    {
        self::ensureTablesExist($conn);

        $result = $conn->query("
            SELECT vb.*, 
                   (SELECT COUNT(*) FROM vouchers WHERE batch_id = vb.id AND status = 'available') as available_count,
                   (SELECT COUNT(*) FROM vouchers WHERE batch_id = vb.id AND status = 'used') as used_count
            FROM voucher_batches vb
            ORDER BY vb.created_at DESC
        ");

        $batches = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $batches[] = $row;
            }
        }
        return $batches;
    }

    /**
     * Get vouchers for a batch
     */
    public static function getBatchVouchers($conn, $batchId)
    {
        $stmt = $conn->prepare("
            SELECT v.*, u.username as used_by_username, u.full_name as used_by_name
            FROM vouchers v
            LEFT JOIN users u ON v.used_by = u.id_user
            WHERE v.batch_id = ?
            ORDER BY v.status ASC, v.created_at DESC
        ");
        $stmt->bind_param("i", $batchId);
        $stmt->execute();
        $result = $stmt->get_result();

        $vouchers = [];
        while ($row = $result->fetch_assoc()) {
            $vouchers[] = $row;
        }
        return $vouchers;
    }

    /**
     * Get tier label in Indonesian
     */
    public static function getTierLabel($tier)
    {
        return match($tier) {
            'retail' => 'Retail (per biji)',
            'min10' => 'Mitra (min 10)',
            'bundling50' => 'Bundling 50',
            'bundling75' => 'Bundling 75+ (Diskon 50%)',
            default => $tier
        };
    }

    /**
     * Get package type label
     */
    public static function getPackageTypeLabel($type)
    {
        return match($type) {
            'full' => 'Full Section',
            'listening' => 'Focus Listening',
            'structure_reading' => 'Focus Structure/Reading',
            default => $type
        };
    }
}
