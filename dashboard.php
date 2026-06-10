<?php
$pageTitle = "Claim Receipt | Admin";
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/notifications_enhanced.php';
require_once '../includes/claim_verification.php';
requireAdmin();
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$claim_id = (int)($_GET['claim_id'] ?? 0);
$claim = null;
$receipt_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $claim_id) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $receipt_error = 'Error confirming collection.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM claims WHERE claim_id = ?");
        $stmt->bind_param("i", $claim_id);
        $stmt->execute();
        $claim_row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($claim_row && $claim_row['claim_status'] === 'approved') {
            $new_item_status = $claim_row['claim_type'] === 'lost' ? 'recovered' : 'returned';
            $table = $claim_row['claim_type'] === 'lost' ? 'lost_items' : 'found_items';

            $update_claim = $conn->prepare("UPDATE claims SET claim_status = 'collected', collected_at = NOW() WHERE claim_id = ?");
            $update_claim->bind_param("i", $claim_id);
            $update_claim->execute();
            $update_claim->close();

            $item_stmt = $conn->prepare("UPDATE $table SET status = ? WHERE item_id = ?");
            $item_stmt->bind_param("si", $new_item_status, $claim_row['item_id']);
            $item_stmt->execute();
            $item_stmt->close();

            $item_title_stmt = $conn->prepare("SELECT title FROM $table WHERE item_id = ?");
            $item_title_stmt->bind_param("i", $claim_row['item_id']);
            $item_title_stmt->execute();
            $item_title_row = $item_title_stmt->get_result()->fetch_assoc();
            $item_title_stmt->close();
            $item_title = $item_title_row['title'] ?? 'Item';

            createNotification($conn, (int)$claim_row['user_id'], "Collection confirmed for '{$item_title}'. Your receipt is ready.", 'system', (int)$claim_row['item_id'], true, true);
            logActivity($conn, (int)$_SESSION['user_id'], 'collection_confirmed', (int)$claim_row['item_id'], (int)$claim_row['user_id'], ['claim_id' => $claim_id, 'status' => 'collected']);
        }
    }
}

if ($claim_id) {
    $stmt = $conn->prepare("SELECT c.*, u.full_name as claimant_name, u.email as claimant_email, u.phone as claimant_phone, a.full_name as verified_by_name FROM claims c JOIN users u ON c.user_id = u.user_id LEFT JOIN users a ON c.verified_by = a.user_id WHERE c.claim_id = ?");
    $stmt->bind_param("i", $claim_id);
    $stmt->execute();
    $claim = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($claim) {
        if (!in_array($claim['claim_status'], ['approved', 'collected'], true)) {
            $receipt_error = 'Receipt generation is only available after approval.';
            $claim = null;
        } else {
            $table = $claim['claim_type'] === 'lost' ? 'lost_items' : 'found_items';
            $item_stmt = $conn->prepare("SELECT title, description, category, location, status FROM $table WHERE item_id = ?");
            $item_stmt->bind_param("i", $claim['item_id']);
            $item_stmt->execute();
            $item = $item_stmt->get_result()->fetch_assoc();
            $item_stmt->close();
            $claim['item'] = $item ?: [];
        }
    } else {
        $receipt_error = 'Claim not found.';
    }
} else {
    $receipt_error = 'No claim specified.';
}

$generated_at = date('F j, Y g:i A');
$receipt_id = $claim_id ? 'CR-' . str_pad($claim_id, 6, '0', STR_PAD_LEFT) : '';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0"><i class="bi bi-receipt"></i> Claim Confirmation Receipt</h5>
                        <small>Digital receipt for verified claim collection</small>
                    </div>
                    <button class="btn btn-outline-light" onclick="window.print();"><i class="bi bi-printer"></i> Print</button>
                </div>
                <div class="card-body">
                    <?php if ($receipt_error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($receipt_error) ?></div>
                        <a href="review_claims.php" class="btn btn-primary">Back to Claims</a>
                    <?php else: ?>
                        <?php if ($claim['claim_status'] === 'approved'): ?>
                            <div class="alert alert-warning">
                                <strong>Action Required:</strong> Confirm that the claimant has collected the item. This will finalize the record and enable the receipt.
                            </div>
                            <form method="POST" class="mb-4">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-check2-circle me-2"></i> Confirm Collection
                                </button>
                                <a href="review_claims.php" class="btn btn-secondary ms-2">Back to Claims</a>
                            </form>
                        <?php endif; ?>

                        <div class="d-flex justify-content-between mb-4">
                            <div>
                                <h6 class="text-muted">Receipt ID</h6>
                                <strong><?= htmlspecialchars($receipt_id) ?></strong>
                            </div>
                            <div>
                                <h6 class="text-muted">Generated</h6>
                                <strong><?= htmlspecialchars($generated_at) ?></strong>
                            </div>
                        </div>

                        <div class="mb-4">
                            <h6 class="text-uppercase text-muted small">Claimant Information</h6>
                            <p class="mb-1"><strong><?= htmlspecialchars($claim['claimant_name']) ?></strong></p>
                            <p class="mb-1">Email: <?= htmlspecialchars($claim['claimant_email']) ?></p>
                            <p class="mb-0">Phone: <?= htmlspecialchars($claim['claimant_phone']) ?></p>
                        </div>

                        <div class="mb-4">
                            <h6 class="text-uppercase text-muted small">Item Details</h6>
                            <p class="mb-1"><strong><?= htmlspecialchars($claim['item']['title'] ?? 'Unknown item') ?></strong></p>
                            <p class="mb-1">Category: <?= htmlspecialchars($claim['item']['category'] ?? 'Unknown') ?></p>
                            <p class="mb-1">Location: <?= htmlspecialchars($claim['item']['location'] ?? 'Unknown') ?></p>
                            <p class="mb-0">Claim Type: <?= ucfirst(htmlspecialchars($claim['claim_type'])) ?></p>
                        </div>

                        <div class="mb-4">
                            <h6 class="text-uppercase text-muted small">Verification Answers</h6>
                            <p class="mb-2"><strong>Q1:</strong> <?= htmlspecialchars($claim['question_1'] ?? 'Unknown question') ?><br><strong>Answer:</strong> <?= htmlspecialchars($claim['answer_1'] ?? 'No answer provided') ?></p>
                            <p class="mb-2"><strong>Q2:</strong> <?= htmlspecialchars($claim['question_2'] ?? 'Unknown question') ?><br><strong>Answer:</strong> <?= htmlspecialchars($claim['answer_2'] ?? 'No answer provided') ?></p>
                            <p class="mb-0"><strong>Q3:</strong> <?= htmlspecialchars($claim['question_3'] ?? 'Unknown question') ?><br><strong>Answer:</strong> <?= htmlspecialchars($claim['answer_3'] ?? 'No answer provided') ?></p>
                        </div>

                        <div class="mb-4">
                            <h6 class="text-uppercase text-muted small">Verification Summary</h6>
                            <p class="mb-1">Claim Status: <strong><?= ucfirst(str_replace('_', ' ', htmlspecialchars($claim['claim_status']))) ?></strong></p>
                            <p class="mb-1">Verified by: <strong><?= htmlspecialchars($claim['verified_by_name'] ?? 'System') ?></strong></p>
                            <p class="mb-0">Collection confirmed by admin and receipt generated.</p>
                        </div>

                        <div class="alert alert-success">
                            <strong>Confirmation:</strong> This digital receipt confirms that ownership has been verified and the item is cleared for collection by the claimant.
                        </div>

                        <div class="text-end">
                            <a href="review_claims.php" class="btn btn-secondary">Back to Claims</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
