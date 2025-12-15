<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Pengaturan';
$currentPage = 'settings';

$message = '';
$messageType = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            $message = 'Nama dan email wajib diisi';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("UPDATE user SET name = ?, email = ? WHERE id = ?");
            $stmt->bind_param("ssi", $name, $email, $_SESSION['admin_id']);
            
            if ($stmt->execute()) {
                $_SESSION['admin_name'] = $name;
                $_SESSION['admin_email'] = $email;
                $message = 'Profil berhasil diupdate';
                $messageType = 'success';
            } else {
                $message = 'Gagal mengupdate profil';
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }

    if ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword)) {
            $message = 'Password wajib diisi';
            $messageType = 'danger';
        } elseif ($newPassword !== $confirmPassword) {
            $message = 'Konfirmasi password tidak cocok';
            $messageType = 'danger';
        } elseif (strlen($newPassword) < 6) {
            $message = 'Password minimal 6 karakter';
            $messageType = 'danger';
        } else {
            // Verify current password
            $user = $conn->query("SELECT password FROM user WHERE id = " . $_SESSION['admin_id'])->fetch_assoc();
            
            if (password_verify($currentPassword, $user['password'])) {
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE user SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashedPassword, $_SESSION['admin_id']);
                
                if ($stmt->execute()) {
                    $message = 'Password berhasil diubah';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal mengubah password';
                    $messageType = 'danger';
                }
                $stmt->close();
            } else {
                $message = 'Password saat ini salah';
                $messageType = 'danger';
            }
        }
    }

    if ($action === 'seed_products') {
        $products = [
            ['Signature Cream Brew', 'Kopi signature dengan cream khas cafe kami', 25000, 'kopi_1.png', 'coffee'],
            ['Caramel Swirl Latte', 'Latte dengan swirl caramel yang manis', 28000, 'kopi_2.png', 'coffee'],
            ['Americano', 'Espresso dengan air panas, rasa kopi yang kuat', 20000, 'kopi_3.png', 'coffee'],
            ['Cappuccino', 'Espresso dengan steamed milk dan foam', 25000, 'kopi_4.png', 'coffee'],
            ['Matcha Latte', 'Green tea matcha dengan susu', 27000, 'non_kopi_1.png', 'non_coffee'],
            ['Chocolate Frappe', 'Minuman coklat blend dengan es', 30000, 'non_kopi_2.png', 'non_coffee'],
            ['Strawberry Smoothie', 'Smoothie strawberry segar', 28000, 'non_kopi_3.png', 'non_coffee'],
            ['Thai Tea', 'Teh Thailand dengan susu', 22000, 'non_kopi_4.png', 'non_coffee'],
            ['Blush Bite Croissant', 'Croissant renyah dengan isian cream', 15000, 'makanan_1.png', 'food'],
            ['Cheese Sandwich', 'Sandwich dengan keju leleh', 25000, 'makanan_2.png', 'food'],
            ['Chicken Pasta', 'Pasta dengan potongan ayam', 35000, 'makanan_3.png', 'food'],
            ['French Fries', 'Kentang goreng crispy', 18000, 'makanan_4.png', 'food'],
        ];

        $count = 0;
        foreach ($products as $p) {
            $stmt = $conn->prepare("INSERT IGNORE INTO product (name, description, price, image, category, isAvailable, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())");
            $stmt->bind_param("ssdss", $p[0], $p[1], $p[2], $p[3], $p[4]);
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $count++;
            }
            $stmt->close();
        }
        
        $message = "$count produk demo berhasil ditambahkan";
        $messageType = 'success';
    }
}

// Get current user data
$currentUser = $conn->query("SELECT * FROM user WHERE id = " . $_SESSION['admin_id'])->fetch_assoc();

include 'includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
    <!-- Profile Settings -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-user"></i> Profil Admin</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($currentUser['name']) ?>">
                </div>

                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?= htmlspecialchars($currentUser['email']) ?>">
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    <!-- Change Password -->
    <div class="card">
        <div class="card-header">
            <h2><i class="fas fa-lock"></i> Ganti Password</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label>Password Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-key"></i> Ubah Password
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Data Management -->
<div class="card" style="margin-top: 24px;">
    <div class="card-header">
        <h2><i class="fas fa-database"></i> Manajemen Data</h2>
    </div>
    <div class="card-body">
        <p style="margin-bottom: 20px; color: #666;">
            Gunakan fitur di bawah ini untuk mengelola data demo aplikasi.
        </p>
        
        <div style="display: flex; gap: 16px; flex-wrap: wrap;">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="seed_products">
                <button type="submit" class="btn btn-info" onclick="return confirm('Tambahkan produk demo?')">
                    <i class="fas fa-coffee"></i> Seed Produk Demo
                </button>
            </form>

            <a href="tables.php" class="btn btn-info">
                <i class="fas fa-chair"></i> Kelola Meja
            </a>

            <a href="products.php" class="btn btn-primary">
                <i class="fas fa-box"></i> Kelola Produk
            </a>
        </div>
    </div>
</div>

<!-- System Info -->
<div class="card" style="margin-top: 24px;">
    <div class="card-header">
        <h2><i class="fas fa-info-circle"></i> Informasi Sistem</h2>
    </div>
    <div class="card-body">
        <table class="table">
            <tr>
                <td><strong>Versi PHP</strong></td>
                <td><?= phpversion() ?></td>
            </tr>
            <tr>
                <td><strong>Database</strong></td>
                <td>MySQL <?= $conn->server_info ?></td>
            </tr>
            <tr>
                <td><strong>Nama Database</strong></td>
                <td><?= DB_NAME ?></td>
            </tr>
            <tr>
                <td><strong>Server</strong></td>
                <td><?= $_SERVER['SERVER_SOFTWARE'] ?? 'N/A' ?></td>
            </tr>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
