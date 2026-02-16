<?php
/**
 * AI Generator Pro - Unified Admin UI for TOEFL ITP
 * 
 * Phase 4 Implementation: Unified admin interface for AI question generation
 * with draft management, plagiarism checking, and quality scoring.
 * 
 * @package AI_Generator_Pro
 * @version 1.0.0
 */

session_start();
require_once '../includes/config.php';
require_once '../includes/settings.php';

// Admin authentication check
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Generate CSRF token if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$website_title = getWebsiteTitle();

// Get active API settings for display
$active_api = getSiteSetting('active_ai_api', '');
$api_providers = [];
if ($active_api) {
    $api_data = json_decode(getSiteSetting($active_api, ''), true);
    if ($api_data) {
        $api_providers[] = [
            'id' => $active_api,
            'name' => $api_data['provider'] ?? 'Unknown',
            'model' => $api_data['llm'] ?? 'Unknown'
        ];
    }
}

// Fetch reading passages for context selector
$reading_passages = [];
$stmt = $conn->prepare("SELECT id_teks, judul FROM teks_bacaan ORDER BY id_teks DESC LIMIT 50");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $reading_passages[] = $row;
    }
    $stmt->close();
}

// Fetch listening audio for context selector
$listening_audio = [];
$stmt = $conn->prepare("SELECT id_audio, judul FROM audio_listening ORDER BY id_audio DESC LIMIT 50");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $listening_audio[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($website_title); ?> - AI Generator Pro</title>
    <?php echo getFaviconHTML(); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../includes/modern-theme.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: linear-gradient(135deg, var(--background) 0%, var(--surface) 100%);
            font-family: 'Inter', 'Poppins', sans-serif;
        }

        .admin-content {
            background: var(--surface);
            min-height: 100vh;
            padding: 2rem;
        }

        .admin-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1.5rem 2rem;
            margin: -2rem -2rem 2rem -2rem;
            border-radius: 13px 13px 0 0;
            border-bottom: 3px solid var(--primary-dark);
        }

        .admin-header h1 {
            margin: 0;
            font-weight: bold;
            font-size: 2rem;
        }

        .content-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
        }

        .content-card:hover {
            box-shadow: var(--shadow-lg);
        }

        .content-card h4 {
            color: var(--primary);
            font-weight: bold;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border);
        }

        .generator-form {
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 2rem;
        }

        .form-label {
            color: var(--text-main);
            font-weight: 600;
            margin-bottom: 0.75rem;
        }

        .form-control,
        .form-select {
            border: 2px solid var(--border);
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-generate {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border: none;
            color: white;
            padding: 1rem 2rem;
            font-weight: 600;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2);
        }

        .btn-generate:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, #1e3a8a 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(37, 99, 235, 0.3);
            color: white;
        }

        .btn-generate:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        /* Draft Table Styles */
        .draft-table {
            width: 100%;
            margin-bottom: 0;
        }

        .draft-table th {
            background: var(--primary);
            color: white;
            font-weight: 600;
            padding: 1rem;
            border: none;
        }

        .draft-table th:first-child {
            border-radius: 8px 0 0 0;
        }

        .draft-table th:last-child {
            border-radius: 0 8px 0 0;
        }

        .draft-table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid var(--border);
        }

        .draft-table tr:hover {
            background: #f8fafc;
        }

        .draft-table .question-text {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Score Badges */
        .score-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .score-high {
            background: #dcfce7;
            color: #166534;
        }

        .score-medium {
            background: #fef3c7;
            color: #92400e;
        }

        .score-low {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Plagiarism Warning */
        .plagiarism-warning {
            color: #dc2626;
            font-size: 1.1rem;
        }

        .plagiarism-ok {
            color: #16a34a;
            font-size: 1.1rem;
        }

        /* Action Buttons */
        .btn-action {
            padding: 0.4rem 0.75rem;
            border-radius: 6px;
            font-size: 0.85rem;
            margin: 0 0.1rem;
        }

        .btn-preview {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
        }

        .btn-preview:hover {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .btn-import {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .btn-import:hover {
            background: #bbf7d0;
            color: #15803d;
        }

        .btn-discard {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .btn-discard:hover {
            background: #fecaca;
            color: #b91c1c;
        }

        /* Progress Bar */
        .progress-container {
            display: none;
            margin-top: 1rem;
        }

        .progress-container.show {
            display: block;
        }

        .progress {
            height: 10px;
            border-radius: 5px;
            background: #e2e8f0;
        }

        .progress-bar {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 5px;
        }

        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }

        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .modal-body {
            padding: 2rem;
        }

        .preview-section {
            margin-bottom: 1.5rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border);
        }

        .preview-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .preview-label {
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .preview-value {
            font-size: 1rem;
            color: var(--text-main);
        }

        .question-preview {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }

        .options-list {
            list-style: none;
            padding: 0;
            margin: 1rem 0;
        }

        .options-list li {
            padding: 0.75rem 1rem;
            margin: 0.5rem 0;
            background: white;
            border-radius: 8px;
            border: 1px solid var(--border);
        }

        .options-list li.correct {
            background: #dcfce7;
            border-color: #16a34a;
        }

        /* Quality Score Display */
        .quality-scores {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .quality-score-item {
            text-align: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 10px;
        }

        .quality-score-value {
            font-size: 2rem;
            font-weight: bold;
        }

        .quality-score-label {
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-top: 0.25rem;
        }

        /* Assessment Box */
        .assessment-box {
            padding: 1rem;
            border-radius: 10px;
            margin-top: 1rem;
        }

        .assessment-ready {
            background: #dcfce7;
            border: 1px solid #16a34a;
        }

        .assessment-review {
            background: #fef3c7;
            border: 1px solid #f59e0b;
        }

        .assessment-reject {
            background: #fee2e2;
            border: 1px solid #dc2626;
        }

        /* Pagination */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
        }

        .pagination-info {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .pagination-controls .btn {
            margin: 0 0.25rem;
        }

        /* Bulk Actions */
        .bulk-actions {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .bulk-actions .btn {
            margin-right: 0.5rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        /* Loading Spinner */
        .spinner-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .spinner-overlay.show {
            display: flex;
        }

        .spinner-content {
            background: white;
            padding: 2rem 3rem;
            border-radius: 15px;
            text-align: center;
        }

        .spinner-content .spinner-border {
            width: 3rem;
            height: 3rem;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .status-draft {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .status-imported {
            background: #dcfce7;
            color: #166534;
        }

        .status-discarded {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Context Selector */
        .context-selector {
            display: none;
        }

        .context-selector.show {
            display: block;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .admin-content {
                padding: 1rem;
            }

            .content-card {
                padding: 1rem;
            }

            .draft-table {
                font-size: 0.85rem;
            }

            .draft-table th,
            .draft-table td {
                padding: 0.5rem;
            }

            .quality-scores {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <!-- Loading Spinner Overlay -->
    <div class="spinner-overlay" id="loadingOverlay">
        <div class="spinner-content">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 mb-0" id="loadingMessage">Processing...</p>
        </div>
    </div>

    <div class="container-fluid p-0">
        <div class="row g-0">
            <?php include 'includes/admin_sidebar.php'; ?>
            <div class="col-md-9 col-lg-10 admin-content">
                <div class="admin-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h1><i class="fas fa-robot me-3"></i>AI Generator Pro</h1>
                        <div class="text-end">
                            <span class="badge bg-light text-dark">
                                <i class="fas fa-microchip me-1"></i>
                                <?php echo $active_api ? htmlspecialchars($api_providers[0]['name'] ?? 'API') : 'No API'; ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Generation Controls Card -->
                <div class="content-card">
                    <h4><i class="fas fa-magic me-2"></i>Generate Questions</h4>
                    <div class="generator-form">
                        <form id="form-generate">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="row mb-3">
                                <!-- Section Selection -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Section</label>
                                    <select class="form-select" name="section" id="sectionSelect" required>
                                        <option value="">Select Section</option>
                                        <option value="structure">Structure</option>
                                        <option value="reading">Reading</option>
                                        <option value="listening">Listening</option>
                                    </select>
                                </div>

                                <!-- Part Selection (Dynamic) -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Part</label>
                                    <select class="form-select" name="part" id="partSelect" required disabled>
                                        <option value="">Select Part</option>
                                    </select>
                                </div>

                                <!-- Context Selection (Dynamic) -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Context (Optional)</label>
                                    <select class="form-select" name="context_id" id="contextSelect" disabled>
                                        <option value="">No Context</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-3">
                                <!-- Number of Questions -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Number of Questions</label>
                                    <input type="number" class="form-control" name="count" min="1" max="20" value="5" required>
                                </div>

                                <!-- AI Provider -->
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">AI Provider</label>
                                    <select class="form-select" name="provider" id="providerSelect">
                                        <?php if (!empty($api_providers)): ?>
                                            <?php foreach ($api_providers as $provider): ?>
                                                <option value="<?php echo htmlspecialchars($provider['id']); ?>">
                                                    <?php echo htmlspecialchars($provider['name']); ?> 
                                                    (<?php echo htmlspecialchars($provider['model']); ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="">No API Configured</option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <!-- Generate Button -->
                                <div class="col-md-4 mb-3 d-flex align-items-end">
                                    <button type="submit" class="btn btn-generate w-100" id="btnGenerate">
                                        <i class="fas fa-magic me-2"></i>Generate Questions
                                    </button>
                                </div>
                            </div>

                            <!-- Progress Indicator -->
                            <div class="progress-container" id="progressContainer">
                                <div class="d-flex justify-content-between mb-2">
                                    <span id="progressText">Initializing...</span>
                                    <span id="progressPercent">0%</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar" id="progressBar" role="progressbar" style="width: 0%"></div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Draft Questions List Card -->
                <div class="content-card">
                    <h4>
                        <i class="fas fa-list me-2"></i>Draft Questions
                        <span class="badge bg-primary ms-2" id="draftCount">0</span>
                    </h4>

                    <!-- Filter Controls -->
                    <div class="row mb-3">
                        <div class="col-md-3 mb-2">
                            <select class="form-select form-select-sm" id="filterSection">
                                <option value="">All Sections</option>
                                <option value="structure">Structure</option>
                                <option value="reading">Reading</option>
                                <option value="listening">Listening</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2">
                            <select class="form-select form-select-sm" id="filterStatus">
                                <option value="draft">Draft</option>
                                <option value="imported">Imported</option>
                                <option value="discarded">Discarded</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2 text-end">
                            <button class="btn btn-sm btn-outline-secondary" id="btnRefresh">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>

                    <!-- Bulk Actions -->
                    <div class="bulk-actions" id="bulkActions" style="display: none;">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>
                                <input type="checkbox" id="selectAll" class="me-2">
                                <label for="selectAll" class="mb-0">Select All</label>
                                <span class="ms-3 text-muted" id="selectedCount">0 selected</span>
                            </span>
                            <div>
                                <button class="btn btn-sm btn-success" id="btnBulkImport" disabled>
                                    <i class="fas fa-check me-1"></i>Import Selected
                                </button>
                                <button class="btn btn-sm btn-danger" id="btnBulkDiscard" disabled>
                                    <i class="fas fa-trash me-1"></i>Discard Selected
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Draft Table -->
                    <div class="table-responsive">
                        <table class="draft-table" id="draftTable">
                            <thead>
                                <tr>
                                    <th width="40"><input type="checkbox" id="selectAllHead"></th>
                                    <th>Question</th>
                                    <th width="100">Section/Part</th>
                                    <th width="100">Originality</th>
                                    <th width="80">Flags</th>
                                    <th width="120">Created</th>
                                    <th width="150">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="draftTableBody">
                                <!-- Populated via AJAX -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty State -->
                    <div class="empty-state" id="emptyState">
                        <i class="fas fa-inbox"></i>
                        <h5>No Draft Questions</h5>
                        <p>Generate questions using the form above to see them here.</p>
                    </div>

                    <!-- Pagination -->
                    <div class="pagination-container" id="paginationContainer" style="display: none;">
                        <div class="pagination-info" id="paginationInfo">
                            Showing 0-0 of 0 drafts
                        </div>
                        <div class="pagination-controls">
                            <button class="btn btn-sm btn-outline-primary" id="btnPrevPage" disabled>
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <span class="mx-2" id="pageInfo">Page 1</span>
                            <button class="btn btn-sm btn-outline-primary" id="btnNextPage" disabled>
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
    <div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="previewModalLabel">
                        <i class="fas fa-eye me-2"></i>Question Preview
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="previewModalBody">
                    <!-- Populated via JavaScript -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i>Close
                    </button>
                    <button type="button" class="btn btn-danger" id="btnModalDiscard">
                        <i class="fas fa-trash me-1"></i>Discard
                    </button>
                    <button type="button" class="btn btn-success" id="btnModalImport">
                        <i class="fas fa-check me-1"></i>Import
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Part options based on section
        const partOptions = {
            structure: [
                { value: 'part_a', label: 'Part A (1-15)' },
                { value: 'part_b', label: 'Part B (16-40)' }
            ],
            reading: [
                { value: 'part_a', label: 'Part A (1-10)' },
                { value: 'part_b', label: 'Part B (11-20)' },
                { value: 'part_c', label: 'Part C (21-30)' }
            ],
            listening: [
                { value: 'part_a', label: 'Part A (1-30)' },
                { value: 'part_b', label: 'Part B (31-38)' },
                { value: 'part_c', label: 'Part C (39-50)' }
            ]
        };

        // Context data from PHP
        const readingPassages = <?php echo json_encode($reading_passages); ?>;
        const listeningAudio = <?php echo json_encode($listening_audio); ?>;

        // State management
        let currentPage = 1;
        let perPage = 20;
        let totalDrafts = 0;
        let totalPages = 0;
        let selectedDrafts = new Set();
        let currentPreviewDraft = null;

        // Toast notification helper
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });

        function showNotification(message, type = 'info') {
            Toast.fire({ icon: type, title: message });
        }

        // Loading overlay
        function showLoading(message = 'Processing...') {
            document.getElementById('loadingMessage').textContent = message;
            document.getElementById('loadingOverlay').classList.add('show');
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').classList.remove('show');
        }

        // Progress update
        function updateProgress(percent, text) {
            document.getElementById('progressBar').style.width = percent + '%';
            document.getElementById('progressPercent').textContent = percent + '%';
            if (text) {
                document.getElementById('progressText').textContent = text;
            }
        }

        // Section change handler - update parts and context
        document.getElementById('sectionSelect').addEventListener('change', function() {
            const section = this.value;
            const partSelect = document.getElementById('partSelect');
            const contextSelect = document.getElementById('contextSelect');

            // Reset and disable if no section selected
            partSelect.innerHTML = '<option value="">Select Part</option>';
            contextSelect.innerHTML = '<option value="">No Context</option>';

            if (!section) {
                partSelect.disabled = true;
                contextSelect.disabled = true;
                return;
            }

            // Enable and populate parts
            partSelect.disabled = false;
            partOptions[section].forEach(part => {
                const option = document.createElement('option');
                option.value = part.value;
                option.textContent = part.label;
                partSelect.appendChild(option);
            });

            // Enable and populate context based on section
            contextSelect.disabled = false;
            let contextData = [];
            if (section === 'reading') {
                contextData = readingPassages;
                contextData.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.id_teks;
                    option.textContent = item.judul || 'Passage #' + item.id_teks;
                    contextSelect.appendChild(option);
                });
            } else if (section === 'listening') {
                contextData = listeningAudio;
                contextData.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.id_audio;
                    option.textContent = item.judul || 'Audio #' + item.id_audio;
                    contextSelect.appendChild(option);
                });
            }
        });

        // Generate form submission
        document.getElementById('form-generate').addEventListener('submit', async function(e) {
            e.preventDefault();

            const section = document.getElementById('sectionSelect').value;
            const part = document.getElementById('partSelect').value;
            const count = document.querySelector('input[name="count"]').value;
            const contextId = document.getElementById('contextSelect').value;

            if (!section || !part) {
                showNotification('Please select section and part', 'error');
                return;
            }

            const btn = document.getElementById('btnGenerate');
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating...';

            // Show progress
            document.getElementById('progressContainer').classList.add('show');
            updateProgress(10, 'Initializing AI...');

            const formData = new FormData(this);

            try {
                updateProgress(30, 'Calling AI API...');
                
                const response = await fetch('ajax_ai_generator_generate.php', {
                    method: 'POST',
                    body: formData
                });

                updateProgress(60, 'Processing response...');
                
                const data = await response.json();

                if (data.success) {
                    updateProgress(90, 'Saving drafts...');
                    
                    const warningCount = data.plagiarism_warnings ? data.plagiarism_warnings.length : 0;
                    const message = `Generated ${data.draft_ids.length} questions` + 
                        (warningCount > 0 ? ` (${warningCount} plagiarism warnings)` : '');
                    
                    showNotification(message, 'success');
                    
                    // Refresh draft list
                    await loadDrafts();
                    
                    updateProgress(100, 'Complete!');
                } else {
                    showNotification(data.error || 'Generation failed', 'error');
                }
            } catch (err) {
                console.error('Generation error:', err);
                showNotification('Network error. Please try again.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                
                // Hide progress after delay
                setTimeout(() => {
                    document.getElementById('progressContainer').classList.remove('show');
                    updateProgress(0, '');
                }, 1500);
            }
        });

        // Load drafts from server
        async function loadDrafts() {
            const section = document.getElementById('filterSection').value;
            const status = document.getElementById('filterStatus').value;

            const params = new URLSearchParams({
                page: currentPage,
                per_page: perPage,
                status: status
            });

            if (section) {
                params.append('section', section);
            }

            try {
                const response = await fetch(`ajax_ai_generator_list.php?${params}`);
                const data = await response.json();

                if (data.success) {
                    totalDrafts = data.pagination.total;
                    totalPages = data.pagination.total_pages;
                    
                    document.getElementById('draftCount').textContent = totalDrafts;
                    
                    renderDraftTable(data.drafts);
                    updatePagination();
                } else {
                    showNotification(data.error || 'Failed to load drafts', 'error');
                }
            } catch (err) {
                console.error('Load error:', err);
                showNotification('Failed to load drafts', 'error');
            }
        }

        // Render draft table
        function renderDraftTable(drafts) {
            const tbody = document.getElementById('draftTableBody');
            const emptyState = document.getElementById('emptyState');
            const bulkActions = document.getElementById('bulkActions');

            if (!drafts || drafts.length === 0) {
                tbody.innerHTML = '';
                emptyState.style.display = 'block';
                bulkActions.style.display = 'none';
                document.getElementById('paginationContainer').style.display = 'none';
                return;
            }

            emptyState.style.display = 'none';
            bulkActions.style.display = 'block';
            document.getElementById('paginationContainer').style.display = 'flex';

            tbody.innerHTML = drafts.map(draft => {
                const questionData = draft.question_data;
                const questionText = questionData.pertanyaan || questionData.question || 'No question text';
                const truncatedText = questionText.length > 100 ? questionText.substring(0, 100) + '...' : questionText;

                // Originality score badge
                const originality = parseFloat(draft.originality_score) || 0;
                let scoreClass = 'score-low';
                if (originality >= 70) scoreClass = 'score-high';
                else if (originality >= 50) scoreClass = 'score-medium';

                // Plagiarism flags
                const plagiarismFlags = draft.plagiarism_flags ? JSON.parse(draft.plagiarism_flags) : {};
                const hasFlags = (plagiarismFlags.word_span_matches > 0) || 
                    (plagiarismFlags.jaccard_similarity > 0.35);

                // Status badge
                let statusBadge = '';
                if (draft.status === 'draft') {
                    statusBadge = '<span class="status-badge status-draft">Draft</span>';
                } else if (draft.status === 'imported') {
                    statusBadge = '<span class="status-badge status-imported">Imported</span>';
                } else {
                    statusBadge = '<span class="status-badge status-discarded">Discarded</span>';
                }

                return `
                    <tr data-draft-id="${draft.id}">
                        <td>
                            <input type="checkbox" class="draft-checkbox" value="${draft.id}" 
                                ${draft.status !== 'draft' ? 'disabled' : ''}>
                        </td>
                        <td>
                            <span class="question-text" title="${escapeHtml(questionText)}">
                                ${escapeHtml(truncatedText)}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark">${draft.section}</span>
                            <small class="d-block text-muted">${draft.part}</small>
                        </td>
                        <td>
                            <span class="score-badge ${scoreClass}">${originality.toFixed(0)}%</span>
                        </td>
                        <td>
                            ${hasFlags ? 
                                '<i class="fas fa-exclamation-triangle plagiarism-warning" title="Plagiarism detected"></i>' : 
                                '<i class="fas fa-check-circle plagiarism-ok" title="No issues"></i>'}
                        </td>
                        <td>
                            <small>${formatDate(draft.created_at)}</small>
                        </td>
                        <td>
                            <button class="btn btn-action btn-preview" onclick="previewDraft(${draft.id})" title="Preview">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${draft.status === 'draft' ? `
                                <button class="btn btn-action btn-import" onclick="importDraft(${draft.id})" title="Import">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="btn btn-action btn-discard" onclick="discardDraft(${draft.id})" title="Discard">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : ''}
                        </td>
                    </tr>
                `;
            }).join('');

            // Update checkbox listeners
            updateCheckboxListeners();
        }

        // Update pagination display
        function updatePagination() {
            const start = (currentPage - 1) * perPage + 1;
            const end = Math.min(currentPage * perPage, totalDrafts);
            
            document.getElementById('paginationInfo').textContent = 
                `Showing ${start}-${end} of ${totalDrafts} drafts`;
            document.getElementById('pageInfo').textContent = `Page ${currentPage}`;
            
            document.getElementById('btnPrevPage').disabled = currentPage <= 1;
            document.getElementById('btnNextPage').disabled = currentPage >= totalPages;
        }

        // Checkbox handling
        function updateCheckboxListeners() {
            const checkboxes = document.querySelectorAll('.draft-checkbox');
            checkboxes.forEach(cb => {
                cb.addEventListener('change', function() {
                    const draftId = parseInt(this.value);
                    if (this.checked) {
                        selectedDrafts.add(draftId);
                    } else {
                        selectedDrafts.delete(draftId);
                    }
                    updateSelectedCount();
                });
            });
        }

        function updateSelectedCount() {
            const count = selectedDrafts.size;
            document.getElementById('selectedCount').textContent = `${count} selected`;
            document.getElementById('btnBulkImport').disabled = count === 0;
            document.getElementById('btnBulkDiscard').disabled = count === 0;
        }

        // Select all checkbox
        document.getElementById('selectAll').addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.draft-checkbox:not(:disabled)');
            checkboxes.forEach(cb => {
                cb.checked = this.checked;
                const draftId = parseInt(cb.value);
                if (this.checked) {
                    selectedDrafts.add(draftId);
                } else {
                    selectedDrafts.delete(draftId);
                }
            });
            updateSelectedCount();
        });

        document.getElementById('selectAllHead').addEventListener('change', function() {
            document.getElementById('selectAll').dispatchEvent(new Event('change'));
        });

        // Preview draft
        async function previewDraft(draftId) {
            showLoading('Loading preview...');

            try {
                const response = await fetch(`ajax_ai_generator_preview.php?draft_id=${draftId}`);
                const data = await response.json();

                hideLoading();

                if (data.success) {
                    currentPreviewDraft = data.draft;
                    renderPreviewModal(data.draft);
                    
                    const modal = new bootstrap.Modal(document.getElementById('previewModal'));
                    modal.show();
                } else {
                    showNotification(data.error || 'Failed to load preview', 'error');
                }
            } catch (err) {
                hideLoading();
                console.error('Preview error:', err);
                showNotification('Failed to load preview', 'error');
            }
        }

        // Render preview modal content
        function renderPreviewModal(draft) {
            const quality = draft.quality_scores;
            const question = draft.question;
            const assessment = draft.assessment;

            // Determine assessment class
            let assessmentClass = 'assessment-ready';
            let assessmentIcon = 'fa-check-circle';
            let assessmentColor = '#16a34a';
            
            if (assessment.recommendation === 'review') {
                assessmentClass = 'assessment-review';
                assessmentIcon = 'fa-exclamation-circle';
                assessmentColor = '#f59e0b';
            } else if (assessment.recommendation === 'reject') {
                assessmentClass = 'assessment-reject';
                assessmentIcon = 'fa-times-circle';
                assessmentColor = '#dc2626';
            }

            const html = `
                <!-- Question Section -->
                <div class="preview-section">
                    <div class="preview-label">Question Text</div>
                    <div class="question-preview">
                        ${escapeHtml(question.text)}
                    </div>
                </div>

                <!-- Options Section -->
                <div class="preview-section">
                    <div class="preview-label">Answer Options</div>
                    <ul class="options-list">
                        <li class="${question.correct_answer === 'A' ? 'correct' : ''}">
                            <strong>A.</strong> ${escapeHtml(question.option_a)}
                            ${question.correct_answer === 'A' ? '<i class="fas fa-check float-end text-success"></i>' : ''}
                        </li>
                        <li class="${question.correct_answer === 'B' ? 'correct' : ''}">
                            <strong>B.</strong> ${escapeHtml(question.option_b)}
                            ${question.correct_answer === 'B' ? '<i class="fas fa-check float-end text-success"></i>' : ''}
                        </li>
                        <li class="${question.correct_answer === 'C' ? 'correct' : ''}">
                            <strong>C.</strong> ${escapeHtml(question.option_c)}
                            ${question.correct_answer === 'C' ? '<i class="fas fa-check float-end text-success"></i>' : ''}
                        </li>
                        <li class="${question.correct_answer === 'D' ? 'correct' : ''}">
                            <strong>D.</strong> ${escapeHtml(question.option_d)}
                            ${question.correct_answer === 'D' ? '<i class="fas fa-check float-end text-success"></i>' : ''}
                        </li>
                    </ul>
                </div>

                <!-- Explanation Section -->
                <div class="preview-section">
                    <div class="preview-label">Explanation</div>
                    <div class="preview-value">
                        ${question.explanation ? escapeHtml(question.explanation) : '<em class="text-muted">No explanation provided</em>'}
                    </div>
                </div>

                <!-- Quality Scores -->
                <div class="preview-section">
                    <div class="preview-label">Quality Scores</div>
                    <div class="quality-scores">
                        <div class="quality-score-item">
                            <div class="quality-score-value" style="color: ${getScoreColor(quality.originality)}">
                                ${quality.originality.toFixed(0)}%
                            </div>
                            <div class="quality-score-label">Originality</div>
                        </div>
                        <div class="quality-score-item">
                            <div class="quality-score-value" style="color: ${getScoreColor(quality.difficulty)}">
                                ${quality.difficulty.toFixed(0)}%
                            </div>
                            <div class="quality-score-label">Difficulty</div>
                        </div>
                        <div class="quality-score-item">
                            <div class="quality-score-value" style="color: ${getScoreColor(quality.fidelity)}">
                                ${quality.fidelity.toFixed(0)}%
                            </div>
                            <div class="quality-score-label">Fidelity</div>
                        </div>
                    </div>
                </div>

                <!-- Plagiarism Check -->
                <div class="preview-section">
                    <div class="preview-label">Plagiarism Check</div>
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">Word Span Matches</small>
                            <div class="fw-bold">${draft.plagiarism.word_span_matches}</div>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted">Jaccard Similarity</small>
                            <div class="fw-bold">${(draft.plagiarism.jaccard_similarity * 100).toFixed(1)}%</div>
                        </div>
                    </div>
                </div>

                <!-- Assessment -->
                <div class="preview-section">
                    <div class="preview-label">Assessment</div>
                    <div class="assessment-box ${assessmentClass}">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas ${assessmentIcon} me-2" style="color: ${assessmentColor}"></i>
                            <strong>${assessment.message}</strong>
                        </div>
                        ${assessment.warnings.length > 0 ? `
                            <div class="mb-2">
                                <small class="text-muted"><strong>Warnings:</strong></small>
                                <ul class="mb-0 ps-3">
                                    ${assessment.warnings.map(w => `<li><small>${escapeHtml(w)}</small></li>`).join('')}
                                </ul>
                            </div>
                        ` : ''}
                        ${assessment.recommendations.length > 0 ? `
                            <div>
                                <small class="text-muted"><strong>Recommendations:</strong></small>
                                <ul class="mb-0 ps-3">
                                    ${assessment.recommendations.map(r => `<li><small>${escapeHtml(r)}</small></li>`).join('')}
                                </ul>
                            </div>
                        ` : ''}
                    </div>
                </div>

                <!-- Generation Info -->
                <div class="preview-section">
                    <div class="preview-label">Generation Info</div>
                    <div class="row">
                        <div class="col-md-4">
                            <small class="text-muted">Provider</small>
                            <div class="fw-bold">${draft.generation.provider}</div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">Model</small>
                            <div class="fw-bold">${draft.generation.model}</div>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted">Created</small>
                            <div class="fw-bold">${formatDate(draft.created_at)}</div>
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('previewModalBody').innerHTML = html;

            // Update modal buttons based on status
            const btnImport = document.getElementById('btnModalImport');
            const btnDiscard = document.getElementById('btnModalDiscard');
            
            if (draft.status === 'draft') {
                btnImport.style.display = 'inline-block';
                btnDiscard.style.display = 'inline-block';
            } else {
                btnImport.style.display = 'none';
                btnDiscard.style.display = 'none';
            }
        }

        // Import single draft
        async function importDraft(draftId) {
            const result = await Swal.fire({
                title: 'Import Question?',
                text: 'This will add the question to the production database.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                confirmButtonText: 'Yes, import it!',
                cancelButtonText: 'Cancel'
            });

            if (!result.isConfirmed) return;

            showLoading('Importing question...');

            try {
                const response = await fetch('ajax_ai_generator_import.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ draft_ids: [draftId] })
                });

                const data = await response.json();
                hideLoading();

                if (data.success) {
                    showNotification(`Imported ${data.imported_count} question(s)`, 'success');
                    await loadDrafts();
                } else {
                    showNotification(data.error || 'Import failed', 'error');
                }
            } catch (err) {
                hideLoading();
                console.error('Import error:', err);
                showNotification('Failed to import question', 'error');
            }
        }

        // Discard single draft
        async function discardDraft(draftId) {
            const result = await Swal.fire({
                title: 'Discard Question?',
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Yes, discard it!',
                cancelButtonText: 'Cancel'
            });

            if (!result.isConfirmed) return;

            showLoading('Discarding question...');

            try {
                const response = await fetch('ajax_ai_generator_discard.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ draft_ids: [draftId] })
                });

                const data = await response.json();
                hideLoading();

                if (data.success) {
                    showNotification(`Discarded ${data.discarded_count} question(s)`, 'success');
                    await loadDrafts();
                } else {
                    showNotification(data.error || 'Discard failed', 'error');
                }
            } catch (err) {
                hideLoading();
                console.error('Discard error:', err);
                showNotification('Failed to discard question', 'error');
            }
        }

        // Bulk import
        document.getElementById('btnBulkImport').addEventListener('click', async function() {
            if (selectedDrafts.size === 0) return;

            const result = await Swal.fire({
                title: `Import ${selectedDrafts.size} Questions?`,
                text: 'This will add all selected questions to the production database.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#16a34a',
                confirmButtonText: 'Yes, import all!',
                cancelButtonText: 'Cancel'
            });

            if (!result.isConfirmed) return;

            showLoading('Importing questions...');

            try {
                const response = await fetch('ajax_ai_generator_import.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ draft_ids: Array.from(selectedDrafts) })
                });

                const data = await response.json();
                hideLoading();

                if (data.success) {
                    showNotification(`Imported ${data.imported_count} question(s)`, 'success');
                    selectedDrafts.clear();
                    updateSelectedCount();
                    await loadDrafts();
                } else {
                    showNotification(data.error || 'Import failed', 'error');
                }
            } catch (err) {
                hideLoading();
                console.error('Bulk import error:', err);
                showNotification('Failed to import questions', 'error');
            }
        });

        // Bulk discard
        document.getElementById('btnBulkDiscard').addEventListener('click', async function() {
            if (selectedDrafts.size === 0) return;

            const result = await Swal.fire({
                title: `Discard ${selectedDrafts.size} Questions?`,
                text: 'This action cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Yes, discard all!',
                cancelButtonText: 'Cancel'
            });

            if (!result.isConfirmed) return;

            showLoading('Discarding questions...');

            try {
                const response = await fetch('ajax_ai_generator_discard.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ draft_ids: Array.from(selectedDrafts) })
                });

                const data = await response.json();
                hideLoading();

                if (data.success) {
                    showNotification(`Discarded ${data.discarded_count} question(s)`, 'success');
                    selectedDrafts.clear();
                    updateSelectedCount();
                    await loadDrafts();
                } else {
                    showNotification(data.error || 'Discard failed', 'error');
                }
            } catch (err) {
                hideLoading();
                console.error('Bulk discard error:', err);
                showNotification('Failed to discard questions', 'error');
            }
        });

        // Modal buttons
        document.getElementById('btnModalImport').addEventListener('click', async function() {
            if (!currentPreviewDraft) return;
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('previewModal'));
            modal.hide();
            
            await importDraft(currentPreviewDraft.id);
        });

        document.getElementById('btnModalDiscard').addEventListener('click', async function() {
            if (!currentPreviewDraft) return;
            
            const modal = bootstrap.Modal.getInstance(document.getElementById('previewModal'));
            modal.hide();
            
            await discardDraft(currentPreviewDraft.id);
        });

        // Pagination buttons
        document.getElementById('btnPrevPage').addEventListener('click', function() {
            if (currentPage > 1) {
                currentPage--;
                loadDrafts();
            }
        });

        document.getElementById('btnNextPage').addEventListener('click', function() {
            if (currentPage < totalPages) {
                currentPage++;
                loadDrafts();
            }
        });

        // Filter change handlers
        document.getElementById('filterSection').addEventListener('change', function() {
            currentPage = 1;
            loadDrafts();
        });

        document.getElementById('filterStatus').addEventListener('change', function() {
            currentPage = 1;
            loadDrafts();
        });

        // Refresh button
        document.getElementById('btnRefresh').addEventListener('click', function() {
            loadDrafts();
        });

        // Helper functions
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            if (!dateStr) return 'N/A';
            const date = new Date(dateStr);
            return date.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function getScoreColor(score) {
            if (score >= 70) return '#16a34a';
            if (score >= 50) return '#f59e0b';
            return '#dc2626';
        }

        // Initial load
        document.addEventListener('DOMContentLoaded', function() {
            loadDrafts();
        });
    </script>
</body>

</html>