<?php
/**
 * Admin/Librarian - Borrow Requests
 * Approve or reject student requests
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_helper.php';
requireRole(['admin', 'librarian']);

$pdo = getDB();
$pageTitle = 'Borrow Requests';
$message = '';
$messageType = '';


if (isset($_GET['approve'])) {
    $reqId = (int)$_GET['approve'];
    
    // Fetch the request details
    $stmt = $pdo->prepare("SELECT br.*, b.available_copies, b.title FROM borrow_requests br JOIN books b ON br.book_id = b.id WHERE br.id = ? AND br.status = 'pending'");
    $stmt->execute([$reqId]);
    $req = $stmt->fetch();
    
    if ($req && $req['available_copies'] > 0) {
        // Begin transaction for data consistency
        $pdo->beginTransaction();
        try {
            // 1. Update request status
            $pdo->prepare("UPDATE borrow_requests SET status='approved', approved_by=?, approved_at=NOW() WHERE id=?")
                ->execute([$_SESSION['user_id'], $reqId]);
            
            // 2. Create borrow history record
            $borrowDate = date('Y-m-d');
            $dueDate    = date('Y-m-d', strtotime('+' . BORROW_DAYS . ' days'));
            $pdo->prepare("INSERT INTO borrow_history (user_id, book_id, borrow_date, due_date, issued_by) VALUES (?,?,?,?,?)")
                ->execute([$req['user_id'], $req['book_id'], $borrowDate, $dueDate, $_SESSION['user_id']]);
            
            // 3. Decrease available copies
            $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?")
                ->execute([$req['book_id']]);
            
            $pdo->commit();
            
            logActivity($_SESSION['user_id'], 'book_borrowed', "Approved borrow for book: " . $req['title']);
            $message = 'Request approved. Book issued for ' . BORROW_DAYS . ' days (due: ' . date('d M Y', strtotime($dueDate)) . ')';
            $messageType = 'success';
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = 'Error processing request: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } elseif ($req && $req['available_copies'] <= 0) {
        $message = 'Cannot approve — no copies available.';
        $messageType = 'warning';
    } else {
        $message = 'Request not found or already processed.';
        $messageType = 'warning';
    }
}

// ============================================================
// Reject a borrow request
// ============================================================
if (isset($_GET['reject'])) {
    $reqId = (int)$_GET['reject'];
    $pdo->prepare("UPDATE borrow_requests SET status='rejected', approved_by=?, approved_at=NOW() WHERE id=? AND status='pending'")
        ->execute([$_SESSION['user_id'], $reqId]);
    logActivity($_SESSION['user_id'], 'request_rejected', "Borrow request ID $reqId rejected");
    $message = 'Request rejected.';
    $messageType = 'info';
}

// Filter
$statusFilter = $_GET['status'] ?? 'pending';
$validStatuses = ['pending', 'approved', 'rejected', 'cancelled', 'all'];
if (!in_array($statusFilter, $validStatuses)) $statusFilter = 'pending';

$where = $statusFilter !== 'all' ? "WHERE br.status = '$statusFilter'" : "WHERE 1=1";

$requests = $pdo->query(
    "SELECT br.*, u.full_name, u.username, u.student_id, b.title, b.available_copies,
     a.name as author_name, approver.full_name as approved_by_name
     FROM borrow_requests br
     JOIN users u ON br.user_id = u.id
     JOIN books b ON br.book_id = b.id
     JOIN authors a ON b.author_id = a.id
     LEFT JOIN users approver ON br.approved_by = approver.id
     $where
     ORDER BY br.request_date DESC
     LIMIT 100"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<div class="container-fluid">
    
    <div class="page-header">
        <h1><i class="bi bi-inbox me-2"></i>Borrow Requests</h1>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
        <?= e($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Status Filter  -->
    <ul class="nav nav-tabs mb-3">
        <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $val => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $statusFilter === $val ? 'active' : '' ?>" href="?status=<?= $val ?>">
                <?= $label ?>
                <?php if ($val === 'pending'): ?>
                <?php 
                    $pCount = $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status='pending'")->fetchColumn();
                    if ($pCount > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $pCount ?></span>
                <?php endif; endif; ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student</th>
                        <th>Book</th>
                        <th>Available</th>
                        <th>Request Date</th>
                        <th>Status</th>
                        <th>Processed By</th>
                        <?php if ($statusFilter === 'pending'): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($requests)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No requests found.</td></tr>
                <?php else: ?>
                <?php foreach ($requests as $i => $req): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td>
                        <div class="fw-600"><?= e($req['full_name']) ?></div>
                        <small class="text-muted"><?= e($req['username']) ?></small>
                        <?php if ($req['student_id']): ?>
                        <br><small class="text-muted"><?= e($req['student_id']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="fw-600"><?= e($req['title']) ?></div>
                        <small class="text-muted"><?= e($req['author_name']) ?></small>
                    </td>
                    <td class="text-center">
                        <span class="badge-status <?= $req['available_copies'] > 0 ? 'status-available' : 'status-borrowed' ?>">
                            <?= $req['available_copies'] ?> left
                        </span>
                    </td>
                    <td><small><?= date('d M Y H:i', strtotime($req['request_date'])) ?></small></td>
                    <td>
                        <span class="badge-status status-<?= e($req['status']) ?>">
                            <?= e(ucfirst($req['status'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ($req['approved_by_name']): ?>
                        <small><?= e($req['approved_by_name']) ?><br>
                        <?= date('d M Y', strtotime($req['approved_at'])) ?></small>
                        <?php else: ?>
                        <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <?php if ($statusFilter === 'pending'): ?>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="?approve=<?= $req['id'] ?>&status=pending" 
                               class="btn btn-success btn-sm"
                               data-confirm="Approve this borrow request for '<?= e($req['title']) ?>'?">
                                <i class="bi bi-check-lg me-1"></i>Approve
                            </a>
                            <a href="?reject=<?= $req['id'] ?>&status=pending" 
                               class="btn btn-danger btn-sm"
                               data-confirm="Reject this request?">
                                <i class="bi bi-x-lg me-1"></i>Reject
                            </a>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>
<?php
$inlineScript = "const BASE_URL = '" . APP_URL . "';";
require_once __DIR__ . '/../includes/footer.php'; 
?>
