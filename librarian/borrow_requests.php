<?php
/**
 * Librarian - Borrow Requests
 * View and approve/reject borrow requests from students.
 */
require_once '../config/database.php';
require_once '../config/auth_helper.php';
requireRole(['admin','librarian']);

$db = getDB();
$pageTitle = 'Borrow Requests';
$message = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $request_id = (int)($_POST['request_id'] ?? 0);
    $librarian_id = $_SESSION['user_id'];

    if ($action === 'approve') {
        $due_date = date('Y-m-d', strtotime('+' . BORROW_DAYS . ' days'));

        // Fetch request info
        $stmt = $db->prepare("SELECT br.*, b.available_copies, b.title FROM borrow_requests br JOIN books b ON br.book_id=b.id WHERE br.id=?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute();
        $req = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$req) { $error = 'Request not found.'; }
        elseif ($req['available_copies'] < 1) { $error = 'No copies available.'; }
        else {
            // Approve request
            $stmt = $db->prepare("UPDATE borrow_requests SET status='approved', approved_date=CURDATE(), due_date=?, approved_by=? WHERE id=?");
            $stmt->bind_param("sii", $due_date, $librarian_id, $request_id);
            $stmt->execute(); $stmt->close();

            // Decrease available copies if someoone borrows
            $stmt = $db->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
            $stmt->bind_param("i", $req['book_id']);
            $stmt->execute(); $stmt->close();

            logActivity('borrow_approved', "Borrow request #$request_id approved. Book: {$req['title']}");
            $message = "Request approved. Due date: $due_date";
        }
    }

    if ($action === 'reject') {
        $stmt = $db->prepare("UPDATE borrow_requests SET status='rejected' WHERE id=?");
        $stmt->bind_param("i", $request_id);
        $stmt->execute(); $stmt->close();
        logActivity('borrow_rejected', "Borrow request #$request_id rejected.");
        $message = 'Request rejected.';
    }
}

// Fetch requests
$filter = $_GET['filter'] ?? 'pending';
$allowed = ['pending','approved','rejected','returned','overdue','all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

$query = "
    SELECT br.*, u.name as user_name, u.email as user_email, b.title as book_title,
           a.name as author_name, lib.name as librarian_name
    FROM borrow_requests br
    JOIN users u ON br.user_id = u.id
    JOIN books b ON br.book_id = b.id
    JOIN authors a ON b.author_id = a.id
    LEFT JOIN users lib ON br.approved_by = lib.id
";
if ($filter !== 'all') $query .= " WHERE br.status = '$filter'";
$query .= " ORDER BY br.request_date DESC";
$requests = $db->query($query);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>
<div class="page-wrapper">
    <div class="page-header">
        <h1>Borrow Requests</h1>
        <p>Review and manage student borrow requests.</p>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

    <!-- Filter  -->
    <div style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <?php foreach (['pending','approved','rejected','returned','overdue','all'] as $f): ?>
        <a href="?filter=<?= $f ?>" class="btn btn-sm <?= $filter===$f ? 'btn-primary' : 'btn-outline' ?>">
            <?= ucfirst($f) ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="card">
        <div class="card-header"><h3><?= ucfirst($filter) ?> Requests (<?= $requests->num_rows ?>)</h3></div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>#</th><th>Student</th><th>Book</th><th>Requested</th><th>Due Date</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody id="borrowsTableBody">
                <?php if ($requests->num_rows === 0): ?>
                    <tr><td colspan="7" style="text-align:center;padding:3rem;color:var(--text-muted);">No requests found.</td></tr>
                <?php else: $i=1; while ($req = $requests->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td>
                        <strong><?= sanitize($req['user_name']) ?></strong><br>
                        <small style="color:var(--text-muted)"><?= sanitize($req['user_email']) ?></small>
                    </td>
                    <td>
                        <strong><?= sanitize($req['book_title']) ?></strong><br>
                        <small style="color:var(--text-muted)"><?= sanitize($req['author_name']) ?></small>
                    </td>
                    <td><?= date('M j, Y', strtotime($req['request_date'])) ?></td>
                    <td>
                        <?php if ($req['due_date']): ?>
                            <?php $overdue = strtotime($req['due_date']) < time() && $req['status']==='approved'; ?>
                            <span style="color:<?= $overdue ? 'var(--danger)' : 'inherit' ?>">
                                <?= date('M j, Y', strtotime($req['due_date'])) ?>
                                <?= $overdue ? '⚠️' : '' ?>
                            </span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= $req['status'] ?>"><?= strtoupper($req['status']) ?></span></td>
                    <td>
                        <div class="table-actions">
                        <?php if ($req['status'] === 'pending'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <button name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                            </form>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Reject this request?');">
                                <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                <button name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                            </form>
                        <?php elseif ($req['status'] === 'approved'): ?>
                            <a href="../librarian/returns.php?request_id=<?= $req['id'] ?>" class="btn btn-sm btn-primary">Process Return</a>
                        <?php else: ?>—<?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
            </div>
            <div id="borrowsTableBodyPagination" class="pagination" style="padding:1rem;"></div>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
