<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Kelola Kategori';
$currentPage = 'categories';

$message = '';
$messageType = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $icon = trim($_POST['icon'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $sortOrder = intval($_POST['sortOrder'] ?? 0);
        $isActive = isset($_POST['isActive']) ? 1 : 0;

        if (empty($name) || empty($slug)) {
            $message = 'Nama dan slug wajib diisi';
            $messageType = 'danger';
        } else {
            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO category (name, slug, icon, description, sortOrder, isActive, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->bind_param("ssssii", $name, $slug, $icon, $description, $sortOrder, $isActive);
                
                if ($stmt->execute()) {
                    $message = 'Kategori berhasil ditambahkan';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal menambahkan kategori: ' . $conn->error;
                    $messageType = 'danger';
                }
            } else {
                $stmt = $conn->prepare("UPDATE category SET name=?, slug=?, icon=?, description=?, sortOrder=?, isActive=?, updatedAt=NOW() WHERE id=?");
                $stmt->bind_param("ssssiii", $name, $slug, $icon, $description, $sortOrder, $isActive, $id);
                
                if ($stmt->execute()) {
                    $message = 'Kategori berhasil diupdate';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal mengupdate kategori';
                    $messageType = 'danger';
                }
            }
            $stmt->close();
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        // Check if category has products
        $check = $conn->query("SELECT COUNT(*) as count FROM product WHERE categoryId = $id");
        $result = $check->fetch_assoc();
        
        if ($result['count'] > 0) {
            $message = 'Kategori tidak dapat dihapus karena masih memiliki produk';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("DELETE FROM category WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $message = 'Kategori berhasil dihapus';
                $messageType = 'success';
            } else {
                $message = 'Gagal menghapus kategori';
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }
}

// Get categories with product count
$categories = $conn->query("
    SELECT c.*, 
           (SELECT COUNT(*) FROM product WHERE categoryId = c.id) as productCount
    FROM category c 
    ORDER BY c.sortOrder ASC, c.name ASC
");

// Get category for edit
$editCategory = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editResult = $conn->query("SELECT * FROM category WHERE id = $editId");
    $editCategory = $editResult->fetch_assoc();
}

include 'includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class='bx bx-<?= $messageType === 'success' ? 'check-circle' : 'error-circle' ?>'></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="categoryModal" <?= isset($_GET['action']) || $editCategory ? 'style="display:flex;"' : '' ?>>
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editCategory ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h3>
            <button class="modal-close" onclick="closeModal('categoryModal'); window.location='categories.php';">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="<?= $editCategory ? 'edit' : 'add' ?>">
                <?php if ($editCategory): ?>
                    <input type="hidden" name="id" value="<?= $editCategory['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Nama Kategori *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($editCategory['name'] ?? '') ?>"
                           onkeyup="generateSlug(this.value)">
                </div>

                <div class="form-group">
                    <label>Slug *</label>
                    <input type="text" name="slug" id="slugInput" class="form-control" required
                           value="<?= htmlspecialchars($editCategory['slug'] ?? '') ?>">
                    <small style="color: #666;">Contoh: coffee, non_coffee, food</small>
                </div>

                <div class="form-group">
                    <label>Icon (Boxicons)</label>
                    <input type="text" name="icon" class="form-control"
                           value="<?= htmlspecialchars($editCategory['icon'] ?? '') ?>"
                           placeholder="bx-coffee">
                    <small style="color: #666;">Lihat: <a href="https://boxicons.com" target="_blank">boxicons.com</a></small>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editCategory['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Urutan</label>
                    <input type="number" name="sortOrder" class="form-control" min="0"
                           value="<?= $editCategory['sortOrder'] ?? 0 ?>">
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" name="isActive" 
                               <?= ($editCategory['isActive'] ?? 1) ? 'checked' : '' ?>>
                        Aktif
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('categoryModal'); window.location='categories.php';">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class='bx bx-save'></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class='bx bx-category'></i> Daftar Kategori</h2>
        <button onclick="openModal('categoryModal')" class="btn btn-primary">
            <i class='bx bx-plus'></i> Tambah Kategori
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Icon</th>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th>Jumlah Produk</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($cat = $categories->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if ($cat['icon']): ?>
                                <i class='bx <?= htmlspecialchars($cat['icon']) ?>' style="font-size: 28px; color: var(--primary);"></i>
                            <?php else: ?>
                                <i class='bx bx-category' style="font-size: 28px; color: #999;"></i>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
                        <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                        <td><?= number_format($cat['productCount']) ?> produk</td>
                        <td><?= $cat['sortOrder'] ?></td>
                        <td>
                            <?php if ($cat['isActive']): ?>
                                <span class="badge badge-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="?edit=<?= $cat['id'] ?>" class="btn btn-warning btn-sm">
                                    <i class='bx bx-edit'></i>
                                </a>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Hapus kategori ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class='bx bx-trash'></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function generateSlug(text) {
    const slug = text.toLowerCase()
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/\s+/g, '_')
        .replace(/-+/g, '_');
    document.getElementById('slugInput').value = slug;
}
</script>

<?php include 'includes/footer.php'; ?>
