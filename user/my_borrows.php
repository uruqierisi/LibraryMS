<?php
/**
 * Student - My Borrows
 * 
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_helper.php';
requireRole('student');

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Borrows';

// Cancel a pending request
if (isset($_GET['cancel_request'])) {
    $reqId = (int)$_GET['cancel_request'];
    $pdo->prepare("UPDATE borrow_requests SET status='cancelled' WHERE id=? AND user_id=? AND status='pending'")
        ->execute([$reqId, $userId]);
    redirectWithMessage(APP_URL . '/user/my_borrows.php', 'success', 'Request cancelled.');
}

// Active borrows
$activeBorrows = $pdo->prepare(
    "SELECT bh.*, b.title, b.cover_image, a.name as author_name,
     DATEDIFF(bh.due_date, CURDATE()) as days_remaining,
     f.total_amount as fine_amount, f.is_paid as fine_paid
     FROM borrow_history bh
     JOIN books b ON bh.book_id = b.id
     JOIN authors a ON b.author_id = a.id
     LEFT JOIN fines f ON f.borrow_id = bh.id
     WHERE bh.user_id = ? AND bh.status = 'borrowed'
     ORDER BY bh.due_date ASC"
);
$activeBorrows->execute([$userId]);
$activeBorrows = $activeBorrows->fetchAll();

// Pending requests
$pendingRequests = $pdo->prepare(
    "SELECT br.*, b.title, a.name as author_name, b.cover_image
     FROM borrow_requests br
     JOIN books b ON br.book_id = b.id
     JOIN authors a ON b.author_id = a.id
     WHERE br.user_id = ? AND br.status = 'pending'
     ORDER BY br.request_date DESC"
);
$pendingRequests->execute([$userId]);
$pendingRequests = $pendingRequests->fetchAll();

// Borrow history
$history = $pdo->prepare(
    "SELECT bh.*, b.title, a.name as author_name,
     f.total_amount as fine_amount, f.is_paid as fine_paid
     FROM borrow_history bh
     JOIN books b ON bh.book_id = b.id
     JOIN authors a ON b.author_id = a.id
     LEFT JOIN fines f ON f.borrow_id = bh.id
     WHERE bh.user_id = ? AND bh.status IN ('returned', 'overdue')
     ORDER BY bh.borrow_date DESC
     LIMIT 20"
);
$history->execute([$userId]);
$history = $history->fetchAll();

// Unpaid fines
$fines = $pdo->prepare(
    "SELECT f.*, b.title FROM fines f 
     JOIN borrow_history bh ON f.borrow_id = bh.id 
     JOIN books b ON bh.book_id = b.id 
     WHERE f.user_id = ? AND f.is_paid = 0"
);
$fines->execute([$userId]);
$fines = $fines->fetchAll();
$totalFine = array_sum(array_column($fines, 'total_amount'));

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<div class="container-fluid">
    
    <div class="page-header">
        <h1><i class="bi bi-bookmark-check me-2"></i>My Borrows</h1>
    </div>

    <?php if (!empty($fines)): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
        <div>
            <strong>Outstanding Fines: €<?= number_format($totalFine, 2) ?></strong><br>
            <small>You have <?= count($fines) ?> unpaid fine(s). Please visit the library to settle your account.</small>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tabs -->
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#activeTab">
                <i class="bi bi-book-fill me-1"></i>Active
                <?php if (count($activeBorrows)): ?>
                <span class="badge bg-primary ms-1"><?= count($activeBorrows) ?></span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#pendingTab">
                <i class="bi bi-clock me-1"></i>Pending Requests
                <?php if (count($pendingRequests)): ?>
                <span class="badge bg-warning text-dark ms-1"><?= count($pendingRequests) ?></span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#historyTab">
                <i class="bi bi-clock-history me-1"></i>History
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Active Borrows -->
        <div class="tab-pane fade show active" id="activeTab">
            <?php if (empty($activeBorrows)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-book fs-1 d-block mb-3"></i>
                <h5>No active borrows</h5>
                <a href="catalog.php" class="btn btn-primary mt-2">Browse Books</a>
            </div>
            <?php else: ?>
            <div class="row g-3">
            <?php foreach ($activeBorrows as $borrow): ?>
            <?php 
                $daysRem = (int)$borrow['days_remaining'];
                $isOverdue = $daysRem < 0;
                $isDueSoon = $daysRem >= 0 && $daysRem <= 3;
            ?>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 border-<?= $isOverdue ? 'danger' : ($isDueSoon ? 'warning' : 'light') ?>">
                    <div class="card-body d-flex gap-3">
                        <?php if ($borrow['cover_image']): ?>
                        <img src="<?= UPLOAD_URL . e($borrow['cover_image']) ?>" 
                             width="55" height="75" style="object-fit:cover;border-radius:5px;flex-shrink:0">
                        <?php else: ?>
                        <div style="width:55px;height:75px;background:#e9e5dc;border-radius:5px;flex-shrink:0;display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-book text-muted"></i>
                        </div>
                        <?php endif; ?>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-600 text-truncate"><?= e($borrow['title']) ?></div>
                            <small class="text-muted"><?= e($borrow['author_name']) ?></small>
                            
                            <div class="mt-2">
                                <?php if ($isOverdue): ?>
                                <div class="badge-status status-overdue d-inline-block">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    <?= abs($daysRem) ?> day(s) overdue
                                </div>
                                <?php elseif ($isDueSoon): ?>
                                <div class="badge-status status-pending d-inline-block">
                                    <i class="bi bi-clock me-1"></i>
                                    Due in <?= $daysRem ?> day(s)
                                </div>
                                <?php else: ?>
                                <div class="badge-status status-borrowed d-inline-block">
                                    <?= $daysRem ?> day(s) left
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted mt-1">
                                <i class="bi bi-calendar3 me-1"></i>
                                Due: <?= date('d M Y', strtotime($borrow['due_date'])) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Pending Requests -->
        <div class="tab-pane fade" id="pendingTab">
            <?php if (empty($pendingRequests)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                <h5>No pending requests</h5>
            </div>
            <?php else: ?>
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Book</th><th>Request Date</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($pendingRequests as $req): ?>
                        <tr>
                            <td>
                                <div class="fw-600"><?= e($req['title']) ?></div>
                                <small class="text-muted"><?= e($req['author_name']) ?></small>
                            </td>
                            <td><?= date('d M Y H:i', strtotime($req['request_date'])) ?></td>
                            <td><span class="badge-status status-pending">Pending</span></td>
                            <td>
                                <a href="?cancel_request=<?= $req['id'] ?>" class="btn btn-outline-danger btn-sm"
                                   data-confirm="Cancel this borrow request?">
                                    Cancel
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- History -->
        <div class="tab-pane fade" id="historyTab">
            <?php if (empty($history)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-clock-history fs-1 d-block mb-3"></i>
                <h5>No borrow history yet</h5>
            </div>
            <?php else: ?>
            <div class="table-card">
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Fine</th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $borrow): ?>
                        <tr>
                            <td><div class="fw-600"><?= e($borrow['title']) ?></div></td>
                            <td><?= date('d M Y', strtotime($borrow['borrow_date'])) ?></td>
                            <td><?= date('d M Y', strtotime($borrow['due_date'])) ?></td>
                            <td><?= $borrow['return_date'] ? date('d M Y', strtotime($borrow['return_date'])) : '—' ?></td>
                            <td>
                                <?php if ($borrow['fine_amount']): ?>
                                <span class="badge-status <?= $borrow['fine_paid'] ? 'status-paid' : 'status-unpaid' ?>">
                                    €<?= number_format($borrow['fine_amount'], 2) ?>
                                    <?= $borrow['fine_paid'] ? '(Paid)' : '(Unpaid)' ?>
                                </span>
                                <?php else: ?>
                                <span class="text-success small"><i class="bi bi-check-circle me-1"></i>No fine</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>
<?php
$inlineScript = "const BASE_URL = '" . APP_URL . "';";
require_once __DIR__ . '/../includes/footer.php'; 
?>
