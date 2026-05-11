<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Get website settings
$website_title = getWebsiteTitle();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

// Ensure status column exists (safe for both MySQL and MariaDB)
try {
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS status ENUM('active','blocked') NOT NULL DEFAULT 'active'");
} catch (Exception $e) {
    // Fallback: check column existence first (for MySQL which may not support IF NOT EXISTS)
    $colCheck = $conn->query("SHOW COLUMNS FROM users LIKE 'status'");
    if ($colCheck && $colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN status ENUM('active','blocked') NOT NULL DEFAULT 'active'");
    }
}

// Handle block/unblock
if (isset($_GET['block'])) {
    $blockId = (int)$_GET['block'];
    if ($blockId == $_SESSION['user_id']) {
        $error = "You cannot block your own account!";
    } else {
        $stmt = $conn->prepare("UPDATE users SET status = 'blocked' WHERE id_user = ? AND role != 'admin'");
        $stmt->bind_param("i", $blockId);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            $success = "User blocked successfully.";
        } else {
            $error = "Cannot block this user (admin or already blocked).";
        }
    }
}

if (isset($_GET['unblock'])) {
    $unblockId = (int)$_GET['unblock'];
    $stmt = $conn->prepare("UPDATE users SET status = 'active' WHERE id_user = ?");
    $stmt->bind_param("i", $unblockId);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $success = "User unblocked successfully.";
    } else {
        $error = "Failed to unblock user.";
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] == 'add_user') {
            $username = trim($_POST['username']);
            $password = $_POST['password'];
            $full_name = trim($_POST['full_name']);
            $role = $_POST['role'];

            // Check if username already exists
            $check_stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ?");
            $check_stmt->bind_param("s", $username);
            $check_stmt->execute();

            if ($check_stmt->get_result()->num_rows > 0) {
                $error = "Username already exists!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $username, $hashed_password, $full_name, $role);

                if ($stmt->execute()) {
                    $success = "User added successfully!";
                } else {
                    $error = "Failed to add user: " . $conn->error;
                }
            }
        } elseif ($_POST['action'] == 'edit_user') {
            $id = $_POST['id'];
            $username = trim($_POST['username']);
            $full_name = trim($_POST['full_name']);
            $role = $_POST['role'];

            // Check if username already exists (excluding current user)
            $check_stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ? AND id_user != ?");
            $check_stmt->bind_param("si", $username, $id);
            $check_stmt->execute();

            if ($check_stmt->get_result()->num_rows > 0) {
                $error = "Username already exists!";
            } else {
                // Update password if provided
                if (!empty($_POST['password'])) {
                    $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, full_name = ?, role = ? WHERE id_user = ?");
                    $stmt->bind_param("ssssi", $username, $hashed_password, $full_name, $role, $id);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, full_name = ?, role = ? WHERE id_user = ?");
                    $stmt->bind_param("sssi", $username, $full_name, $role, $id);
                }

                if ($stmt->execute()) {
                    $success = "User updated successfully!";
                } else {
                    $error = "Failed to update user: " . $conn->error;
                }
            }
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    // Don't allow deleting current admin
    if ($id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        // Delete related data first
        $conn->query("DELETE FROM jawaban_user WHERE id_user = $id");
        $conn->query("DELETE FROM test_results WHERE id_user = $id");

        // Delete user
        if ($conn->query("DELETE FROM users WHERE id_user = $id")) {
            $success = "User deleted successfully!";
        } else {
            $error = "Failed to delete user: " . $conn->error;
        }
    }
}

// Get data for editing
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $edit_stmt = $conn->prepare("SELECT *, id_user as id FROM users WHERE id_user = ?");
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_user = $edit_stmt->get_result()->fetch_assoc();
}

// Pagination and filtering
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_role = isset($_GET['filter_role']) ? $_GET['filter_role'] : '';
$filter_status = isset($_GET['filter_status']) ? $_GET['filter_status'] : '';

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(full_name LIKE ? OR username LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term]);
    $param_types .= 'ss';
}

if (!empty($filter_role)) {
    $where_conditions[] = "u.role = ?";
    $params[] = $filter_role;
    $param_types .= 's';
}

if (!empty($filter_status)) {
    $where_conditions[] = "u.status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_query = "SELECT COUNT(*) as total FROM users $where_clause";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_users = $count_stmt->get_result()->fetch_assoc()['total'];
} else {
    $total_users = $conn->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_users / $per_page);

// Get users with test statistics
$users_query = "
    SELECT u.id_user as id, u.*, 
           COUNT(DISTINCT tr.id) as test_count,
           AVG(tr.total_score) as avg_score,
           MAX(tr.total_score) as best_score,
           MAX(tr.completed_at) as last_test
    FROM users u 
    LEFT JOIN test_results tr ON u.id_user = tr.id_user 
    $where_clause
    GROUP BY u.id_user 
    ORDER BY u.created_at DESC 
    LIMIT $per_page OFFSET $offset
";

if (!empty($params)) {
    $users_stmt = $conn->prepare($users_query);
    $users_stmt->bind_param($param_types, ...$params);
    $users_stmt->execute();
    $users = $users_stmt->get_result();
} else {
    $users = $conn->query($users_query);
}

// Get statistics
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as students,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked,
        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as new_users_30d
    FROM users
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo htmlspecialchars($website_title); ?></title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="../includes/tg-theme.css" rel="stylesheet">
    <?php include __DIR__ . "/../includes/theme_loader.php"; ?>
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Inter', sans-serif;
        }

        .main-content {
            margin-left: 16.66667%;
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

        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }
        .stat-card .stat-value {
            font-size: 1.8rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        .stat-card .stat-label {
            font-size: 0.78rem;
            color: #94a3b8;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .table-custom td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            color: #334155;
            font-size: 0.85rem;
        }
        .table-custom tr:last-child td {
            border-bottom: none;
        }
        .table-custom tr:hover td {
            background-color: #f8fafc;
        }

        /* Role badge */
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .role-badge.admin {
            background: #fef3c7;
            color: #92400e;
        }
        .role-badge.student {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Test stats */
        .test-stats {
            font-size: 0.78rem;
            line-height: 1.6;
        }
        .test-stats .label {
            font-weight: 700;
            color: #64748b;
            min-width: 35px;
            display: inline-block;
        }

        /* Action buttons */
        .btn-icon {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            transition: all 0.2s;
            color: #64748b;
            background: #f1f5f9;
            border: none;
            font-size: 0.8rem;
            text-decoration: none;
        }
        .btn-icon:hover {
            color: white;
            background: #2563eb;
        }
        .btn-icon.delete:hover {
            background: #ef4444;
        }

        .current-user-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.2rem 0.5rem;
            border-radius: 6px;
            background: #f0fdf4;
            color: #16a34a;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .user-blocked-row td {
            background-color: #fff5f5;
        }

        /* Pagination */
        .pagination .page-link {
            border: 1px solid #e2e8f0;
            color: #475569;
            font-weight: 500;
            font-size: 0.85rem;
            border-radius: 8px !important;
            margin: 0 2px;
            padding: 0.4rem 0.75rem;
        }
        .pagination .page-item.active .page-link {
            background: #0f172a;
            border-color: #0f172a;
            color: white;
        }
        .pagination .page-link:hover {
            background: #f1f5f9;
        }

        /* Filter form */
        .filter-form .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* Edit form */
        .edit-card {
            background: white;
            border-radius: 16px;
            border: 2px solid #f59e0b;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="col-md-10 offset-md-2 main-content">

                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="fw-bold mb-1" style="color: #0f172a; font-size: 1.6rem;">Manage Users</h1>
                        <p class="text-muted mb-0" style="font-size: 0.9rem;">Create, edit, and manage user accounts</p>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <span class="badge rounded-pill" style="background: #f1f5f9; color: #475569; font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-users me-1"></i><?php echo $stats['total_users']; ?> Total
                        </span>
                        <span class="badge rounded-pill" style="background: #dbeafe; color: #1e40af; font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-user-graduate me-1"></i><?php echo $stats['students']; ?> Students
                        </span>
                        <span class="badge rounded-pill" style="background: #fef3c7; color: #92400e; font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-user-shield me-1"></i><?php echo $stats['admins']; ?> Admins
                        </span>
                        <?php if ($stats['blocked'] > 0): ?>
                        <span class="badge rounded-pill" style="background: #fee2e2; color: #dc2626; font-size: 0.8rem; padding: 0.5rem 1rem;">
                            <i class="fas fa-ban me-1"></i><?php echo $stats['blocked']; ?> Blocked
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-check-circle fs-4 me-3"></i>
                        <div><?php echo $success; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger py-3 rounded-3 border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
                        <i class="fas fa-exclamation-triangle fs-4 me-3"></i>
                        <div><?php echo $error; ?></div>
                        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistics -->
                <div class="row g-3 mb-4">
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #eff6ff; color: #2563eb;">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                            <div class="stat-label">Total Users</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #dbeafe; color: #1e40af;">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['students']; ?></div>
                            <div class="stat-label">Students</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #fef3c7; color: #d97706;">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['admins']; ?></div>
                            <div class="stat-label">Admins</div>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="stat-card">
                            <div class="stat-icon" style="background: #dcfce7; color: #16a34a;">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="stat-value"><?php echo $stats['new_users_30d']; ?></div>
                            <div class="stat-label">New (30 days)</div>
                        </div>
                    </div>
                </div>

                <!-- Edit User Form -->
                <?php if ($edit_user): ?>
                    <div class="edit-card">
                        <div class="section-title" style="border-bottom-color: #fef3c7;">
                            <i class="fas fa-edit" style="color: #d97706;"></i>
                            Edit User — <?php echo htmlspecialchars($edit_user['full_name']); ?>
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="edit_user">
                            <input type="hidden" name="id" value="<?php echo $edit_user['id']; ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Username</label>
                                    <input type="text" name="username" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_user['username']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Full Name</label>
                                    <input type="text" name="full_name" class="form-control"
                                        value="<?php echo htmlspecialchars($edit_user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Password <span class="text-muted fw-normal">(leave empty to keep current)</span></label>
                                    <input type="password" name="password" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-muted">Role</label>
                                    <select name="role" class="form-select" required>
                                        <option value="student" <?php echo $edit_user['role'] == 'student' ? 'selected' : ''; ?>>Student</option>
                                        <option value="admin" <?php echo $edit_user['role'] == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mt-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary rounded-pill px-4">
                                    <i class="fas fa-save me-2"></i>Update User
                                </button>
                                <a href="users.php" class="btn btn-outline-secondary rounded-pill px-4">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Add New User -->
                <?php if (!$edit_user): ?>
                    <div class="content-card">
                        <div class="section-title">
                            <i class="fas fa-user-plus text-success"></i>
                            Add New User
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="add_user">
                            <div class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted">Username</label>
                                    <input type="text" name="username" class="form-control" placeholder="Enter username" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="Enter full name" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted">Password</label>
                                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-bold text-muted">Role</label>
                                    <div class="d-flex gap-2">
                                        <select name="role" class="form-select" required>
                                            <option value="">Select</option>
                                            <option value="student">Student</option>
                                            <option value="admin">Admin</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary rounded-pill px-3 flex-shrink-0">
                                            <i class="fas fa-plus me-1"></i>Add
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Filter and Search -->
                <div class="content-card">
                    <div class="section-title">
                        <i class="fas fa-filter text-info"></i>
                        Filter & Search
                    </div>
                    <form method="GET" class="row g-3 filter-form">
                        <div class="col-md-3">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control"
                                value="<?php echo htmlspecialchars($search); ?>"
                                placeholder="Name or username...">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Role</label>
                            <select name="filter_role" class="form-select">
                                <option value="">All Roles</option>
                                <option value="student" <?php echo $filter_role == 'student' ? 'selected' : ''; ?>>Students</option>
                                <option value="admin" <?php echo $filter_role == 'admin' ? 'selected' : ''; ?>>Admins</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Status</label>
                            <select name="filter_status" class="form-select">
                                <option value="">All</option>
                                <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="blocked" <?php echo $filter_status == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-primary rounded-pill px-3">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                                <a href="users.php" class="btn btn-outline-secondary rounded-pill px-3">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Users Table -->
                <div class="content-card p-0 overflow-hidden">
                    <div class="px-4 py-3 d-flex justify-content-between align-items-center border-bottom">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="fas fa-list me-2 text-muted"></i>Users
                        </h6>
                        <span class="text-muted small">
                            Showing <?php echo $users->num_rows; ?> of <?php echo $total_users; ?> users
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Test Stats</th>
                                    <th>Last Activity</th>
                                    <th>Joined</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = $users->fetch_assoc()): 
                                    $userStatus = $user['status'] ?? 'active';
                                ?>
                                    <tr class="<?php echo $userStatus == 'blocked' ? 'user-blocked-row' : ''; ?>">
                                        <td>
                                            <div class="fw-semibold text-dark"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;">@<?php echo htmlspecialchars($user['username']); ?></div>
                                        </td>
                                    <td>
                                        <span class="role-badge <?php echo $user['role']; ?>">
                                            <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'shield-alt' : 'user-graduate'; ?>"></i>
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php $userStatus = $user['status'] ?? 'active'; ?>
                                        <span class="role-badge" style="<?php echo $userStatus == 'blocked' ? 'background:#fee2e2;color:#dc2626;' : 'background:#dcfce7;color:#16a34a;'; ?>">
                                            <i class="fas fa-<?php echo $userStatus == 'blocked' ? 'ban' : 'check-circle'; ?>"></i>
                                            <?php echo $userStatus == 'blocked' ? 'Blocked' : 'Active'; ?>
                                        </span>
                                    </td>
                                        <td>
                                            <?php if ($user['test_count'] > 0): ?>
                                                <div class="test-stats">
                                                    <span class="label">Tests</span> <?php echo $user['test_count']; ?><br>
                                                    <span class="label">Avg</span> <?php echo round($user['avg_score']); ?><br>
                                                    <span class="label">Best</span> <?php echo $user['best_score']; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 0.78rem;">No tests taken</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['last_test']): ?>
                                                <div class="fw-medium" style="font-size: 0.82rem;"><?php echo date('M j, Y', strtotime($user['last_test'])); ?></div>
                                                <div class="text-muted" style="font-size: 0.72rem;"><?php echo date('g:i A', strtotime($user['last_test'])); ?></div>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size: 0.78rem;">Never</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-medium" style="font-size: 0.82rem;"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-flex gap-1 justify-content-end align-items-center">
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <?php if (($user['status'] ?? 'active') == 'blocked'): ?>
                                                        <a href="?unblock=<?php echo $user['id']; ?>" class="btn-icon"
                                                            style="color:#16a34a;" title="Unblock">
                                                            <i class="fas fa-unlock"></i>
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="?block=<?php echo $user['id']; ?>" class="btn-icon"
                                                            style="color:#dc2626;" title="Block"
                                                            onclick="return confirm('Block user @<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>? Mereka tidak akan bisa login.')">
                                                            <i class="fas fa-ban"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <a href="?edit=<?php echo $user['id']; ?>" class="btn-icon" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <a href="?delete=<?php echo $user['id']; ?>" class="btn-icon delete"
                                                        onclick="return confirm('Delete this user and all their data?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="current-user-badge">You</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                                <?php if ($users->num_rows === 0): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <div class="text-muted">
                                                <i class="fas fa-users fa-2x mb-3 d-block" style="color: #cbd5e1;"></i>
                                                <p class="mb-0 fw-medium">No users found</p>
                                                <p class="small mb-0">Try adjusting your search or filters</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="px-4 py-3 border-top d-flex justify-content-center">
                            <nav aria-label="Users pagination">
                                <ul class="pagination mb-0">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link"
                                                href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&filter_role=<?php echo $filter_role; ?>&filter_status=<?php echo $filter_status; ?>">
                                                <i class="fas fa-chevron-left"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link"
                                                href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter_role=<?php echo $filter_role; ?>&filter_status=<?php echo $filter_status; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link"
                                                href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&filter_role=<?php echo $filter_role; ?>&filter_status=<?php echo $filter_status; ?>">
                                                <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>