<?php
/**
 * Admin - Manage Books
 * Add, edit, delete books and manage authors/categories.
 */
require_once '../config/database.php';
require_once '../config/auth_helper.php';
requireRole('admin');

$db = getDB();
$pageTitle = 'Manage Books';
$message = '';
$error   = '';

// ---- Handle POST actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_book' || $action === 'edit_book') {
        $title       = trim($_POST['title'] ?? '');
        $author_id   = (int)($_POST['author_id'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);
        $isbn        = trim($_POST['isbn'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $year        = (int)($_POST['year'] ?? 0);
        $total_copies= max(1, (int)($_POST['total_copies'] ?? 1));
        $book_id     = (int)($_POST['book_id'] ?? 0);

        // Handle cover image upload
        $cover_image = $_POST['existing_cover'] ?? 'no-cover.png';
        if (!empty($_FILES['cover_image']['name'])) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext = strtolower(pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Invalid image format. Allowed: jpg, png, gif, webp.';
            } elseif ($_FILES['cover_image']['size'] > 2*1024*1024) {
                $error = 'Image must be under 2MB.';
            } else {
                $filename = 'book_' . time() . '_' . rand(1000,9999) . '.' . $ext;
                $dest = '../uploads/' . $filename;
                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $dest)) {
                    $cover_image = $filename;
                } else {
                    $error = 'Image upload failed. Check uploads/ folder permissions.';
                }
            }
        }

        if (empty($error)) {
            if ($action === 'add_book') {
                $stmt = $db->prepare("INSERT INTO books (author_id,category_id,title,isbn,description,year,cover_image,total_copies,available_copies) VALUES (?,?,?,?,?,?,?,?,?)");
                $stmt->bind_param("iisssisis", $author_id, $category_id, $title, $isbn, $description, $year, $cover_image, $total_copies, $total_copies);
                if ($stmt->execute()) {
                    $newId = $stmt->insert_id;
                    // Add book copies
                    for ($i = 1; $i <= $total_copies; $i++) {
                        $copy_num = strtoupper(substr($title, 0, 3)) . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
                        $cs = $db->prepare("INSERT INTO book_copies (book_id, copy_number) VALUES (?,?)");
                        $cs->bind_param("is", $newId, $copy_num);
                        $cs->execute(); $cs->close();
                    }
                    logActivity('book_added', "Book added: '$title'");
                    $message = 'Book added successfully!';
                } else { $error = 'Failed to add book.'; }
                $stmt->close();
            } else {
                // Edit existing book
                $stmt = $db->prepare("UPDATE books SET author_id=?,category_id=?,title=?,isbn=?,description=?,year=?,cover_image=?,total_copies=? WHERE id=?");
                $stmt->bind_param("iisssissi", $author_id, $category_id, $title, $isbn, $description, $year, $cover_image, $total_copies, $book_id);
                if ($stmt->execute()) {
                    logActivity('book_edited', "Book edited: '$title'");
                    $message = 'Book updated successfully!';
                } else { $error = 'Failed to update book.'; }
                $stmt->close();
            }
        }
    }

    if ($action === 'delete_book') {
        $book_id = (int)($_POST['book_id'] ?? 0);
        $stmt = $db->prepare("SELECT title FROM books WHERE id=?");
        $stmt->bind_param("i", $book_id);
        $stmt->execute();
        $bookTitle = $stmt->get_result()->fetch_assoc()['title'] ?? 'Unknown';
        $stmt->close();

        $stmt = $db->prepare("DELETE FROM books WHERE id=?");
        $stmt->bind_param("i", $book_id);
        if ($stmt->execute()) {
            logActivity('book_deleted', "Book deleted: '$bookTitle'");
            $message = 'Book deleted.';
        } else { $error = 'Cannot delete: book may have active borrow records.'; }
        $stmt->close();
    }

    if ($action === 'add_author') {
        $name = trim($_POST['author_name'] ?? '');
        $bio  = trim($_POST['author_bio'] ?? '');
        if ($name) {
            $stmt = $db->prepare("INSERT INTO authors (name, bio) VALUES (?,?)");
            $stmt->bind_param("ss", $name, $bio);
            $stmt->execute(); $stmt->close();
            $message = 'Author added!';
        }
    }

    if ($action === 'add_category') {
        $name = trim($_POST['cat_name'] ?? '');
        $desc = trim($_POST['cat_desc'] ?? '');
        if ($name) {
            $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (?,?)");
            $stmt->bind_param("ss", $name, $desc);
            $stmt->execute(); $stmt->close();
            $message = 'Category added!';
        }
    }
}

// ---- Fetch data ----
$books = $db->query("
    SELECT b.*, a.name as author_name, c.name as category_name
    FROM books b
    JOIN authors a ON b.author_id = a.id
    JOIN categories c ON b.category_id = c.id
    ORDER BY b.created_at DESC
");
$authors    = $db->query("SELECT * FROM authors ORDER BY name");
$categories = $db->query("SELECT * FROM categories ORDER BY name");

require_once '../includes/header.php';
require_once '../includes/navbar.php';
?>

<div class="page-wrapper">
    <div class="page-header">
        <h1>Manage Books</h1>
        <p>Add, edit, and delete books from the library catalog.</p>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

    <!-- ACTION BUTTONS -->
    <div style="display:flex;gap:.75rem;margin-bottom:1.5rem;flex-wrap:wrap;">
        <button class="btn btn-amber" onclick="openModal('addBookModal')">+ Add Book</button>
        <button class="btn btn-outline" onclick="openModal('addAuthorModal')">+ Add Author</button>
        <button class="btn btn-outline" onclick="openModal('addCategoryModal')">+ Add Category</button>
    </div>

    <!-- SEARCH -->
    <div class="catalog-controls" style="margin-bottom:1rem;">
        <div class="search-box" style="max-width:360px;">
            <input type="text" id="bookSearch" placeholder="Search books by title, author, ISBN…">
        </div>
    </div>

    <!-- BOOKS TABLE -->
    <div class="card">
        <div class="card-header"><h3>All Books (<?= $books->num_rows ?>)</h3></div>
        <div class="card-body" style="padding:0;">
            <div class="table-wrap">
            <table id="booksTable">
                <thead>
                    <tr>
                        <th onclick="sortTable('booksTable',1)" style="cursor:pointer;">#</th>
                        <th onclick="sortTable('booksTable',2)" style="cursor:pointer;">Cover</th>
                        <th onclick="sortTable('booksTable',3)" style="cursor:pointer;">Title ↕</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>ISBN</th>
                        <th>Year</th>
                        <th>Copies</th>
                        <th>Available</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="booksTableBody">
                <?php $i=1; while ($book = $books->fetch_assoc()): ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td>
                        <?php if ($book['cover_image'] !== 'no-cover.png'): ?>
                            <img src="<?= BASE_URL ?>/uploads/<?= sanitize($book['cover_image']) ?>"
                                 style="width:40px;height:55px;object-fit:cover;border-radius:4px;">
                        <?php else: ?>
                            <div style="width:40px;height:55px;background:var(--navy-mid);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">📚</div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= sanitize($book['title']) ?></strong></td>
                    <td><?= sanitize($book['author_name']) ?></td>
                    <td><span class="badge badge-approved"><?= sanitize($book['category_name']) ?></span></td>
                    <td style="font-size:.78rem;"><?= sanitize($book['isbn']) ?></td>
                    <td><?= $book['year'] > 0 ? $book['year'] : 'BC '.abs($book['year']) ?></td>
                    <td><?= $book['total_copies'] ?></td>
                    <td>
                        <span class="badge <?= $book['available_copies']>0 ? 'badge-approved' : 'badge-rejected' ?>">
                            <?= $book['available_copies'] ?>
                        </span>
                    </td>
                    <td>
                        <div class="table-actions">
                            <button class="btn btn-sm btn-primary"
                                onclick="openEditModal(<?= htmlspecialchars(json_encode($book)) ?>)">Edit</button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this book?');">
                                <input type="hidden" name="action" value="delete_book">
                                <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <tr class="empty-row" style="display:none;"><td colspan="10" style="text-align:center;color:var(--text-muted);padding:2rem;">No books match your search.</td></tr>
                </tbody>
            </table>
            </div>
            <div id="booksTableBodyPagination" class="pagination" style="padding:1rem;"></div>
        </div>
    </div>
</div>

<!-- ==================== ADD BOOK MODAL ==================== -->
<div class="modal-overlay" id="addBookModal">
<div class="modal">
    <div class="modal-header">
        <h3>Add New Book</h3>
        <button class="modal-close" onclick="closeModal('addBookModal')">×</button>
    </div>
    <form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="add_book">
    <div class="modal-body">
        <div class="form-group">
            <label>Book Title *</label>
            <input type="text" name="title" required placeholder="Enter book title">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Author *</label>
                <select name="author_id" required>
                    <option value="">Select author</option>
                    <?php $authors->data_seek(0); while($a=$authors->fetch_assoc()): ?>
                    <option value="<?= $a['id'] ?>"><?= sanitize($a['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Category *</label>
                <select name="category_id" required>
                    <option value="">Select category</option>
                    <?php $categories->data_seek(0); while($c=$categories->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>ISBN</label>
                <input type="text" name="isbn" placeholder="978-xxxxxxxxxx">
            </div>
            <div class="form-group">
                <label>Publication Year</label>
                <input type="number" name="year" placeholder="2024" min="-5000" max="<?= date('Y') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" placeholder="Short description of the book"></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Number of Copies</label>
                <input type="number" name="total_copies" value="1" min="1" max="100">
            </div>
            <div class="form-group">
                <label>Cover Image</label>
                <input type="file" name="cover_image" id="coverInput" accept="image/*">
            </div>
        </div>
        <div class="img-preview" id="coverPreview">📚</div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('addBookModal')">Cancel</button>
        <button type="submit" class="btn btn-amber">Add Book</button>
    </div>
    </form>
</div>
</div>

<!-- ==================== EDIT BOOK MODAL ==================== -->
<div class="modal-overlay" id="editBookModal">
<div class="modal">
    <div class="modal-header">
        <h3>Edit Book</h3>
        <button class="modal-close" onclick="closeModal('editBookModal')">×</button>
    </div>
    <form method="POST" enctype="multipart/form-data" id="editBookForm">
    <input type="hidden" name="action" value="edit_book">
    <input type="hidden" name="book_id" id="editBookId">
    <input type="hidden" name="existing_cover" id="editExistingCover">
    <div class="modal-body">
        <div class="form-group">
            <label>Book Title *</label>
            <input type="text" name="title" id="editTitle" required>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Author *</label>
                <select name="author_id" id="editAuthorId" required>
                    <?php $authors->data_seek(0); while($a=$authors->fetch_assoc()): ?>
                    <option value="<?= $a['id'] ?>"><?= sanitize($a['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Category *</label>
                <select name="category_id" id="editCategoryId" required>
                    <?php $categories->data_seek(0); while($c=$categories->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>ISBN</label>
                <input type="text" name="isbn" id="editIsbn">
            </div>
            <div class="form-group">
                <label>Year</label>
                <input type="number" name="year" id="editYear">
            </div>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" id="editDescription"></textarea>
        </div>
        <div class="form-group">
            <label>Total Copies</label>
            <input type="number" name="total_copies" id="editTotalCopies" min="1" max="100">
        </div>
        <div class="form-group">
            <label>New Cover Image (leave blank to keep current)</label>
            <input type="file" name="cover_image" accept="image/*">
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('editBookModal')">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
    </form>
</div>
</div>

<!-- ==================== ADD AUTHOR MODAL ==================== -->
<div class="modal-overlay" id="addAuthorModal">
<div class="modal">
    <div class="modal-header">
        <h3>Add New Author</h3>
        <button class="modal-close" onclick="closeModal('addAuthorModal')">×</button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add_author">
    <div class="modal-body">
        <div class="form-group">
            <label>Author Name *</label>
            <input type="text" name="author_name" required placeholder="Full name">
        </div>
        <div class="form-group">
            <label>Short Bio</label>
            <textarea name="author_bio" placeholder="Brief biography..."></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('addAuthorModal')">Cancel</button>
        <button type="submit" class="btn btn-amber">Add Author</button>
    </div>
    </form>
</div>
</div>

<!-- ==================== ADD CATEGORY MODAL ==================== -->
<div class="modal-overlay" id="addCategoryModal">
<div class="modal">
    <div class="modal-header">
        <h3>Add New Category</h3>
        <button class="modal-close" onclick="closeModal('addCategoryModal')">×</button>
    </div>
    <form method="POST">
    <input type="hidden" name="action" value="add_category">
    <div class="modal-body">
        <div class="form-group">
            <label>Category Name *</label>
            <input type="text" name="cat_name" required placeholder="e.g., Science Fiction">
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="cat_desc" placeholder="Category description..."></textarea>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('addCategoryModal')">Cancel</button>
        <button type="submit" class="btn btn-amber">Add Category</button>
    </div>
    </form>
</div>
</div>

<script>
function openEditModal(book) {
    document.getElementById('editBookId').value = book.id;
    document.getElementById('editTitle').value = book.title;
    document.getElementById('editIsbn').value = book.isbn || '';
    document.getElementById('editYear').value = book.year || '';
    document.getElementById('editDescription').value = book.description || '';
    document.getElementById('editTotalCopies').value = book.total_copies || 1;
    document.getElementById('editAuthorId').value = book.author_id;
    document.getElementById('editCategoryId').value = book.category_id;
    document.getElementById('editExistingCover').value = book.cover_image;
    openModal('editBookModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
