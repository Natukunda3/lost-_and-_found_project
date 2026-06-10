<?php
$pageTitle = "Activity Logs | Admin Dashboard";
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$filter_type = $_GET['type'] ?? 'all';
$limit = 200;

// Check if activity_logs table exists
$tableExists = $conn->query("SHOW TABLES LIKE 'activity_logs'")->num_rows > 0;

if (!$tableExists) {
    $logs = [];
} else {
    // Get activity logs
    if ($filter_type === 'all') {
        $stmt = $conn->prepare("
            SELECT al.*, u.full_name as actor_name
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.user_id
            ORDER BY al.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
    } else {
        $stmt = $conn->prepare("
            SELECT al.*, u.full_name as actor_name
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.user_id
            WHERE al.action_type = ?
            ORDER BY al.created_at DESC
            LIMIT ?
        ");
        $stmt->bind_param("si", $filter_type, $limit);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $logs = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$action_types = [
    'report_lost' => 'Report Lost Item',
    'report_found' => 'Report Found Item',
    'claim' => 'Submit Claim',
    'approve' => 'Approve Claim',
    'reject' => 'Reject Claim',
    'message' => 'Send Message',
    'verify_claim' => 'Verify Claim',
    'award_points' => 'Award Points',
    'role_changed' => 'Role Changed',
    'emergency_alert_created' => 'Emergency Alert Created',
    'auction_created' => 'Auction Created'
];
?>

<style>
.audit-page {
    background: #0d1117;
    min-height: 95vh;
    padding: 3rem 0;
}
.log-table-glass {
    background: rgba(255, 255, 255, 0.02);
    backdrop-filter: blur(15px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    overflow: hidden;
}
.badge-soft {
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(255, 255, 255, 0.1);
    color: #fff;
}
</style>

<div class="audit-page">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-5 reveal">
            <div>
                <h2 class="fw-800 text-white mb-1"><i class="bi bi-journal-text text-primary me-2"></i>Activity Audit Trail</h2>
                <p class="text-white-50 mb-0">Full transparency and logging for all system actions (Point xiii)</p>
            </div>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Dashboard
            </a>
        </div>
        
        <!-- Filters -->
        <div class="mb-4 reveal">
            <div class="glass-form-container py-2 px-3 d-inline-flex gap-2 align-items-center">
                <span class="text-white-50 small me-2">Filter By:</span>
                <a href="?type=all" class="btn <?= $filter_type === 'all' ? 'btn-primary' : 'btn-dark' ?> btn-sm rounded-pill px-3">All</a>
                <a href="?type=report_lost" class="btn <?= $filter_type === 'report_lost' ? 'btn-danger' : 'btn-dark' ?> btn-sm rounded-pill px-3">Lost</a>
                <a href="?type=report_found" class="btn <?= $filter_type === 'report_found' ? 'btn-info' : 'btn-dark' ?> btn-sm rounded-pill px-3">Found</a>
                <a href="?type=claim" class="btn <?= $filter_type === 'claim' ? 'btn-warning' : 'btn-dark' ?> btn-sm rounded-pill px-3">Claims</a>
            </div>
        </div>
        
        <div class="log-table-glass reveal">
            <div class="table-responsive">
                <table class="table table-dark table-hover table-reveal mb-0" style="font-size: 0.9rem;">
                    <thead>
                        <tr class="text-white-50 border-0">
                            <th class="ps-4">Timestamp</th>
                            <th>Actor</th>
                            <th>Operation</th>
                            <th>Description</th>
                            <th class="pe-4">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="stagger-children">
                        <?php foreach ($logs as $log): ?>
                            <tr class="reveal">
                                <td class="ps-4">
                                    <span class="text-white"><?= date('M j, Y', strtotime($log['created_at'])) ?></span>
                                    <br><small class="text-white-50"><?= date('g:i A', strtotime($log['created_at'])) ?></small>
                                </td>
                                <td>
                                    <?php if ($log['actor_name']): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="bg-primary rounded-circle" style="width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; font-size: 0.7rem;">
                                                <?= strtoupper(substr($log['actor_name'], 0, 1)) ?>
                                            </div>
                                            <span class="text-white"><?= htmlspecialchars($log['actor_name']) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-white-50 italic">[System]</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-soft">
                                        <?= $action_types[$log['action_type']] ?? ucfirst(str_replace('_', ' ', $log['action_type'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="text-white-50" style="max-width: 300px;">
                                        <?= htmlspecialchars($log['action']) ?>
                                        <?php if ($log['related_item_id']): ?>
                                            <span class="text-primary small">(ID: <?= $log['related_item_id'] ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="pe-4">
                                    <code class="text-info small"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></code>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="mt-4 text-white-50 text-center reveal">
            <small>Displaying the latest <?= count($logs) ?> system events</small>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
