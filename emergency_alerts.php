<?php
$pageTitle = "Admin Dashboard | Lost & Found";
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';
$total_lost    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM lost_items"))[0];
$total_found   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM found_items"))[0];
$total_matched = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM matches WHERE match_status='confirmed'"))[0];
$total_users   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users WHERE role='resident'"))[0];
$pending_claims= mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM claims WHERE claim_status='pending'"))[0];
$activity_logs_table_exists = $conn->query("SHOW TABLES LIKE 'activity_logs'")->num_rows > 0;
$reward_activity_count = 0;
if ($activity_logs_table_exists) {
    $reward_activity_count = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM activity_logs WHERE action_type='award_points'"))[0];
}
?>
<style>
.admin-dashboard {
    background: var(--bg-body);
    min-height: 95vh;
    padding: 3rem 0;
}
.power-stat-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 1.5rem;
    transition: all 0.4s var(--anim-ease);
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}
.power-stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    border-color: var(--primary-accent);
}
.power-stat-card::after {
    content: '';
    position: absolute; bottom: 0; left: 0; right: 0;
    height: 4px;
}
.stat-lost::after { background: var(--color-lost); }
.stat-found::after { background: var(--primary-accent); }
.stat-matched::after { background: var(--color-matched); }
.stat-users::after { background: var(--color-found); }
.stat-claims::after { background: var(--secondary-accent); }

.admin-nav-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 1.5rem;
    text-align: center;
    color: var(--text-main);
    text-decoration: none;
    transition: all 0.3s ease;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}
.admin-nav-card:hover {
    transform: translateY(-5px);
    border-color: var(--primary-accent);
    box-shadow: 0 10px 20px rgba(0,0,0,0.05);
}
.admin-nav-card i {
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    color: var(--primary-accent);
}
</style>

<div class="admin-dashboard">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5 reveal">
            <div>
                <p class="text-primary fw-bold small text-uppercase mb-1" style="letter-spacing: .15em;">Control Center</p>
                <h2 class="fw-800 text-dark mb-0" style="font-size: 2.4rem;">Administrative Terminal</h2>
            </div>
            <div class="glass-form-container py-3 px-4 d-flex align-items-center gap-3">
                <div class="text-end">
                    <small class="text-muted d-block">Core Status</small>
                    <span class="text-success fw-bold">ONLINE</span>
                </div>
                <div class="pulse-ring" style="color: var(--color-found);">
                    <i class="bi bi-circle-fill fs-5"></i>
                </div>
            </div>
        </div>

        <!-- Power Stats -->
        <div class="row g-4 mb-5 stagger-children">
            <div class="col-md-4 col-lg-2 reveal">
                <div class="power-stat-card stat-lost">
                    <small class="text-muted d-block mb-1">Lost Items</small>
                    <h2 class="text-dark fw-800 mb-0"><?= $total_lost ?></h2>
                </div>
            </div>
            <div class="col-md-4 col-lg-2 reveal">
                <div class="power-stat-card stat-found">
                    <small class="text-muted d-block mb-1">Found Items</small>
                    <h2 class="text-dark fw-800 mb-0"><?= $total_found ?></h2>
                </div>
            </div>
            <div class="col-md-4 col-lg-3 reveal">
                <div class="power-stat-card stat-matched">
                    <small class="text-muted d-block mb-1">Resolved Cases</small>
                    <h2 class="text-dark fw-800 mb-0"><?= $total_matched ?></h2>
                </div>
            </div>
            <div class="col-md-6 col-lg-2 reveal">
                <div class="power-stat-card stat-users">
                    <small class="text-muted d-block mb-1">Total Residents</small>
                    <h2 class="text-dark fw-800 mb-0"><?= $total_users ?></h2>
                </div>
            </div>
            <div class="col-md-6 col-lg-3 reveal">
                <div class="power-stat-card stat-claims">
                    <small class="text-muted d-block mb-1">Awaiting Approval</small>
                    <h2 class="text-dark fw-800 mb-0"><?= $pending_claims ?></h2>
                </div>
            </div>
        </div>

        <!-- Navigation Grid -->
        <div class="row g-4 mb-5 stagger-children">
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="manage_lost.php" class="admin-nav-card card-3d">
                    <i class="bi bi-clipboard-x"></i>
                    <small class="fw-bold">Lost Items</small>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="manage_found.php" class="admin-nav-card card-3d">
                    <i class="bi bi-clipboard-check"></i>
                    <small class="fw-bold">Found Items</small>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="review_claims.php" class="admin-nav-card card-3d">
                    <i class="bi bi-person-check"></i>
                    <small class="fw-bold">Claims</small>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="manage_users.php" class="admin-nav-card card-3d">
                    <i class="bi bi-people"></i>
                    <small class="fw-bold">Users</small>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="unclaimed_items.php" class="admin-nav-card card-3d">
                    <i class="bi bi-archive"></i>
                    <small class="fw-bold">Archive</small>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="reports.php" class="admin-nav-card card-3d">
                    <i class="bi bi-graph-up-arrow"></i>
                    <small class="fw-bold">Reports</small>
                </a>
            </div>
            <div class="col-6 col-md-4 col-lg-2 reveal">
                <a href="activity_logs.php" class="admin-nav-card card-3d">
                    <i class="bi bi-journal-text"></i>
                    <small class="fw-bold">Audit Logs</small>
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8 reveal">
                <div class="glass-form-container h-100">
                    <h5 class="text-dark mb-4"><i class="bi bi-activity me-2"></i>Live System Pulse</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-reveal mb-0">
                            <thead>
                                <tr class="text-muted small border-0">
                                    <th>Event</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody class="small text-dark">
                                <tr>
                                    <td>Item Expiry System</td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success">Active</span></td>
                                    <td><a href="unclaimed_items.php" class="btn btn-link btn-sm p-0">Monitor</a></td>
                                </tr>
                                <tr>
                                    <td>Matching Engine</td>
                                    <td><span class="badge bg-success bg-opacity-10 text-success">Running</span></td>
                                    <td><span class="text-muted">Auto</span></td>
                                </tr>
                                <tr>
                                    <td>Multi-language Core</td>
                                    <td><span class="badge bg-info bg-opacity-10 text-info">7 Active</span></td>
                                    <td><span class="text-muted">System</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 reveal">
                <div class="glass-form-container">
                    <h5 class="text-dark mb-4"><i class="bi bi-bell me-2"></i>Quick Alerts</h5>
                    <div class="d-grid gap-3">
                        <a href="emergency_alerts.php" class="btn btn-outline-danger w-100 py-2">
                            <i class="bi bi-megaphone me-2"></i> Broadcast Emergency
                        </a>
                        <button class="btn btn-outline-info w-100 py-2">
                            <i class="bi bi-file-earmark-pdf me-2"></i> Generate Monthly Report
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
