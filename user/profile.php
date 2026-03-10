<?php
/**
 * User Profile Page
 * View and update personal information
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth_helper.php';
requireLogin();

$pdo    = getDB();
$userId = $_SESSION['user_id'];
$pageTitle = 'My Profile';
$message = '';
$messageType = '';

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $new_pass  = $_POST['new_password'] ?? '';
    $curr_pass = $_POST['current_password'] ?? '';
    
    if (empty($full_name) || empty($email)) {
        $message = 'Name and email are required.';
        $messageType = 'danger';
    } else {
        // Update basic info
        $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, address=? WHERE id=?")
            ->execute([$full_name, $email, $phone, $address, $userId]);
        
        $_SESSION['full_name'] = $full_name;
        $_SESSION['email']     = $email;
        
        // Change password if provided
        if (!empty($new_pass)) {
            $user = $pdo->prepare("SELECT password FROM users WHERE id=?")->execute([$userId]);
            $user = $pdo->prepare("SELECT password FROM users WHERE id=?");
            $user->execute([$userId]);
            $currentHash = $user->fetchColumn();
            
            if (!password_verify($curr_pass, $currentHash)) {
                $message = 'Current password is incorrect.';
                $messageType = 'danger';
            } elseif (strlen($new_pass) < 8) {
                $message = 'New password must be at least 8 characters.';
                $messageType = 'danger';
            } else {
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")
                    ->execute([password_hash($new_pass, PASSWORD_BCRYPT), $userId]);
                $message .= ' Password updated.';
            }
        }
        
        if ($messageType !== 'danger') {
            $message = 'Profile updated successfully!' . $message;
            $messageType = 'success';
        }
    }
}

$user = getCurrentUser();

// Stats for  user
$totalBorrows  = $pdo->prepare("SELECT COUNT(*) FROM borrow_history WHERE user_id=?")->execute([$userId]);
$totalBorrows  = $pdo->prepare("SELECT COUNT(*) FROM borrow_history WHERE user_id=?");
$totalBorrows->execute([$userId]);
$totalBorrows  = $totalBorrows->fetchColumn();

$activeBorrows = $pdo->prepare("SELECT COUNT(*) FROM borrow_history WHERE user_id=? AND status='borrowed'");
$activeBorrows->execute([$userId]);
$activeBorrows = $activeBorrows->fetchColumn();

$totalFines    = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM fines WHERE user_id=? AND is_paid=0");
$totalFines->execute([$userId]);
$totalFines    = $totalFines->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-wrapper">
<div class="container" style="max-width:900px">

    <div class="page-header">
        <h1><i class="bi bi-person-circle me-2"></i>My Profile</h1>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
        <?= e($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- Profile Card -->
        <div class="col-md-4">
            <div class="card text-center p-3 mb-3">
                <div class="mx-auto mb-3" style="width:80px;height:80px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:2.5rem;color:#fff;font-family:var(--font-display)">
                    <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                </div>
                <h5 class="mb-0"><?= e($user['full_name']) ?></h5>
                <p class="text-muted">@<?= e($user['username']) ?></p>
                <span class="badge <?= $user['role_name'] === 'admin' ? 'bg-danger' : ($user['role_name'] === 'librarian' ? 'bg-warning text-dark' : 'bg-primary') ?> mb-2">
                    <?= e(ucfirst($user['role_name'])) ?>
                </span>
                <?php if ($user['student_id']): ?>
                <div class="text-muted small">Student ID: <?= e($user['student_id']) ?></div>
                <?php endif; ?>
                <div class="text-muted small">Member since: <?= date('M Y', strtotime($user['created_at'])) ?></div>
            </div>

            <!-- Quick stats -->
            <div class="card">
                <div class="card-header"><i class="bi bi-bar-chart me-1"></i>My Stats</div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between">
                            <span>Total Borrows</span>
                            <strong><?= $totalBorrows ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between">
                            <span>Active Borrows</span>
                            <strong class="text-primary"><?= $activeBorrows ?></strong>
                        </div>
                        <div class="list-group-item d-flex justify-content-between">
                            <span>Unpaid Fines</span>
                            <strong class="<?= $totalFines > 0 ? 'text-danger' : 'text-success' ?>">
                                €<?= number_format($totalFines, 2) ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Form -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><i class="bi bi-pencil-square me-1"></i>Edit Profile</div>
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
                        
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control" required
                                       value="<?= e($user['full_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" name="email" class="form-control" required
                                       value="<?= e($user['email']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="phone" class="form-control"
                                       value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea name="address" class="form-control" rows="2"><?= e($user['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                        
                        <hr class="my-3">
                        <h6 class="text-muted">Change Password <small>(leave blank to keep current)</small></h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Password</label>
                                <input type="password" id="password" name="new_password" class="form-control" minlength="8">
                                <div id="passwordStrength" class="form-text"></div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-2"></i>Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>
</div>
<?php
$inlineScript = "const BASE_URL = '" . APP_URL . "';";
require_once __DIR__ . '/../includes/footer.php'; 
?>
