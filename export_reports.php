<?php
$pageTitle = "Emergency Alerts | Admin Dashboard";
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/emergency_mode.php';
require_once '../includes/hostel_management.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$admin_id = (int)$_SESSION['user_id'];
$hostel_id = null;
$search = trim($_GET['search'] ?? '');
$urgency_filter = $_GET['urgency'] ?? 'all';
$valid_urgencies = ['low', 'medium', 'high', 'critical', 'all'];
if (!in_array($urgency_filter, $valid_urgencies, true)) {
    $urgency_filter = 'all';
}

function bindParams(mysqli_stmt $stmt, string $types, array &$params) {
    $refs = [];
    foreach ($params as $key => $value) {
        $refs[$key] = &$params[$key];
    }
    array_unshift($refs, $types);
    return $stmt->bind_param(...$refs);
}

// Determine the admin user's assigned hostel, if available
$user_hostel_stmt = $conn->prepare("SELECT hostel_id FROM users WHERE user_id = ? LIMIT 1");
$user_hostel_stmt->bind_param("i", $admin_id);
$user_hostel_stmt->execute();
$user_hostel = $user_hostel_stmt->get_result()->fetch_assoc();
$user_hostel_stmt->close();
if (!empty($user_hostel['hostel_id'])) {
    $hostel_id = (int)$user_hostel['hostel_id'];
}

$hostel_name = '';
if ($hostel_id !== null) {
    $hostel_info = getHostelById($conn, $hostel_id);
    $hostel_name = $hostel_info['hostel_name'] ?? '';
}

// Handle resolving alert
if (isset($_POST['action']) && $_POST['action'] === 'resolve' && isset($_POST['alert_id'])) {
    $alert_id = (int)$_POST['alert_id'];
    resolveEmergencyAlert($conn, $alert_id);
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit();
}

// Check if emergency_alerts table exists
$tableExists = $conn->query("SHOW TABLES LIKE 'emergency_alerts'")->num_rows > 0;

if (!$tableExists) {
    $active_alerts = [];
    $resolved_alerts = [];
} else {
    // Get active alerts
    $active_conditions = ["ea.is_resolved = 0"];
    $active_params = [];
    $active_types = '';

    if ($hostel_id !== null) {
        $active_conditions[] = "ea.hostel_id = ?";
        $active_types .= 'i';
        $active_params[] = $hostel_id;
    }

    if ($urgency_filter !== 'all') {
        $active_conditions[] = "ea.urgency_level = ?";
        $active_types .= 's';
        $active_params[] = $urgency_filter;
    }

    if ($search !== '') {
        $active_conditions[] = "(
            ea.alert_message LIKE ? OR
            u.full_name LIKE ? OR
            li.title LIKE ? OR
            li.location LIKE ?
        )";
        $active_types .= 'ssss';
        $search_term = "%{$search}%";
        $active_params[] = $search_term;
        $active_params[] = $search_term;
        $active_params[] = $search_term;
        $active_params[] = $search_term;
    }

    $active_sql = "
        SELECT ea.*, u.full_name as reporter_name, u.phone, li.title as item_title, li.category, li.location, li.image_paths
        FROM emergency_alerts ea
        JOIN users u ON ea.user_id = u.user_id
        LEFT JOIN lost_items li ON ea.item_id = li.item_id
        WHERE " . implode(' AND ', $active_conditions) . "
        ORDER BY ea.urgency_level DESC, ea.alert_id DESC
    ";

    $stmt = $conn->prepare($active_sql);
    if ($active_types !== '') {
        bindParams($stmt, $active_types, $active_params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $active_alerts = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Get resolved alerts
    $resolved_conditions = ["ea.is_resolved = 1"];
    $resolved_params = [];
    $resolved_types = '';

    if ($hostel_id !== null) {
        $resolved_conditions[] = "ea.hostel_id = ?";
        $resolved_types .= 'i';
        $resolved_params[] = $hostel_id;
    }

    if ($urgency_filter !== 'all') {
        $resolved_conditions[] = "ea.urgency_level = ?";
        $resolved_types .= 's';
        $resolved_params[] = $urgency_filter;
    }

    if ($search !== '') {
        $resolved_conditions[] = "(
            ea.alert_message LIKE ? OR
            u.full_name LIKE ? OR
            li.title LIKE ? OR
            li.location LIKE ?
        )";
        $resolved_types .= 'ssss';
        $resolved_params[] = $search_term;
        $resolved_params[] = $search_term;
        $resolved_params[] = $search_term;
        $resolved_params[] = $search_term;
    }

    $resolved_sql = "
        SELECT ea.*, u.full_name as reporter_name, li.title as item_title
        FROM emergency_alerts ea
        JOIN users u ON ea.user_id = u.user_id
        LEFT JOIN lost_items li ON ea.item_id = li.item_id
        WHERE " . implode(' AND ', $resolved_conditions) . "
        ORDER BY ea.resolved_at DESC
        LIMIT 20
    ";

    $resolved_stmt = $conn->prepare($resolved_sql);
    if ($resolved_types !== '') {
        bindParams($resolved_stmt, $resolved_types, $resolved_params);
    }
    $resolved_stmt->execute();
    $resolved_result = $resolved_stmt->get_result();
    $resolved_alerts = $resolved_result->fetch_all(MYSQLI_ASSOC);
    $resolved_stmt->close();
}
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h4><i class="bi bi-exclamation-triangle"></i> Emergency Alerts</h4>
            <small class="text-danger">High-priority items requiring immediate attention</small>
        </div>
        <div class="col-auto text-end">
            <?php if ($hostel_name): ?>
                <span class="badge bg-info text-dark fs-6">Hostel: <?= htmlspecialchars($hostel_name) ?></span>
            <?php else: ?>
                <span class="badge bg-primary fs-6">Global Admin View</span>
            <?php endif; ?>
            <span class="badge bg-danger fs-6"><?= count($active_alerts) ?> Active</span>
            <span class="badge bg-secondary fs-6"><?= count($resolved_alerts) ?> Resolved</span>
        </div>
    </div>
    <div class="row mb-4">
        <div class="col-md-8">
            <form class="row g-2 align-items-center" method="GET">
                <div class="col-md-5">
                    <input type="search" name="search" class="form-control" placeholder="Search alerts, reporter, item, location" value="<?= htmlspecialchars($search) ?>" />
                </div>
                <div class="col-md-3">
                    <select name="urgency" class="form-select">
                        <option value="all" <?= $urgency_filter === 'all' ? 'selected' : '' ?>>All Urgencies</option>
                        <option value="critical" <?= $urgency_filter === 'critical' ? 'selected' : '' ?>>Critical</option>
                        <option value="high" <?= $urgency_filter === 'high' ? 'selected' : '' ?>>High</option>
                        <option value="medium" <?= $urgency_filter === 'medium' ? 'selected' : '' ?>>Medium</option>
                        <option value="low" <?= $urgency_filter === 'low' ? 'selected' : '' ?>>Low</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filter Alerts</button>
                    <a href="emergency_alerts.php" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Active Alerts -->
    <div class="mb-5">
        <h5 class="mb-3">🚨 Active Emergency Alerts</h5>
        <?php if (empty($active_alerts)): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> No active emergency alerts at the moment.
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($active_alerts as $alert): ?>
                    <div class="col-lg-6 mb-3">
                        <div class="card border-danger border-2">
                            <div class="card-header bg-danger text-white">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-0">🚨 <?= htmlspecialchars($alert['alert_message'] ?? 'Emergency Alert') ?></h6>
                                        <small>Reported by: <?= htmlspecialchars($alert['reporter_name']) ?></small>
                                    </div>
                                    <span class="badge bg-light text-dark"><?= strtoupper(htmlspecialchars($alert['urgency_level'] ?? 'high')) ?></span>
                                </div>
                            </div>
                            <div class="card-body">
                                <p class="small mb-2"><?= htmlspecialchars($alert['alert_message'] ?? 'No alert details provided.') ?></p>
                                
                                <div class="bg-light p-2 rounded small mb-2">
                                    <strong>Item:</strong> <?= htmlspecialchars($alert['item_title']) ?><br>
                                    <strong>Category:</strong> <?= htmlspecialchars($alert['category']) ?><br>
                                    <strong>Location:</strong> <?= htmlspecialchars($alert['location']) ?><br>
                                    <strong>Contact:</strong> <?= htmlspecialchars($alert['phone']) ?>
                                </div>
                                
                                <div class="alert alert-warning small mb-2">
                                    <i class="bi bi-info-circle"></i> This alert has been broadcast to all residents.
                                </div>
                                
                                <form method="POST">
                                    <input type="hidden" name="alert_id" value="<?= $alert['alert_id'] ?>">
                                    <input type="hidden" name="action" value="resolve">
                                    <button type="submit" class="btn btn-success btn-sm w-100">
                                        <i class="bi bi-check-circle"></i> Mark Resolved
                                    </button>
                                </form>
                            </div>
                            <div class="card-footer text-muted small">
                                <?= isset($alert['created_at']) ? date('M j, Y g:i A', strtotime($alert['created_at'])) : 'Alert ID #' . $alert['alert_id'] ?>
                                <?php if (isset($alert['created_at'])): ?>
                                    (<?= round((time() - strtotime($alert['created_at'])) / 3600) ?> hours ago)
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Resolved Alerts -->
    <div>
        <h5 class="mb-3">✓ Recently Resolved</h5>
        <div class="card">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>Alert</th>
                            <th>Item</th>
                            <th>Reporter</th>
                            <th>Reported</th>
                            <th>Resolved</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resolved_alerts as $alert): ?>
                            <tr>
                                <td><small><?= htmlspecialchars(substr($alert['alert_message'] ?? 'Alert', 0, 30)) ?></small></td>
                                <td><small><?= htmlspecialchars($alert['item_title']) ?></small></td>
                                <td><small><?= htmlspecialchars($alert['reporter_name']) ?></small></td>
                                <td><small><?= isset($alert['created_at']) ? date('M j, g:i A', strtotime($alert['created_at'])) : 'N/A' ?></small></td>
                                <td><small><?= isset($alert['resolved_at']) ? date('M j, g:i A', strtotime($alert['resolved_at'])) : 'N/A' ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
