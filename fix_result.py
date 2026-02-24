import re

with open('user/result.php', 'r') as f:
    content = f.read()

# Replace <style> block
style_pattern = re.compile(r'<style>.*?</style>', re.DOTALL)
content = style_pattern.sub('<style>\n        /* Specific Result Page Overrides handled by tg-theme.css & Bootstrap */\n    </style>', content)

# Extract HTML content to replace the main visual parts
html_start_idx = content.find('    <div class="container">')

header_to_end_analysis = content[html_start_idx : content.find('<?php echo getComplianceDisclaimerHTML(); ?>')]

new_main_content = """    <!-- ===== HERO ===== -->
    <div class="tg-hero mb-4 border-bottom" style="padding-top: 8rem; padding-bottom: 3rem; background: var(--surface);">
        <div class="container text-center">
            <h1 class="display-5 mb-2 fw-bold text-dark">
                <?php echo $test_type == 'trial' ? 'Practice Test Results' : 'Simulation Results'; ?>
            </h1>
            <p class="text-muted mb-0 fs-5">
                Session ID: #<span class="fw-bold"><?php echo substr($test_session, -6); ?></span> &bull; <?php echo date('F j, Y'); ?>
            </p>
        </div>
    </div>

    <div class="container pb-5">
        <div class="row justify-content-center mb-5">
            <div class="col-lg-10">
                <!-- Score Card -->
                <div class="card border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                    <div class="row g-0">
                        <!-- Left Score -->
                        <div class="col-md-5 d-flex flex-column justify-content-center align-items-center text-center p-5 text-white" style="background: linear-gradient(135deg, var(--primary), var(--primary-hover));">
                            <div style="font-size: 1.1rem; text-transform: uppercase; letter-spacing: 2px; opacity: 0.9; margin-bottom: 1rem;">
                                <?php echo ($test_type == 'trial' && $trial_section) ? ucfirst($trial_section) . ' Score' : 'Total Score'; ?>
                            </div>
                            <div class="display-1 fw-bold mb-3" style="line-height: 1; text-shadow: 0 4px 10px rgba(0,0,0,0.2);"><?php echo $total_score; ?></div>
                            <div class="badge bg-white text-primary rounded-pill px-4 py-2" style="font-size: 0.95rem; font-weight: 700; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
                                <?php echo $level[0]; ?> Level
                            </div>
                        </div>
                        <!-- Right Sections -->
                        <div class="col-md-7 p-5 bg-white d-flex flex-column justify-content-center">
                            <h5 class="fw-bold text-dark mb-4 border-bottom pb-3">Section Breakdown</h5>
                            <div class="d-flex flex-column gap-3">
                                <?php if (!empty($listening_score)): ?>
                                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="background: #eff6ff; border: 1px solid #bfdbfe;">
                                        <div class="d-flex align-items-center fw-bold text-dark">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-headphones"></i>
                                            </div>
                                            Listening
                                        </div>
                                        <span class="fs-4 fw-bold text-primary"><?php echo $listening_score; ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($structure_score)): ?>
                                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="background: #fffbeb; border: 1px solid #fde68a;">
                                        <div class="d-flex align-items-center fw-bold text-dark">
                                            <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-pencil-alt"></i>
                                            </div>
                                            Structure
                                        </div>
                                        <span class="fs-4 fw-bold text-warning"><?php echo $structure_score; ?></span>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($reading_score)): ?>
                                    <div class="d-flex justify-content-between align-items-center p-3 rounded-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                        <div class="d-flex align-items-center fw-bold text-dark">
                                            <div class="bg-success text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                <i class="fas fa-book-open"></i>
                                            </div>
                                            Reading
                                        </div>
                                        <span class="fs-4 fw-bold text-success"><?php echo $reading_score; ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($test_type == 'trial' || $test_type == 'exam'): // Show analysis for both ?>
            <div class="row justify-content-center mb-5">
                <div class="col-lg-10">
                    <h4 class="fw-bold text-dark mb-4"><i class="fas fa-chart-line text-primary me-2"></i> Performance Analysis</h4>
                    
                    <div class="row g-4 d-flex align-items-stretch">
                        <!-- Section Analysis -->
                        <div class="col-md-7">
                            <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px;">
                                <div class="card-body p-4">
                                    <h5 class="fw-bold mb-4 d-flex align-items-center border-bottom pb-3">
                                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 36px; height: 36px; font-size: 0.9rem;">
                                            <i class="fas fa-microscope"></i>
                                        </div>
                                        Section Deep-Dive
                                    </h5>

                                    <?php
                                    $sections_map = ['listening' => 'Listening', 'structure' => 'Structure', 'reading' => 'Reading'];
                                    $icons_map = ['listening' => 'fa-headphones', 'structure' => 'fa-pencil-alt', 'reading' => 'fa-book-open'];
                                    $colors_map = ['listening' => 'primary', 'structure' => 'warning', 'reading' => 'success'];
                                    
                                    foreach ($sections_map as $sec_key => $sec_label):
                                        $status_data = $analysis['section_status'][$sec_key] ?? ['percentage_correct' => 0, 'top_weakness' => null];
                                        $pct = $status_data['percentage_correct'];
                                        $top_weakness = $status_data['top_weakness'];
                                        $color = $colors_map[$sec_key];
                                        $icon = $icons_map[$sec_key];
                                    ?>
                                        <div class="border rounded-4 p-3 mb-3 bg-white hover-shadow-sm transition">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0 fw-bold text-<?php echo $color; ?>">
                                                    <i class="fas <?php echo $icon; ?> me-2"></i> <?php echo $sec_label; ?>
                                                </h6>
                                                <span class="badge text-dark border px-3 rounded-pill bg-light">
                                                    Acc: <?php echo $pct; ?>%
                                                </span>
                                            </div>

                                            <div class="progress mb-3" style="height: 6px; border-radius: 3px; background-color: #f1f5f9;">
                                                <div class="progress-bar bg-<?php echo $color; ?>" role="progressbar" style="width: <?php echo $pct; ?>%; border-radius: 3px;" aria-valuenow="<?php echo $pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>

                                            <div class="ms-1 px-2 py-2 rounded" style="background: rgba(0,0,0,0.02);">
                                                <?php if ($top_weakness): ?>
                                                    <div class="d-flex align-items-start">
                                                        <i class="fas fa-exclamation-circle text-danger mt-1 me-2" style="font-size: 0.85rem;"></i>
                                                        <div>
                                                            <div class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Focus Area</div>
                                                            <div class="fw-bold text-dark text-break" style="font-size: 0.9rem;">
                                                                <?php echo $top_weakness; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="d-flex align-items-start">
                                                        <i class="fas fa-check-circle text-success mt-1 me-2" style="font-size: 0.85rem;"></i>
                                                        <div class="text-muted small fw-bold">No significant weakness detected. Keep it up!</div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Recommendations -->
                        <div class="col-md-5">
                            <div class="card h-100 border-0 shadow-sm" style="border-radius: 16px; background: linear-gradient(to bottom right, #fff, #f8fafc);">
                                <div class="card-body p-4 d-flex flex-column">
                                    <h5 class="fw-bold mb-4 d-flex align-items-center border-bottom pb-3">
                                        <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 36px; height: 36px; font-size: 0.9rem;">
                                            <i class="fas fa-lightbulb"></i>
                                        </div>
                                        Study Recommendations
                                    </h5>
                                    
                                    <div class="flex-grow-1">
                                        <?php if(empty($analysis['recommendations'])): ?>
                                            <div class="text-center py-5">
                                                <i class="fas fa-award text-warning fa-3x mb-3 opacity-50"></i>
                                                <p class="text-muted">Continue practicing to maintain your high score!</p>
                                            </div>
                                        <?php else: ?>
                                            <ul style="padding-left: 1rem; color: var(--text-main); line-height: 1.6;" class="text-muted">
                                                <?php foreach ($analysis['recommendations'] as $rec): ?>
                                                    <li class="mb-3">
                                                        <strong class="text-dark"><?php echo explode(':', $rec['type'])[0]; ?>:</strong>
                                                        <?php echo $rec['tip']; ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Buttons -->
                                    <div class="d-grid gap-2 mt-4 pt-4 border-top">
                                        <a href="<?php echo htmlspecialchars($retake_url); ?>" class="btn btn-primary rounded-3 py-3 fw-bold shadow-sm">
                                            <i class="fas fa-redo-alt me-2"></i> Retake Test
                                        </a>
                                        <a href="index.php" class="btn btn-light rounded-3 py-3 fw-bold text-muted border">
                                            <i class="fas fa-arrow-left me-2"></i> Dashboard
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-4 mb-5">
"""

content = content[:html_start_idx] + new_main_content + content[content.find('            <?php echo getComplianceDisclaimerHTML(); ?>'):]

with open('user/result.php', 'w') as f:
    f.write(content)

