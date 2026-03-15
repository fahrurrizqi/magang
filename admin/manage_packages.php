<?php
session_start();
require_once '../includes/config.php';
require_once 'includes/admin_config.php';
require_once '../includes/settings.php';

// Check Authentication
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$website_title = getWebsiteTitle();
$message = '';
$messageType = '';

// Handle CRUD Operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $id = trim($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $difficulty = trim($_POST['difficulty']);
        $tags = trim($_POST['tags']);
        $price = (int)$_POST['price'];
        $priority = (int)$_POST['priority'];
        $status = trim($_POST['status']);
        $max_retakes = (int)($_POST['max_retakes'] ?? 0);
        $expiry_days = (int)($_POST['expiry_days'] ?? 0);
        
        // Ensure ID is unique and valid
        if (empty($id) || !preg_match('/^[a-zA-Z0-9_-]+$/', $id)) {
            $message = "Invalid Package ID. Use only alphanumeric characters, dashes, and underscores.";
            $messageType = "danger";
        } else {
            // Check if ID exists
            $stmt = $conn->prepare("SELECT id FROM test_packages WHERE id = ?");
            $stmt->bind_param("s", $id);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $message = "Package ID already exists. Please choose another.";
                $messageType = "danger";
            } else {
                $stmt = $conn->prepare("INSERT INTO test_packages (id, name, description, difficulty, tags, price, priority, status, max_retakes, expiry_days) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssiisii", $id, $name, $description, $difficulty, $tags, $price, $priority, $status, $max_retakes, $expiry_days);
                if ($stmt->execute()) {
                    $message = "Package added successfully.";
                    $messageType = "success";
                } else {
                    $message = "Failed to add package: " . $conn->error;
                    $messageType = "danger";
                }
            }
        }
    } elseif ($action === 'edit') {
        $id = trim($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $difficulty = trim($_POST['difficulty']);
        $tags = trim($_POST['tags']);
        $price = (int)$_POST['price'];
        $priority = (int)$_POST['priority'];
        $status = trim($_POST['status']);
        $max_retakes = (int)($_POST['max_retakes'] ?? 0);
        $expiry_days = (int)($_POST['expiry_days'] ?? 0);

        $stmt = $conn->prepare("UPDATE test_packages SET name = ?, description = ?, difficulty = ?, tags = ?, price = ?, priority = ?, status = ?, max_retakes = ?, expiry_days = ? WHERE id = ?");
        $stmt->bind_param("ssssiisiis", $name, $description, $difficulty, $tags, $price, $priority, $status, $max_retakes, $expiry_days, $id);
        if ($stmt->execute()) {
            $message = "Package updated successfully.";
            $messageType = "success";
        } else {
            $message = "Failed to update package: " . $conn->error;
            $messageType = "danger";
        }
    } elseif ($action === 'delete') {
        $id = trim($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM test_packages WHERE id = ?");
        $stmt->bind_param("s", $id);
        if ($stmt->execute()) {
            $message = "Package deleted successfully.";
            $messageType = "success";
        } else {
            $message = "Failed to delete package: " . $conn->error;
            $messageType = "danger";
        }
    }
}

// Fetch all packages
$packages = [];
$res = $conn->query("SELECT * FROM test_packages ORDER BY priority DESC, created_at DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $packages[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages - <?php echo htmlspecialchars($website_title); ?> Admin</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }

        .main-content {
            margin-left: 16.66667%; /* 2/12 columns */
            padding: 2rem;
            min-height: 100vh;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 5rem;
            }
        }

        /* Stats Badge */
        .stats-badge {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 9999px;
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        /* Table */
        .table-custom {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-custom th {
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .table-custom td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            font-size: 0.9rem;
        }
        .table-custom tr:last-child td {
            border-bottom: none;
        }
        .table-custom tr:hover td {
            background-color: #f8fafc;
        }

        .status-badge { padding: 0.25rem 0.6rem; border-radius: 6px; font-size: 0.75rem; font-weight: 600; }
        .status-active { background-color: #ecfdf5; color: #059669; }
        .status-inactive { background-color: #fef2f2; color: #dc2626; }
        .price-free { color: #16a34a; font-weight: 700; }
        .price-paid { color: #2563eb; font-weight: 700; }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="col-md-10 offset-md-2 main-content">
                
                <div class="d-flex justify-content-between align-items-center mb-5">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a;">Manage Packages</h1>
                        <p class="text-muted mb-0">Create and modify study packages for students</p>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <div class="stats-badge me-3">
                            <i class="fas fa-box text-primary"></i>
                            <span><?php echo count($packages); ?> Packages</span>
                        </div>
                        <button class="btn btn-primary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#packageModal" onclick="openAddModal()">
                            <i class="fas fa-plus me-2"></i>Add New Package
                        </button>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert <?php echo $messageType == 'danger' ? 'alert-danger' : 'alert-success'; ?> py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas <?php echo $messageType == 'danger' ? 'fa-exclamation-circle' : 'fa-check-circle'; ?> fs-4 me-3"></i>
                        <div><?php echo htmlspecialchars($message); ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="content-card p-0 overflow-hidden">
                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>ID / Name</th>
                                    <th>Difficulty</th>
                                    <th>Price</th>
                                    <th>Retakes</th>
                                    <th>Expiry</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th class="text-end px-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($packages)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">No packages found. Click 'Add New Package' to create one.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($packages as $p): ?>
                                        <tr>
                                            <td class="px-4">
                                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($p['name']); ?></div>
                                                <div class="small text-muted font-monospace"><i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($p['id']); ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary text-capitalize fw-normal"><?php echo htmlspecialchars($p['difficulty'] ?? 'standard'); ?></span>
                                            </td>
                                            <td>
                                                <?php if ((int)$p['price'] === 0): ?>
                                                    <span class="price-free">Rp 0 (Free)</span>
                                                <?php else: ?>
                                                    <span class="price-paid">Rp <?php echo number_format($p['price'], 0, ',', '.'); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php $mr = (int)($p['max_retakes'] ?? 0); ?>
                                                <?php if ($mr === 0): ?>
                                                    <span class="text-muted">Unlimited</span>
                                                <?php else: ?>
                                                    <span class="fw-bold"><?php echo $mr; ?>x</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php $ed = (int)($p['expiry_days'] ?? 0); ?>
                                                <?php if ($ed === 0): ?>
                                                    <span class="text-muted">Never</span>
                                                <?php else: ?>
                                                    <span class="fw-bold"><?php echo $ed; ?> hari</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo (int)$p['priority']; ?></td>
                                            <td>
                                                <span class="status-badge <?php echo $p['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>">
                                                    <?php echo strtoupper($p['status']); ?>
                                                </span>
                                            </td>
                                            <td class="text-end px-4">
                                                <a href="manage_package_questions.php?id=<?php echo urlencode($p['id']); ?>" class="btn btn-sm btn-outline-success me-2 rounded-2" title="Manage Questions">
                                                    <i class="fas fa-list-ol"></i> Manage Questions
                                                </a>
                                                <button class="btn btn-sm btn-outline-primary me-2 rounded-2" 
                                                        onclick='openEditModal(<?php echo json_encode($p); ?>)'
                                                        title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger rounded-2" 
                                                        onclick="confirmDelete('<?php echo htmlspecialchars($p['id']); ?>', '<?php echo htmlspecialchars(addslashes($p['name'])); ?>')"
                                                        title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal fade" id="packageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="packageForm">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Add New Package</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Package ID</label>
                                <input type="text" class="form-control" name="id" id="pkgId" required pattern="[a-zA-Z0-9_-]+" title="Alphanumeric, dashes, and underscores only.">
                                <div class="form-text">Unique identifier (e.g., sim-2). Cannot be changed later.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Package Name</label>
                                <input type="text" class="form-control" name="name" id="pkgName" required>
                            </div>
                            
                            <div class="col-12">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea class="form-control" name="description" id="pkgDesc" rows="3" required></textarea>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Price (Rp)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control" name="price" id="pkgPrice" value="0" min="0" required>
                                </div>
                                <div class="form-text">Set to 0 for free packages.</div>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select class="form-select" name="status" id="pkgStatus" required>
                                    <option value="active">Active (Visible)</option>
                                    <option value="inactive">Inactive (Hidden)</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Difficulty</label>
                                <select class="form-select" name="difficulty" id="pkgDiff" required>
                                    <option value="standard">Standard</option>
                                    <option value="advanced">Advanced</option>
                                    <option value="beginner">Beginner</option>
                                </select>
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Priority</label>
                                <input type="number" class="form-control" name="priority" id="pkgPriority" value="0">
                                <div class="form-text">Higher number = shows first</div>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tags</label>
                                <input type="text" class="form-control" name="tags" id="pkgTags" placeholder="e.g. listening,full">
                                <div class="form-text">Comma separated</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Max Retakes</label>
                                <input type="number" class="form-control" name="max_retakes" id="pkgMaxRetakes" value="0" min="0">
                                <div class="form-text">0 = unlimited retakes</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Expiry (hari setelah beli)</label>
                                <input type="number" class="form-control" name="expiry_days" id="pkgExpiryDays" value="0" min="0">
                                <div class="form-text">0 = never expires</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Package</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Form (Hidden) -->
    <form method="POST" id="deleteForm" class="d-none">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const packageModal = new bootstrap.Modal(document.getElementById('packageModal'));
        const form = document.getElementById('packageForm');
        
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add New Package';
            document.getElementById('formAction').value = 'add';
            document.getElementById('pkgId').readOnly = false;
            form.reset();
            document.getElementById('pkgStatus').value = 'active';
            document.getElementById('pkgDiff').value = 'standard';
            document.getElementById('pkgPrice').value = '0';
            document.getElementById('pkgPriority').value = '0';
            document.getElementById('pkgMaxRetakes').value = '0';
            document.getElementById('pkgExpiryDays').value = '0';
        }

        function openEditModal(pkg) {
            document.getElementById('modalTitle').textContent = 'Edit Package';
            document.getElementById('formAction').value = 'edit';
            
            document.getElementById('pkgId').value = pkg.id;
            document.getElementById('pkgId').readOnly = true; // Cannot change ID
            
            document.getElementById('pkgName').value = pkg.name;
            document.getElementById('pkgDesc').value = pkg.description;
            document.getElementById('pkgPrice').value = pkg.price;
            document.getElementById('pkgStatus').value = pkg.status;
            document.getElementById('pkgDiff').value = pkg.difficulty;
            document.getElementById('pkgPriority').value = pkg.priority;
            document.getElementById('pkgTags').value = pkg.tags;
            document.getElementById('pkgMaxRetakes').value = pkg.max_retakes || 0;
            document.getElementById('pkgExpiryDays').value = pkg.expiry_days || 0;
            
            packageModal.show();
        }

        function confirmDelete(id, name) {
            if (confirm(`Are you sure you want to delete package "${name}"?\nThis cannot be undone and may break test history for students who took this package.`)) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>
