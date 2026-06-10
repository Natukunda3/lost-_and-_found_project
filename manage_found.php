<?php
$pageTitle = "Finder Recognition | Admin";
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/feedback_system.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$admin_id = (int)$_SESSION['user_id'];
$hostel_id = (int)($_GET['hostel_id'] ?? 1);

// Get overall feedback statistics
$stats = getFeedbackStats($conn, $hostel_id);

// Get top-rated finders
$top_finders = getTopRatedFinders($conn, $hostel_id, 20);

// Get feedback insights
$insights = getFeedbackInsights($conn, $hostel_id);

// Handle recognition badge assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];
    $recognition_badge = $_POST['badge'] ?? 'honest_finder';
    
    $stmt = $conn->prepare("UPDATE users SET recognition_badge = ? WHERE user_id = ?");
    $stmt->bind_param("si", $recognition_badge, $user_id);
    $stmt->execute();
    $stmt->close();
    
    $top_finders = getTopRatedFinders($conn, $hostel_id, 20);
}
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col">
            <h4><i class="bi bi-award"></i> Finder Recognition Program</h4>
            <p class="text-muted">Recognize and celebrate highly-rated, honest finders in the community.</p>
        </div>
    </div>

    <!-- Statistics Summary -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-primary"><?= number_format($stats['total_feedbacks'] ?? 0) ?></h3>
                    <p class="text-muted small">Total Feedbacks</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success"><?= number_format($stats['average_rating'] ?? 0, 1) ?>/5</h3>
                    <p class="text-muted small">Average Rating</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info"><?= number_format($stats['positive_feedbacks'] ?? 0) ?></h3>
                    <p class="text-muted small">Positive Ratings</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-warning"><?= round(($stats['recommendation_rate'] ?? 0) * 100) ?>%</h3>
                    <p class="text-muted small">Would Recommend</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Top-Rated Finders -->
    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white">
            <h6 class="mb-0"><i class="bi bi-star"></i> Top-Rated Honest Finders</h6>
        </div>
        <div class="card-body">
            <?php if (!empty($top_finders)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Rank</th>
                                <th>Finder Name</th>
                                <th>Avg Rating</th>
                                <th>Feedbacks</th>
                                <th>Positive</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $rank = 1; foreach ($top_finders as $finder): ?>
                                <tr>
                                    <td>
                                        <?php if ($rank == 1): ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-trophy"></i> #1</span>
                                        <?php elseif ($rank == 2): ?>
                                            <span class="badge bg-secondary"><i class="bi bi-trophy"></i> #2</span>
                                        <?php elseif ($rank == 3): ?>
                                            <span class="badge bg-danger"><i class="bi bi-trophy"></i> #3</span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">#<?= $rank ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($finder['full_name']) ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span><?= number_format($finder['avg_rating'], 1) ?>/5</span>
                                            <div class="small">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="bi <?= $i <= round($finder['avg_rating']) ? 'bi-star-fill text-warning' : 'bi-star text-muted' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge bg-info"><?= $finder['feedback_count'] ?></span></td>
                                    <td><span class="badge bg-success"><?= $finder['positive_feedbacks'] ?></span></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?= $finder['user_id'] ?>">
                                            <select name="badge" class="form-select form-select-sm d-inline w-auto me-2">
                                                <option value="">No Badge</option>
                                                <option value="honest_finder">🏅 Honest Finder</option>
                                                <option value="community_hero">🦸 Community Hero</option>
                                                <option value="trusted_member">✓ Trusted Member</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-primary">Assign</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php $rank++; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-muted text-center">No feedback data available yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Feedback Insights -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="bi bi-chat-heart"></i> Positive Comments</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($insights['positive_comments'])): ?>
                        <ul class="list-unstyled">
                            <?php foreach ($insights['positive_comments'] as $comment): ?>
                                <li class="mb-2 pb-2 border-bottom">
                                    <small><strong><?= $comment['count'] ?>x</strong></small><br>
                                    <small><?= htmlspecialchars(substr($comment['feedback_text'], 0, 100)) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted small">No positive comments yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header bg-warning text-dark">
                    <h6 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Improvement Areas</h6>
                </div>
                <div class="card-body">
                    <?php if (!empty($insights['improvement_areas'])): ?>
                        <ul class="list-unstyled">
                            <?php foreach ($insights['improvement_areas'] as $comment): ?>
                                <li class="mb-2 pb-2 border-bottom">
                                    <small><strong><?= $comment['count'] ?>x</strong></small><br>
                                    <small><?= htmlspecialchars(substr($comment['feedback_text'], 0, 100)) ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted small">No improvement suggestions yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
