<?php
/**
 * Bulk Question & File Manager
 * 
 * Comprehensive admin interface for managing questions and files in bulk
 * with safety features including soft delete, backup, and activity logging.
 * 
 * @author System
 * @version 1.0.0
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/includes/admin_config.php';
require_once __DIR__ . '/../includes/settings.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$websiteTitle = getWebsiteTitle();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Manager - <?= htmlspecialchars($websiteTitle) ?> Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --maroon-primary: #800000;
            --maroon-dark: #5c0000;
            --maroon-light: #a33333;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-dark));
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            padding-top: 20px;
            z-index: 1000;
        }
        
        .sidebar a {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            display: block;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .card {
            border: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-radius: 10px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-light));
            color: white;
            border-radius: 10px;
            padding: 20px;
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card h3 {
            font-size: 2.5rem;
            margin-bottom: 5px;
        }
        
        .stat-card.structure { background: linear-gradient(135deg, #2563eb, #1d4ed8); }
        .stat-card.reading { background: linear-gradient(135deg, #059669, #047857); }
        .stat-card.listening { background: linear-gradient(135deg, #7c3aed, #6d28d9); }
        .stat-card.trash { background: linear-gradient(135deg, #dc2626, #b91c1c); }
        .stat-card.files { background: linear-gradient(135deg, #ea580c, #c2410c); }
        
        .nav-tabs .nav-link {
            color: var(--maroon-primary);
            border: none;
            padding: 12px 20px;
        }
        
        .nav-tabs .nav-link.active {
            background: var(--maroon-primary);
            color: white;
            border-radius: 8px 8px 0 0;
        }
        
        .question-row:hover {
            background-color: #f8f9fa;
        }
        
        .question-text {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .badge-difficulty {
            font-size: 0.7rem;
        }
        
        .progress-bar-custom {
            background: linear-gradient(135deg, var(--maroon-primary), var(--maroon-light));
        }
        
        .btn-maroon {
            background: var(--maroon-primary);
            color: white;
            border: none;
        }
        
        .btn-maroon:hover {
            background: var(--maroon-dark);
            color: white;
        }
        
        .btn-outline-maroon {
            color: var(--maroon-primary);
            border: 1px solid var(--maroon-primary);
        }
        
        .btn-outline-maroon:hover {
            background: var(--maroon-primary);
            color: white;
        }
        
        .modal-header {
            background: var(--maroon-primary);
            color: white;
        }
        
        .modal-header .btn-close {
            filter: invert(1);
        }
        
        .table-responsive {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .checkbox-cell {
            width: 40px;
        }
        
        .action-cell {
            width: 120px;
        }
        
        .log-timestamp {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .file-size {
            font-family: monospace;
        }
        
        #loadingOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div id="loadingOverlay">
        <div class="spinner-container">
            <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p id="loadingMessage">Processing...</p>
            <div class="progress" style="width: 200px;">
                <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated progress-bar-custom" style="width: 0%"></div>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar">
        <div class="text-center mb-4">
            <h4 class="text-white">TOEFL ITP Admin</h4>
            <small class="text-white-50">Bulk Manager</small>
        </div>
        <a href="index.php"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
        <a href="manage_structure.php"><i class="bi bi-list-check me-2"></i> Structure</a>
        <a href="manage_reading.php"><i class="bi bi-book-half me-2"></i> Reading</a>
        <a href="manage_listening.php"><i class="bi bi-headphones me-2"></i> Listening</a>
        <a href="bulk_question_import.php"><i class="bi bi-file-earmark-text me-2"></i> Bulk Import</a>
        <a href="bulk_manager.php" class="active"><i class="bi bi-database-gear me-2"></i> Bulk Manager</a>
        <a href="ai_generator_itp.php"><i class="bi bi-robot me-2"></i> AI Generator</a>
        <a href="test_results.php"><i class="bi bi-graph-up me-2"></i> Test Results</a>
        <a href="users.php"><i class="bi bi-people me-2"></i> Users</a>
        <a href="settings.php"><i class="bi bi-gear me-2"></i> Settings</a>
        <a href="logout.php"><i class="bi bi-box-arrow-left me-2"></i> Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-database-gear me-2"></i>Bulk Question & File Manager</h2>
            <div>
                <button class="btn btn-outline-maroon" onclick="refreshStats()">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
            </div>
        </div>

        <!-- Statistics Dashboard -->
        <div id="statsSection" class="row mb-4">
            <div class="col-md-2 mb-3">
                <div class="stat-card">
                    <h3 id="statTotal">-</h3>
                    <p class="mb-0">Total Questions</p>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card structure">
                    <h3 id="statStructure">-</h3>
                    <p class="mb-0">Structure</p>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card reading">
                    <h3 id="statReading">-</h3>
                    <p class="mb-0">Reading</p>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card listening">
                    <h3 id="statListening">-</h3>
                    <p class="mb-0">Listening</p>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card trash">
                    <h3 id="statTrash">-</h3>
                    <p class="mb-0">In Trash</p>
                </div>
            </div>
            <div class="col-md-2 mb-3">
                <div class="stat-card files">
                    <h3 id="statOrphaned">-</h3>
                    <p class="mb-0">Orphaned Files</p>
                </div>
            </div>
        </div>

        <!-- Main Tabs -->
        <ul class="nav nav-tabs mb-3" id="mainTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="questions-tab" data-bs-toggle="tab" data-bs-target="#questions" type="button">
                    <i class="bi bi-list-check me-1"></i> Questions
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="trash-tab" data-bs-toggle="tab" data-bs-target="#trash" type="button">
                    <i class="bi bi-trash me-1"></i> Trash
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="files-tab" data-bs-toggle="tab" data-bs-target="#files" type="button">
                    <i class="bi bi-folder me-1"></i> Files
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="backups-tab" data-bs-toggle="tab" data-bs-target="#backups" type="button">
                    <i class="bi bi-archive me-1"></i> Backups
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs" type="button">
                    <i class="bi bi-clock-history me-1"></i> Activity Log
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="mainTabsContent">
            <!-- Questions Tab -->
            <div class="tab-pane fade show active" id="questions" role="tabpanel">
                <div class="card p-3">
                    <!-- Filter Panel -->
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label class="form-label">Section</label>
                            <select id="filterSection" class="form-select">
                                <option value="">All Sections</option>
                                <option value="structure">Structure</option>
                                <option value="reading">Reading</option>
                                <option value="listening">Listening</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Difficulty</label>
                            <select id="filterDifficulty" class="form-select">
                                <option value="">All Levels</option>
                                <option value="easy">Easy</option>
                                <option value="medium">Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date From</label>
                            <input type="date" id="filterDateStart" class="form-control">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date To</label>
                            <input type="date" id="filterDateEnd" class="form-control">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <button class="btn btn-maroon" onclick="loadQuestions()">
                                <i class="bi bi-search me-1"></i> Apply Filter
                            </button>
                            <button class="btn btn-outline-secondary" onclick="clearFilters()">
                                <i class="bi bi-x-circle me-1"></i> Clear
                            </button>
                        </div>
                        <div class="col-md-6 text-end">
                            <span id="selectedCount" class="badge bg-secondary me-2">0 selected</span>
                        </div>
                    </div>

                    <!-- Bulk Actions -->
                    <div id="bulkActions" class="alert alert-info d-none mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-info-circle me-1"></i> <span id="selectedCountText">0</span> questions selected</span>
                            <div>
                                <button class="btn btn-warning btn-sm me-1" onclick="showSoftDeleteModal()">
                                    <i class="bi bi-trash me-1"></i> Move to Trash
                                </button>
                                <button class="btn btn-danger btn-sm me-1" onclick="showPermanentDeleteModal()">
                                    <i class="bi bi-x-octagon me-1"></i> Delete Permanently
                                </button>
                                <button class="btn btn-info btn-sm me-1" onclick="exportSelected()">
                                    <i class="bi bi-download me-1"></i> Export
                                </button>
                                <button class="btn btn-secondary btn-sm" onclick="createBackupSelected()">
                                    <i class="bi bi-archive me-1"></i> Backup
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Questions Table -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th class="checkbox-cell">
                                        <input type="checkbox" id="selectAll" class="form-check-input" onchange="toggleSelectAll()">
                                    </th>
                                    <th>ID</th>
                                    <th>Section</th>
                                    <th>Question</th>
                                    <th>Answer</th>
                                    <th>Difficulty</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="questionsTable">
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <nav id="questionsPagination" class="d-flex justify-content-between align-items-center">
                        <div>
                            <span id="questionsPageInfo">Showing 0-0 of 0</span>
                        </div>
                        <ul class="pagination mb-0">
                            <li class="page-item" id="prevPage">
                                <a class="page-link" href="#" onclick="changePage(-1)">Previous</a>
                            </li>
                            <li class="page-item" id="nextPage">
                                <a class="page-link" href="#" onclick="changePage(1)">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>

            <!-- Trash Tab -->
            <div class="tab-pane fade" id="trash" role="tabpanel">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="bi bi-trash me-2"></i>Trash Items</h5>
                        <div>
                            <select id="trashFilterSection" class="form-select form-select-sm d-inline-block" style="width: auto;" onchange="loadTrash()">
                                <option value="">All Sections</option>
                                <option value="structure">Structure</option>
                                <option value="reading">Reading</option>
                                <option value="listening">Listening</option>
                            </select>
                            <button class="btn btn-outline-danger btn-sm ms-2" onclick="emptyTrash()">
                                <i class="bi bi-trash3 me-1"></i> Empty Trash
                            </button>
                        </div>
                    </div>

                    <div id="trashActions" class="alert alert-warning d-none mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-exclamation-triangle me-1"></i> <span id="trashSelectedCount">0</span> items selected</span>
                            <div>
                                <button class="btn btn-success btn-sm me-1" onclick="restoreSelected()">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> Restore Selected
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deletePermanentlyFromTrash()">
                                    <i class="bi bi-x-octagon me-1"></i> Delete Permanently
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th class="checkbox-cell">
                                        <input type="checkbox" id="selectAllTrash" class="form-check-input" onchange="toggleSelectAllTrash()">
                                    </th>
                                    <th>ID</th>
                                    <th>Section</th>
                                    <th>Question Preview</th>
                                    <th>Deleted At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="trashTable">
                                <tr>
                                    <td colspan="6" class="text-center py-4">Click on Trash tab to load items</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Files Tab -->
            <div class="tab-pane fade" id="files" role="tabpanel">
                <div class="card p-3">
                    <h5 class="mb-3"><i class="bi bi-folder me-2"></i>File Statistics</h5>
                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="bi bi-file-earmark-music me-1"></i> Audio Files</h6>
                                    <p class="mb-1">Total: <strong id="audioTotal">-</strong></p>
                                    <p class="mb-1">Size: <strong id="audioSize">-</strong></p>
                                    <p class="mb-0 text-danger">Orphaned: <strong id="audioOrphaned">-</strong></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3"><i class="bi bi-broom me-2"></i>Orphaned Files</h5>
                    <p class="text-muted">These files are not referenced in the database and can be safely removed.</p>
                    
                    <div id="orphanedFilesList" class="mb-3">
                        <p class="text-center py-3">Click on Files tab to scan for orphaned files</p>
                    </div>

                    <button class="btn btn-warning" onclick="cleanupOrphanedFiles()">
                        <i class="bi bi-broom me-1"></i> Clean Up Orphaned Files
                    </button>
                </div>
            </div>

            <!-- Backups Tab -->
            <div class="tab-pane fade" id="backups" role="tabpanel">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="bi bi-archive me-2"></i>Backup History</h5>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Section</th>
                                    <th>Questions</th>
                                    <th>Size</th>
                                    <th>Created</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="backupsTable">
                                <tr>
                                    <td colspan="8" class="text-center py-4">Click on Backups tab to load</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Activity Log Tab -->
            <div class="tab-pane fade" id="logs" role="tabpanel">
                <div class="card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5><i class="bi bi-clock-history me-2"></i>Activity Log</h5>
                        <select id="logFilterType" class="form-select form-select-sm" style="width: auto;" onchange="loadLogs()">
                            <option value="">All Operations</option>
                            <option value="soft_delete">Soft Delete</option>
                            <option value="permanent_delete">Permanent Delete</option>
                            <option value="restore">Restore</option>
                            <option value="backup">Backup</option>
                            <option value="cleanup">Cleanup</option>
                            <option value="export">Export</option>
                        </select>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Operation</th>
                                    <th>Section</th>
                                    <th>Count</th>
                                    <th>Performed By</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Details</th>
                                </tr>
                            </thead>
                            <tbody id="logsTable">
                                <tr>
                                    <td colspan="8" class="text-center py-4">Click on Activity Log tab to load</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Soft Delete Confirmation Modal -->
    <div class="modal fade" id="softDeleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-trash me-2"></i>Move to Trash</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to move <strong id="softDeleteCount">0</strong> question(s) to trash?</p>
                    <p class="text-muted small">Questions in trash can be restored within 30 days.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-warning" onclick="confirmSoftDelete()">
                        <i class="bi bi-trash me-1"></i> Move to Trash
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Permanent Delete Confirmation Modal -->
    <div class="modal fade" id="permanentDeleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Permanent Delete</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <strong>Warning!</strong> This action cannot be undone.
                    </div>
                    <p>Are you sure you want to permanently delete <strong id="permanentDeleteCount">0</strong> question(s)?</p>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="createBackupBeforeDelete" checked>
                        <label class="form-check-label" for="createBackupBeforeDelete">
                            Create backup before deletion (recommended)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="confirmPermanentDelete()">
                        <i class="bi bi-x-octagon me-1"></i> Delete Permanently
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Result Modal -->
    <div class="modal fade" id="resultModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" id="resultModalHeader">
                    <h5 class="modal-title" id="resultModalTitle">Operation Result</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="resultModalBody">
                    <!-- Result content will be inserted here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global state
        let currentPage = 1;
        const perPage = 50;
        let totalQuestions = 0;
        let selectedQuestions = new Set();
        let selectedTrash = new Set();

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            refreshStats();
            loadQuestions();

            // Tab change handlers
            document.getElementById('trash-tab').addEventListener('shown.bs.tab', loadTrash);
            document.getElementById('files-tab').addEventListener('shown.bs.tab', loadFileStats);
            document.getElementById('backups-tab').addEventListener('shown.bs.tab', loadBackups);
            document.getElementById('logs-tab').addEventListener('shown.bs.tab', loadLogs);
        });

        // Show loading overlay
        function showLoading(message = 'Processing...') {
            document.getElementById('loadingMessage').textContent = message;
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        // Hide loading overlay
        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        // Update progress bar
        function updateProgress(percent) {
            document.getElementById('progressBar').style.width = percent + '%';
        }

        // AJAX helper
        async function ajax(action, data = {}, method = 'POST') {
            const url = 'ajax_bulk_manager.php?action=' + action;
            const options = {
                method: method,
                headers: {}
            };

            if (method === 'POST') {
                const formData = new FormData();
                formData.append('action', action);
                for (const key in data) {
                    formData.append(key, data[key]);
                }
                options.body = formData;
            }

            const response = await fetch(method === 'GET' ? url + '&' + new URLSearchParams(data) : url, options);
            return await response.json();
        }

        // Refresh statistics
        async function refreshStats() {
            try {
                const result = await ajax('get_stats', {}, 'GET');
                if (result.success) {
                    const stats = result.stats;
                    document.getElementById('statTotal').textContent = stats.total;
                    document.getElementById('statStructure').textContent = stats.sections.structure?.total || 0;
                    document.getElementById('statReading').textContent = stats.sections.reading?.total || 0;
                    document.getElementById('statListening').textContent = stats.sections.listening?.total || 0;
                    document.getElementById('statTrash').textContent = stats.trash;
                    document.getElementById('statOrphaned').textContent = stats.files?.audio?.orphaned || 0;
                }
            } catch (error) {
                console.error('Error loading stats:', error);
            }
        }

        // Load questions
        async function loadQuestions() {
            showLoading('Loading questions...');
            
            const section = document.getElementById('filterSection').value;
            const difficulty = document.getElementById('filterDifficulty').value;
            const dateStart = document.getElementById('filterDateStart').value;
            const dateEnd = document.getElementById('filterDateEnd').value;

            try {
                // Get total count first
                const countResult = await ajax('get_total_count', {
                    section: section,
                    difficulty: difficulty
                }, 'GET');

                if (countResult.success) {
                    totalQuestions = countResult.count;
                }

                // Get questions
                const result = await ajax('get_questions', {
                    section: section,
                    difficulty: difficulty,
                    date_start: dateStart,
                    date_end: dateEnd,
                    limit: perPage,
                    offset: (currentPage - 1) * perPage
                }, 'GET');

                if (result.success) {
                    renderQuestions(result.questions);
                    updatePagination();
                }
            } catch (error) {
                console.error('Error loading questions:', error);
            } finally {
                hideLoading();
            }
        }

        // Render questions table
        function renderQuestions(questions) {
            const tbody = document.getElementById('questionsTable');
            
            if (questions.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4">No questions found</td></tr>';
                return;
            }

            tbody.innerHTML = questions.map(q => `
                <tr class="question-row" data-id="${q.id_soal}" data-section="${q.section}">
                    <td class="checkbox-cell">
                        <input type="checkbox" class="form-check-input question-checkbox" 
                               value="${q.id_soal}" data-section="${q.section}"
                               onchange="updateSelection()">
                    </td>
                    <td>${q.id_soal}</td>
                    <td>
                        <span class="badge bg-${getSectionBadgeColor(q.section)}">${q.section}</span>
                    </td>
                    <td class="question-text" title="${escapeHtml(q.pertanyaan)}">
                        ${escapeHtml(q.pertanyaan.substring(0, 100))}${q.pertanyaan.length > 100 ? '...' : ''}
                    </td>
                    <td><span class="badge bg-success">${q.jawaban_benar}</span></td>
                    <td>
                        <span class="badge badge-difficulty bg-${getDifficultyBadgeColor(q.difficulty)}">
                            ${q.difficulty || 'medium'}
                        </span>
                    </td>
                    <td class="action-cell">
                        <button class="btn btn-sm btn-outline-warning" onclick="softDeleteSingle(${q.id_soal}, '${q.section}')" title="Move to Trash">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Update pagination
        function updatePagination() {
            const start = (currentPage - 1) * perPage + 1;
            const end = Math.min(currentPage * perPage, totalQuestions);
            document.getElementById('questionsPageInfo').textContent = `Showing ${start}-${end} of ${totalQuestions}`;
            
            document.getElementById('prevPage').classList.toggle('disabled', currentPage === 1);
            document.getElementById('nextPage').classList.toggle('disabled', end >= totalQuestions);
        }

        // Change page
        function changePage(delta) {
            currentPage += delta;
            if (currentPage < 1) currentPage = 1;
            loadQuestions();
        }

        // Clear filters
        function clearFilters() {
            document.getElementById('filterSection').value = '';
            document.getElementById('filterDifficulty').value = '';
            document.getElementById('filterDateStart').value = '';
            document.getElementById('filterDateEnd').value = '';
            currentPage = 1;
            loadQuestions();
        }

        // Toggle select all
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.question-checkbox');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
                if (selectAll.checked) {
                    selectedQuestions.add(cb.value);
                } else {
                    selectedQuestions.delete(cb.value);
                }
            });
            
            updateSelectionUI();
        }

        // Update selection
        function updateSelection() {
            selectedQuestions.clear();
            document.querySelectorAll('.question-checkbox:checked').forEach(cb => {
                selectedQuestions.add(cb.value);
            });
            updateSelectionUI();
        }

        // Update selection UI
        function updateSelectionUI() {
            const count = selectedQuestions.size;
            document.getElementById('selectedCount').textContent = count + ' selected';
            document.getElementById('selectedCountText').textContent = count;
            
            const bulkActions = document.getElementById('bulkActions');
            if (count > 0) {
                bulkActions.classList.remove('d-none');
            } else {
                bulkActions.classList.add('d-none');
            }
        }

        // Show soft delete modal
        function showSoftDeleteModal() {
            document.getElementById('softDeleteCount').textContent = selectedQuestions.size;
            new bootstrap.Modal(document.getElementById('softDeleteModal')).show();
        }

        // Confirm soft delete
        async function confirmSoftDelete() {
            bootstrap.Modal.getInstance(document.getElementById('softDeleteModal')).hide();
            showLoading('Moving to trash...');

            const section = document.getElementById('filterSection').value || 'structure';
            
            try {
                const result = await ajax('soft_delete', {
                    question_ids: JSON.stringify(Array.from(selectedQuestions)),
                    section: section
                });

                showResult(result, 'Move to Trash');
                if (result.success) {
                    selectedQuestions.clear();
                    loadQuestions();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Move to Trash');
            } finally {
                hideLoading();
            }
        }

        // Soft delete single question
        async function softDeleteSingle(id, section) {
            if (!confirm('Move this question to trash?')) return;
            
            showLoading('Moving to trash...');
            
            try {
                const result = await ajax('soft_delete', {
                    question_ids: JSON.stringify([id]),
                    section: section
                });

                showResult(result, 'Move to Trash');
                if (result.success) {
                    loadQuestions();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Move to Trash');
            } finally {
                hideLoading();
            }
        }

        // Show permanent delete modal
        function showPermanentDeleteModal() {
            document.getElementById('permanentDeleteCount').textContent = selectedQuestions.size;
            new bootstrap.Modal(document.getElementById('permanentDeleteModal')).show();
        }

        // Confirm permanent delete
        async function confirmPermanentDelete() {
            bootstrap.Modal.getInstance(document.getElementById('permanentDeleteModal')).hide();
            showLoading('Deleting permanently...');

            const section = document.getElementById('filterSection').value || 'structure';
            const createBackup = document.getElementById('createBackupBeforeDelete').checked;
            
            try {
                const result = await ajax('permanent_delete', {
                    question_ids: JSON.stringify(Array.from(selectedQuestions)),
                    section: section,
                    create_backup: createBackup
                });

                showResult(result, 'Permanent Delete');
                if (result.success) {
                    selectedQuestions.clear();
                    loadQuestions();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Permanent Delete');
            } finally {
                hideLoading();
            }
        }

        // Export selected
        async function exportSelected() {
            showLoading('Exporting questions...');

            const section = document.getElementById('filterSection').value || 'structure';
            
            try {
                const result = await ajax('export', {
                    question_ids: JSON.stringify(Array.from(selectedQuestions)),
                    section: section
                });

                showResult(result, 'Export');
                if (result.success && result.file) {
                    // Trigger download
                    window.location.href = result.file;
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Export');
            } finally {
                hideLoading();
            }
        }

        // Create backup for selected
        async function createBackupSelected() {
            showLoading('Creating backup...');

            const section = document.getElementById('filterSection').value || 'structure';
            
            try {
                const result = await ajax('backup', {
                    question_ids: JSON.stringify(Array.from(selectedQuestions)),
                    section: section
                });

                showResult(result, 'Backup');
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Backup');
            } finally {
                hideLoading();
            }
        }

        // Load trash items
        async function loadTrash() {
            showLoading('Loading trash...');
            
            const section = document.getElementById('trashFilterSection').value;

            try {
                const result = await ajax('get_trash', {
                    section: section,
                    limit: 100,
                    offset: 0
                }, 'GET');

                if (result.success) {
                    renderTrash(result.items);
                }
            } catch (error) {
                console.error('Error loading trash:', error);
            } finally {
                hideLoading();
            }
        }

        // Render trash table
        function renderTrash(items) {
            const tbody = document.getElementById('trashTable');
            
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4">Trash is empty</td></tr>';
                return;
            }

            tbody.innerHTML = items.map(item => {
                const q = item.question_data;
                return `
                    <tr>
                        <td class="checkbox-cell">
                            <input type="checkbox" class="form-check-input trash-checkbox" 
                                   value="${item.id}" onchange="updateTrashSelection()">
                        </td>
                        <td>${item.original_id}</td>
                        <td><span class="badge bg-${getSectionBadgeColor(item.section)}">${item.section}</span></td>
                        <td class="question-text" title="${escapeHtml(q?.pertanyaan || '')}">
                            ${escapeHtml((q?.pertanyaan || '').substring(0, 80))}...
                        </td>
                        <td><small>${formatDate(item.deleted_at)}</small></td>
                        <td>
                            <button class="btn btn-sm btn-outline-success" onclick="restoreSingle(${item.id})" title="Restore">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Toggle select all trash
        function toggleSelectAllTrash() {
            const selectAll = document.getElementById('selectAllTrash');
            const checkboxes = document.querySelectorAll('.trash-checkbox');
            
            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
                if (selectAll.checked) {
                    selectedTrash.add(cb.value);
                } else {
                    selectedTrash.delete(cb.value);
                }
            });
            
            updateTrashSelectionUI();
        }

        // Update trash selection
        function updateTrashSelection() {
            selectedTrash.clear();
            document.querySelectorAll('.trash-checkbox:checked').forEach(cb => {
                selectedTrash.add(cb.value);
            });
            updateTrashSelectionUI();
        }

        // Update trash selection UI
        function updateTrashSelectionUI() {
            const count = selectedTrash.size;
            document.getElementById('trashSelectedCount').textContent = count;
            
            const trashActions = document.getElementById('trashActions');
            if (count > 0) {
                trashActions.classList.remove('d-none');
            } else {
                trashActions.classList.add('d-none');
            }
        }

        // Restore single item
        async function restoreSingle(trashId) {
            if (!confirm('Restore this question?')) return;
            
            showLoading('Restoring...');
            
            try {
                const result = await ajax('restore', {
                    trash_ids: JSON.stringify([trashId])
                });

                showResult(result, 'Restore');
                if (result.success) {
                    loadTrash();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Restore');
            } finally {
                hideLoading();
            }
        }

        // Restore selected
        async function restoreSelected() {
            showLoading('Restoring...');
            
            try {
                const result = await ajax('restore', {
                    trash_ids: JSON.stringify(Array.from(selectedTrash))
                });

                showResult(result, 'Restore');
                if (result.success) {
                    selectedTrash.clear();
                    loadTrash();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Restore');
            } finally {
                hideLoading();
            }
        }

        // Load file stats
        async function loadFileStats() {
            showLoading('Scanning files...');
            
            try {
                const result = await ajax('get_file_stats', {}, 'GET');

                if (result.success) {
                    const stats = result.stats;
                    document.getElementById('audioTotal').textContent = stats.audio?.total || 0;
                    document.getElementById('audioSize').textContent = formatBytes(stats.audio?.size || 0);
                    document.getElementById('audioOrphaned').textContent = stats.audio?.orphaned || 0;
                }
            } catch (error) {
                console.error('Error loading file stats:', error);
            } finally {
                hideLoading();
            }
        }

        // Cleanup orphaned files
        async function cleanupOrphanedFiles() {
            if (!confirm('This will permanently delete orphaned files. Continue?')) return;
            
            showLoading('Cleaning up files...');
            
            try {
                const result = await ajax('cleanup_files', {
                    file_type: 'audio'
                });

                showResult(result, 'File Cleanup');
                if (result.success) {
                    loadFileStats();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'File Cleanup');
            } finally {
                hideLoading();
            }
        }

        // Load backups
        async function loadBackups() {
            showLoading('Loading backups...');
            
            try {
                const result = await ajax('get_backups', { limit: 50, offset: 0 }, 'GET');

                if (result.success) {
                    renderBackups(result.backups);
                }
            } catch (error) {
                console.error('Error loading backups:', error);
            } finally {
                hideLoading();
            }
        }

        // Render backups table
        function renderBackups(backups) {
            const tbody = document.getElementById('backupsTable');
            
            if (backups.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4">No backups found</td></tr>';
                return;
            }

            tbody.innerHTML = backups.map(b => `
                <tr>
                    <td>${b.id}</td>
                    <td>${escapeHtml(b.backup_name)}</td>
                    <td><span class="badge bg-${getSectionBadgeColor(b.section)}">${b.section}</span></td>
                    <td>${b.question_count}</td>
                    <td class="file-size">${formatBytes(b.file_size)}</td>
                    <td><small>${formatDate(b.created_at)}</small></td>
                    <td>
                        ${b.is_restored ? '<span class="badge bg-success">Restored</span>' : '<span class="badge bg-secondary">Available</span>'}
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-success" onclick="restoreBackup(${b.id})" 
                                ${b.is_restored ? 'disabled' : ''} title="Restore">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Restore from backup
        async function restoreBackup(backupId) {
            if (!confirm('Restore questions from this backup? This may create duplicates.')) return;
            
            showLoading('Restoring from backup...');
            
            try {
                const result = await ajax('restore_backup', {
                    backup_id: backupId
                });

                showResult(result, 'Restore Backup');
                if (result.success) {
                    loadBackups();
                    refreshStats();
                }
            } catch (error) {
                showResult({ success: false, error: error.message }, 'Restore Backup');
            } finally {
                hideLoading();
            }
        }

        // Load logs
        async function loadLogs() {
            showLoading('Loading activity log...');
            
            const operationType = document.getElementById('logFilterType').value;

            try {
                const result = await ajax('get_logs', {
                    limit: 100,
                    offset: 0,
                    operation_type: operationType
                }, 'GET');

                if (result.success) {
                    renderLogs(result.logs);
                }
            } catch (error) {
                console.error('Error loading logs:', error);
            } finally {
                hideLoading();
            }
        }

        // Render logs table
        function renderLogs(logs) {
            const tbody = document.getElementById('logsTable');
            
            if (logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4">No activity logs found</td></tr>';
                return;
            }

            tbody.innerHTML = logs.map(log => `
                <tr>
                    <td>${log.id}</td>
                    <td>
                        <span class="badge bg-${getOperationBadgeColor(log.operation_type)}">
                            ${log.operation_type}
                        </span>
                    </td>
                    <td>${log.section}</td>
                    <td>${log.affected_count}</td>
                    <td>${log.performed_by_name || 'System'}</td>
                    <td><small>${formatDate(log.performed_at)}</small></td>
                    <td>
                        <span class="badge bg-${log.status === 'success' ? 'success' : 'danger'}">${log.status}</span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-outline-info" onclick="showLogDetails(${log.id})" title="View Details">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        // Show result modal
        function showResult(result, operation) {
            const modal = document.getElementById('resultModal');
            const header = document.getElementById('resultModalHeader');
            const title = document.getElementById('resultModalTitle');
            const body = document.getElementById('resultModalBody');

            if (result.success) {
                header.className = 'modal-header bg-success text-white';
                title.innerHTML = '<i class="bi bi-check-circle me-2"></i>' + operation + ' Successful';
                body.innerHTML = `
                    <div class="alert alert-success">
                        ${result.message || 'Operation completed successfully.'}
                    </div>
                `;
            } else {
                header.className = 'modal-header bg-danger text-white';
                title.innerHTML = '<i class="bi bi-x-circle me-2"></i>' + operation + ' Failed';
                body.innerHTML = `
                    <div class="alert alert-danger">
                        ${result.error || 'An error occurred during the operation.'}
                    </div>
                `;
            }

            if (result.details) {
                body.innerHTML += `
                    <details>
                        <summary>Technical Details</summary>
                        <pre class="mt-2 p-2 bg-light">${JSON.stringify(result.details, null, 2)}</pre>
                    </details>
                `;
            }

            new bootstrap.Modal(modal).show();
        }

        // Helper functions
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatBytes(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            return date.toLocaleString();
        }

        function getSectionBadgeColor(section) {
            const colors = {
                'structure': 'primary',
                'reading': 'success',
                'listening': 'info'
            };
            return colors[section] || 'secondary';
        }

        function getDifficultyBadgeColor(difficulty) {
            const colors = {
                'easy': 'success',
                'medium': 'warning',
                'hard': 'danger'
            };
            return colors[difficulty] || 'secondary';
        }

        function getOperationBadgeColor(operation) {
            const colors = {
                'soft_delete': 'warning',
                'permanent_delete': 'danger',
                'restore': 'success',
                'backup': 'info',
                'cleanup': 'secondary',
                'export': 'primary'
            };
            return colors[operation] || 'secondary';
        }
    </script>
</body>
</html>
