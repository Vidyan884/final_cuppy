<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Kelola Pengguna';
$currentPage = 'users';

$message = '';
$messageType = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            $message = 'Semua field wajib diisi';
            $messageType = 'danger';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO user (name, email, password, createdAt) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("sss", $name, $email, $hashedPassword);
            
            if ($stmt->execute()) {
                $message = 'Pengguna berhasil ditambahkan';
                $messageType = 'success';
            } else {
                if ($conn->errno === 1062) {
                    $message = 'Email sudah terdaftar';
                } else {
                    $message = 'Gagal menambahkan pengguna';
                }
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE user SET name=?, email=?, password=? WHERE id=?");
            $stmt->bind_param("sssi", $name, $email, $hashedPassword, $id);
        } else {
            $stmt = $conn->prepare("UPDATE user SET name=?, email=? WHERE id=?");
            $stmt->bind_param("ssi", $name, $email, $id);
        }
        
        if ($stmt->execute()) {
            $message = 'Pengguna berhasil diupdate';
            $messageType = 'success';
        } else {
            $message = 'Gagal mengupdate pengguna';
            $messageType = 'danger';
        }
        $stmt->close();
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        // Check if user has orders
        $check = $conn->query("SELECT COUNT(*) as count FROM `Order` WHERE userId = $id")->fetch_assoc();
        if ($check['count'] > 0) {
            $message = 'Pengguna tidak dapat dihapus karena memiliki riwayat pesanan';
            $messageType = 'danger';
        } else {
            // Delete cart first
            $conn->query("DELETE FROM CartItem WHERE cartId IN (SELECT id FROM Cart WHERE userId = $id)");
            $conn->query("DELETE FROM Cart WHERE userId = $id");
            
            $stmt = $conn->prepare("DELETE FROM user WHERE id = ?");
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $message = 'Pengguna berhasil dihapus';
                $messageType = 'success';
            } else {
                $message = 'Gagal menghapus pengguna';
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }
}

// Search
$search = $_GET['search'] ?? '';

$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM `Order` WHERE userId = u.id) as orderCount,
        (SELECT COALESCE(SUM(total), 0) FROM `Order` WHERE userId = u.id AND status != 'cancelled') as totalSpent
        FROM user u WHERE 1=1";
if ($search) {
    $sql .= " AND (u.name LIKE '%" . $conn->real_escape_string($search) . "%' 
              OR u.email LIKE '%" . $conn->real_escape_string($search) . "%')";
}
$sql .= " ORDER BY u.createdAt DESC";

$users = $conn->query($sql);

// Get user for edit
$editUser = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editUser = $conn->query("SELECT * FROM user WHERE id = $editId")->fetch_assoc();
}

include 'includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="userModal" <?= isset($_GET['action']) || $editUser ? 'style="display:flex;"' : '' ?>>
    <div class="modal">
        <div class="modal-header">
            <h3><?= $editUser ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?></h3>
            <button class="modal-close" onclick="closeModal('userModal'); window.location='users.php';">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="<?= $editUser ? 'edit' : 'add' ?>">
                <?php if ($editUser): ?>
                    <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Nama *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($editUser['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Password <?= $editUser ? '(kosongkan jika tidak diubah)' : '*' ?></label>
                    <input type="password" name="password" class="form-control" 
                           <?= $editUser ? '' : 'required' ?>>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('userModal'); window.location='users.php';">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fas fa-users"></i> Daftar Pengguna</h2>
        <button onclick="openModal('userModal')" class="btn btn-primary">
            <i class="fas fa-plus"></i> Tambah Pengguna
        </button>
    </div>
    <div class="card-body">
        <!-- Search -->
        <form method="GET" class="search-box">
            <input type="text" name="search" placeholder="Cari nama atau email..." 
                   value="<?= htmlspecialchars($search) ?>" style="flex: 1;">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Cari
            </button>
        </form>

        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Total Order</th>
                    <th>Total Belanja</th>
                    <th>Status</th>
                    <th>Bergabung</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $users->fetch_assoc()): ?>
                <tr>
                    <td>
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div class="admin-avatar" style="width: 36px; height: 36px; font-size: 14px;">
                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                            </div>
                            <strong><?= htmlspecialchars($user['name']) ?></strong>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= number_format($user['orderCount']) ?> order</td>
                    <td>Rp <?= number_format($user['totalSpent'], 0, ',', '.') ?></td>
                    <td>
                        <?php if ($user['isLoggedIn']): ?>
                            <span class="badge badge-success">Online</span>
                        <?php else: ?>
                            <span class="badge badge-secondary" style="background: #e0e0e0; color: #666;">Offline</span>
                        <?php endif; ?>
                    </td>
                    <td><?= date('d/m/Y', strtotime($user['createdAt'])) ?></td>
                    <td>
                        <div class="action-btns">
                            <a href="?edit=<?= $user['id'] ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" style="display: inline;"
                                  onsubmit="return confirmDelete('Hapus pengguna ini?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="fas fa-trash"></i>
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

<?php include 'includes/footer.php'; ?>
