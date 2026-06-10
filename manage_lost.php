<?php
$pageTitle = "Manage Found Items | Admin Dashboard";
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/notifications_enhanced.php';
require_once '../includes/claim_verification.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$success = $error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id']) && isset($_POST['status'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = "Error updating item status.";
    } else {
    $item_id = (int)$_POST['item_id'];
    $status = $_POST['status'];
    $valid_statuses = ['found', 'returned', 'claimed', 'unclaimed', 'auctioned', 'donated', 'disposed'];
    
    if (in_array($status, $valid_statuses)) {
        $old_stmt = $conn->prepare("SELECT status FROM found_items WHERE item_id = ?");
        $old_stmt->bind_param("i", $item_id);
        $old_stmt->execute();
        $old_row = $old_stmt->get_result()->fetch_assoc();
        $old_stmt->close();
        $old_status = $old_row['status'] ?? '';

        $stmt = $conn->prepare("UPDATE found_items SET status = ? WHERE item_id = ?");
        $stmt->bind_param("si", $status, $item_id);
        if ($stmt->execute()) {
            $success = "Item status updated successfully.";
            if ($old_status && $old_status !== $status) {
                notifyStatusChange($conn, $item_id, $old_status, $status, 'found');
                logActivity($conn, (int)$_SESSION['user_id'], 'update_status', $item_id, null, ['from' => $old_status, 'to' => $status, 'actor' => 'admin']);
            }
        } else {
            $error = "Error updating item status.";
        }
        $stmt->close();
    } else {
        $error = "Invalid status.";
    }
    }
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_item_id'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = "Error deleting item.";
    } else {
    $item_id = (int)$_POST['delete_item_id'];
    $stmt = $conn->prepare("DELETE FROM found_items WHERE item_id = ?");
    $stmt->bind_param("i", $item_id);
    if ($stmt->execute()) {
        $success = "Item deleted successfully.";
        logActivity($conn, (int)$_SESSION['user_id'], 'delete_item', $item_id, null, ['actor' => 'admin', 'type' => 'found']);
    } else {
        $error = "Error deleting item.";
    }
    $stmt->close();
    }
}

// Get found items
$result = $conn->query("
    SELECT fi.*, u.full_name as reporter_name, u.email as reporter_email
    FROM found_items fi
    JOIN users u ON fi.user_id = u.user_id
    ORDER BY fi.created_at DESC
");
$found_items = $result->fetch_all(MYSQLI_ASSOC);
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Manage Found Items</h4>
    <a href="dashboard.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back to Dashboard</a>
  </div>
  
  <?php if ($success): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <h5 class="mb-0">Found Items (<?php echo count($found_items); ?>)</h5>
    </div>
    <div class="card-body p-0">
      <?php if (empty($found_items)): ?>
        <div class="p-4 text-center text-muted">No found items reported yet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Category</th>
                <th>Location</th>
                <th>Reporter</th>
                <th>Status</th>
                <th>Date Found</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($found_items as $item): ?>
                <tr>
                  <td><?php echo $item['item_id']; ?></td>
                  <td><?php echo htmlspecialchars($item['title']); ?></td>
                  <td><?php echo htmlspecialchars($item['category']); ?></td>
                  <td><?php echo htmlspecialchars($item['location']); ?></td>
                  <td><?php echo htmlspecialchars($item['reporter_name']); ?><br><small class="text-muted"><?php echo htmlspecialchars($item['reporter_email']); ?></small></td>
                  <td>
                    <span class="badge bg-<?php 
                      echo $item['status'] === 'found' ? 'primary' : 
                           ($item['status'] === 'returned' ? 'success' : 
                           ($item['status'] === 'claimed' ? 'info' : 'secondary')); 
                    ?>"><?php echo ucfirst($item['status']); ?></span>
                  </td>
                  <td><?php echo $item['date_found']; ?></td>
                  <td>
                    <div class="btn-group" role="group">
                      <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                        Update Status
                      </button>
                      <ul class="dropdown-menu">
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="found">
                            <button type="submit" class="dropdown-item">Found</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="returned">
                            <button type="submit" class="dropdown-item">Returned</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="claimed">
                            <button type="submit" class="dropdown-item">Claimed</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="unclaimed">
                            <button type="submit" class="dropdown-item">Unclaimed</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="auctioned">
                            <button type="submit" class="dropdown-item">Auctioned</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="donated">
                            <button type="submit" class="dropdown-item">Donated</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                            <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                            <input type="hidden" name="status" value="disposed">
                            <button type="submit" class="dropdown-item">Disposed</button>
                          </form></li>
                      </ul>
                      <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this item?')">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken()); ?>">
                        <input type="hidden" name="delete_item_id" value="<?php echo $item['item_id']; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require_once '../includes/footer.php'; ?>
