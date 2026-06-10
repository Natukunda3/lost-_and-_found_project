<?php
$pageTitle = "System Reports | Administrative Terminal";
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

// Fetch Statistics
$stats = [
    'lost' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM lost_items"))[0],
    'found' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM found_items"))[0],
    'resolved' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM lost_items WHERE status='recovered'"))[0],
    'pending_claims' => mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM claims WHERE claim_status='pending'"))[0]
];

// Category Breakdown
$cat_query = "SELECT category, COUNT(*) as count FROM (
    SELECT category FROM lost_items
    UNION ALL
    SELECT category FROM found_items
) as combined GROUP BY category ORDER BY count DESC";
$categories = mysqli_query($conn, $cat_query);

// Recent Activity for the report
$recent_logs = mysqli_query($conn, "SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10");

?>

<style>
.reports-container {
    background: var(--bg-body);
    min-height: 95vh;
    padding: 3rem 0;
}
.report-header {
    margin-bottom: 3rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
}
.report-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 2rem;
    height: 100%;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
}
.stat-box {
    text-align: center;
    padding: 1.5rem;
    border-radius: 16px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.stat-box h3 {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 0.5rem;
    color: var(--text-main);
}
.stat-box p {
    color: var(--text-muted);
    font-weight: 600;
    text-uppercase;
    font-size: 0.75rem;
    letter-spacing: 0.1em;
    margin-bottom: 0;
}
@media print {
    .navbar, .btn-print, .no-print { display: none !important; }
    .reports-container { padding: 0; background: #fff; }
    .report-card { box-shadow: none; border: 1px solid #ccc; }
    body { background: #fff; }
}
</style>

<div class="reports-container">
    <div class="container">
        <div class="report-header reveal">
            <div>
                <p class="text-primary fw-bold small text-uppercase mb-1" style="letter-spacing: .15em;">Data Insights</p>
                <h2 class="fw-800 text-dark mb-0" style="font-size: 2.5rem;">System Performance Report</h2>
                <p class="text-muted mb-0">Generated on <?= date('d M Y, H:i') ?></p>
            </div>
            <div class="d-flex gap-3 no-print">
                <form method="POST" action="export_reports.php">
                    <button type="submit" name="export_csv" class="btn btn-3d px-4 py-2" style="background: #fff; border: 1px solid #e2e8f0; color: var(--text-main);">
                        <i class="bi bi-file-earmark-spreadsheet me-2"></i> Download Data Log
                    </button>
                </form>
                <button onclick="window.print()" class="btn btn-3d px-4 py-2 btn-print" style="background: var(--primary-accent); color: #fff;">
                    <i class="bi bi-printer-fill me-2"></i> Print Official Report
                </button>
            </div>
        </div>

        <!-- Executive Summary -->
        <div class="row g-4 mb-5 reveal">
            <div class="col-md-3">
                <div class="stat-box" style="border-top: 5px solid var(--color-lost);">
                    <h3><?= $stats['lost'] ?></h3>
                    <p>Lost Items</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box" style="border-top: 5px solid var(--primary-accent);">
                    <h3><?= $stats['found'] ?></h3>
                    <p>Found Items</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box" style="border-top: 5px solid var(--color-found);">
                    <h3><?= $stats['resolved'] ?></h3>
                    <p>Resolved Cases</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-box" style="border-top: 5px solid var(--secondary-accent);">
                    <h3><?= $stats['pending_claims'] ?></h3>
                    <p>Pending Claims</p>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Category Distribution -->
            <div class="col-lg-6 reveal">
                <div class="report-card">
                    <h5 class="fw-700 mb-4 text-dark"><i class="bi bi-pie-chart-fill text-primary me-2"></i>Category Breakdown</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr class="text-muted small">
                                    <th>Category</th>
                                    <th class="text-end">Total Items</th>
                                    <th class="text-end">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_items = $stats['lost'] + $stats['found'];
                                while($row = mysqli_fetch_assoc($categories)): 
                                    $percent = ($total_items > 0) ? round(($row['count'] / $total_items) * 100, 1) : 0;
                                ?>
                                <tr>
                                    <td class="fw-600"><?= ucfirst($row['category']) ?></td>
                                    <td class="text-end"><?= $row['count'] ?></td>
                                    <td class="text-end">
                                        <div class="d-flex align-items-center justify-content-end gap-2">
                                            <span class="small text-muted"><?= $percent ?>%</span>
                                            <div class="progress" style="width: 60px; height: 6px;">
                                                <div class="progress-bar bg-primary" style="width: <?= $percent ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- System Efficiency -->
            <div class="col-lg-6 reveal">
                <div class="report-card">
                    <h5 class="fw-700 mb-4 text-dark"><i class="bi bi-shield-check text-success me-2"></i>Resolution Efficiency</h5>
                    <div class="p-4 rounded-4 mb-4" style="background: rgba(16, 185, 129, 0.05); border: 1px dashed var(--color-found);">
                        <?php 
                        $res_rate = ($stats['lost'] > 0) ? round(($stats['resolved'] / $stats['lost']) * 100, 1) : 0;
                        ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-success">Recovery Success Rate</span>
                            <span class="h4 fw-800 text-success mb-0"><?= $res_rate ?>%</span>
                        </div>
                        <div class="progress" style="height: 10px; border-radius: 20px;">
                            <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" style="width: <?= $res_rate ?>%"></div>
                        </div>
                        <p class="small text-muted mt-3 mb-0">
                            Calculation based on recovered items vs total lost reports.
                        </p>
                    </div>

                    <h6 class="fw-700 mb-3 text-dark">Recent Audit Trail (Last 5)</h6>
                    <div class="small">
                        <?php 
                        $count = 0;
                        while($log = mysqli_fetch_assoc($recent_logs)): 
                            if($count >= 5) break;
                            $count++;
                        ?>
                        <div class="d-flex gap-3 mb-3 pb-3 border-bottom border-light">
                            <div class="text-muted" style="min-width: 80px;"><?= date('H:i', strtotime($log['created_at'])) ?></div>
                            <div class="fw-500 text-dark"><?= htmlspecialchars($log['details']) ?></div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer for Printed Report -->
        <div class="mt-5 pt-5 border-top text-center text-muted small" style="display:none; display: block;">
            <p>This is an automated system report from Zing Mooners Lost & Found Management Platform.</p>
            <p>&copy; <?= date('Y') ?> Zing Mooners. All rights reserved.</p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
