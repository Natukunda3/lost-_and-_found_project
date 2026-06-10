<?php
$pageTitle = "Manage Users | Admin Dashboard";
require_once '../includes/db.php';
require_once '../includes/auth.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$success = $error = '';

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id']) && isset($_POST['role'])) {
    $user_id = (int)$_POST['user_id'];
    $role = $_POST['role'];
    $valid_roles = ['admin', 'resident', 'hostel_manager', 'security'];
    
    if (in_array($role, $valid_roles)) {
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->bind_param("si", $role, $user_id);
        if ($stmt->execute()) {
            $success = "User role updated successfully.";
        } else {
            $error = "Error updating user role.";
        }
        $stmt->close();
    } else {
        $error = "Invalid role.";
    }
}

// Handle activation/deactivation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
    $user_id = (int)$_POST['toggle_user_id'];
    $stmt = $conn->prepare("UPDATE users SET is_active = 1 - is_active WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $success = "User status updated successfully.";
    } else {
        $error = "Error updating user status.";
    }
    $stmt->close();
}

// Handle delete (soft delete by deactivating)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user_id'])) {
    $user_id = (int)$_POST['delete_user_id'];
    $stmt = $conn->prepare("UPDATE users SET is_active = 0 WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $success = "User deactivated successfully.";
    } else {
        $error = "Error deactivating user.";
    }
    $stmt->close();
}

// Get users
$result = $conn->query("
    SELECT user_id, full_name, email, phone, room_number, role, is_active, points, reward_level, created_at
    FROM users
    ORDER BY created_at DESC
");
$users = $result->fetch_all(MYSQLI_ASSOC);
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Manage Users</h4>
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
      <h5 class="mb-0">Users (<?php echo count($users); ?>)</h5>
    </div>
    <div class="card-body p-0">
      <?php if (empty($users)): ?>
        <div class="p-4 text-center text-muted">No users registered yet.</div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Room</th>
                <th>Role</th>
                <th>Status</th>
                <th>Points</th>
                <th>Level</th>
                <th>Joined</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td><?php echo $user['user_id']; ?></td>
                  <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                  <td><?php echo htmlspecialchars($user['email']); ?></td>
                  <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                  <td><?php echo htmlspecialchars($user['room_number'] ?? 'N/A'); ?></td>
                  <td>
                    <span class="badge bg-<?php 
                      echo $user['role'] === 'admin' ? 'danger' : 
                           ($user['role'] === 'hostel_manager' ? 'warning' : 
                           ($user['role'] === 'security' ? 'info' : 'secondary')); 
                    ?>"><?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?></span>
                  </td>
                  <td>
                    <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'danger'; ?>">
                      <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                    </span>
                  </td>
                  <td><?php echo $user['points']; ?></td>
                  <td><?php echo ucfirst($user['reward_level']); ?></td>
                  <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                  <td>
                    <div class="btn-group" role="group">
                      <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                        Change Role
                      </button>
                      <ul class="dropdown-menu">
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <input type="hidden" name="role" value="resident">
                            <button type="submit" class="dropdown-item">Resident</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <input type="hidden" name="role" value="hostel_manager">
                            <button type="submit" class="dropdown-item">Hostel Manager</button>
                          </form></li>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <input type="hidden" name="role" value="security">
                            <button type="submit" class="dropdown-item">Security</button>
                          </form></li>
                        <?php if ($user['role'] !== 'admin'): ?>
                        <li><form method="post" class="px-2 py-1">
                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                            <input type="hidden" name="role" value="admin">
                            <button type="submit" class="dropdown-item">Admin</button>
                          </form></li>
                        <?php endif; ?>
                      </ul>
                      <form method="post" class="d-inline">
                        <input type="hidden" name="toggle_user_id" value="<?php echo $user['user_id']; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-warning">
                          <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                        </button>
                      </form>
                      <?php if ($user['role'] !== 'admin'): ?>
                      <form method="post" class="d-inline" onsubmit="return confirm('Are you sure you want to deactivate this user?')">
                        <input type="hidden" name="delete_user_id" value="<?php echo $user['user_id']; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                      <?php endif; ?>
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