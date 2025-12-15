<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

// Helper function untuk query aman
function safeQuery($conn, $sql) {
    try {
        $result = @$conn->query($sql);
        return $result ? $result : null;
    } catch (Exception $e) {
        return null;
    }
}

function safeCount($conn, $sql) {
    $result = safeQuery($conn, $sql);
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['count'] ?? 0;
    }
    return 0;
}

// Get statistics dengan error handling
$totalProducts = safeCount($conn, "SELECT COUNT(*) as count FROM product WHERE isAvailable = 1");
$totalOrders = safeCount($conn, "SELECT COUNT(*) as count FROM `order`");
// Coba dengan role, jika gagal hitung semua user
$totalUsers = safeCount($conn, "SELECT COUNT(*) as count FROM user WHERE role = 'customer'");
if ($totalUsers === 0) {
    $totalUsers = safeCount($conn, "SELECT COUNT(*) as count FROM user");
}
$totalTables = safeCount($conn, "SELECT COUNT(*) as count FROM cafe_table");

// Today's stats
$today = date('Y-m-d');
$todayOrders = safeCount($conn, "SELECT COUNT(*) as count FROM `order` WHERE DATE(createdAt) = '$today'");

$revenueResult = safeQuery($conn, "SELECT COALESCE(SUM(total), 0) as total FROM `order` WHERE DATE(createdAt) = '$today' AND status != 'cancelled'");
$todayRevenue = $revenueResult ? ($revenueResult->fetch_assoc()['total'] ?? 0) : 0;

// Pending orders
$pendingOrders = safeCount($conn, "SELECT COUNT(*) as count FROM `order` WHERE status IN ('pending', 'preparing')");

// Recent orders
$recentOrders = safeQuery($conn, "
    SELECT o.*, u.name as userName 
    FROM `order` o 
    LEFT JOIN user u ON o.userId = u.id 
    ORDER BY o.createdAt DESC 
    LIMIT 5
");

// Top products
$topProducts = safeQuery($conn, "
    SELECT p.name, p.image, COALESCE(SUM(oi.qty), 0) as totalSold
    FROM product p
    LEFT JOIN order_item oi ON oi.productId = p.id
    WHERE p.isAvailable = 1
    GROUP BY p.id
    ORDER BY totalSold DESC
    LIMIT 5
");

// Get categories count
$categoriesCount = safeCount($conn, "SELECT COUNT(*) as count FROM category WHERE isActive = 1");

include 'includes/header.php';
?>

<!-- Quick Actions -->
<div class="quick-actions">
    <a href="products.php?action=add" class="quick-action">
        <i class='bx bx-plus-circle'></i>
        <span>Tambah Produk</span>
    </a>
    <a href="orders.php?status=pending" class="quick-action">
        <i class='bx bx-time'></i>
        <span>Pesanan Pending</span>
    </a>
    <a href="tables.php" class="quick-action">
        <i class='bx bx-qr'></i>
        <span>Kelola Meja</span>
    </a>
    <a href="reports.php" class="quick-action">
        <i class='bx bx-file'></i>
        <span>Lihat Laporan</span>
    </a>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon primary">
            <i class='bx bx-coffee'></i>
        </div>
        <div class="stat-info">
            <h3><?= number_format($totalProducts) ?></h3>
            <p>Total Produk</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon warning">
            <i class='bx bx-shopping-bag'></i>
        </div>
        <div class="stat-info">
            <h3><?= number_format($todayOrders) ?></h3>
            <p>Pesanan Hari Ini</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon success">
            <i class='bx bx-money'></i>
        </div>
        <div class="stat-info">
            <h3><?= formatRupiah($todayRevenue) ?></h3>
            <p>Pendapatan Hari Ini</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon info">
            <i class='bx bx-loader-circle'></i>
        </div>
        <div class="stat-info">
            <h3><?= number_format($pendingOrders) ?></h3>
            <p>Pesanan Diproses</p>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Recent Orders -->
    <div class="card">
        <div class="card-header">
            <h2><i class='bx bx-history'></i> Pesanan Terbaru</h2>
            <a href="orders.php" class="btn btn-primary btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No. Order</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>
                            <?php while ($order = $recentOrders->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($order['orderNumber']) ?></strong></td>
                                <td><?= htmlspecialchars($order['userName'] ?? 'Guest') ?></td>
                                <td><?= formatRupiah($order['total']) ?></td>
                                <td>
                                    <?php
                                    $statusClass = [
                                        'pending' => 'warning',
                                        'preparing' => 'info',
                                        'ready' => 'primary',
                                        'completed' => 'success',
                                        'cancelled' => 'danger'
                                    ][$order['status']] ?? 'secondary';
                                    $statusLabel = [
                                        'pending' => 'Menunggu',
                                        'preparing' => 'Diproses',
                                        'ready' => 'Siap',
                                        'completed' => 'Selesai',
                                        'cancelled' => 'Dibatalkan'
                                    ][$order['status']] ?? $order['status'];
                                    ?>
                                    <span class="badge badge-<?= $statusClass ?>"><?= $statusLabel ?></span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #666;">Belum ada pesanan</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div>
        <!-- Top Products -->
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h2><i class='bx bx-star'></i> Produk Terlaris</h2>
            </div>
            <div class="card-body">
                <?php if ($topProducts && $topProducts->num_rows > 0): ?>
                    <?php while ($product = $topProducts->fetch_assoc()): ?>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 14px;">
                        <?php $imgUrl = getProductImageUrl($product['image']); ?>
                        <?php if ($product['image']): ?>
                            <img src="<?= $imgUrl ?>" alt="" 
                                 style="width: 40px; height: 40px; border-radius: 8px; object-fit: cover;">
                        <?php else: ?>
                            <div class="product-img" style="width: 40px; height: 40px;">
                                <i class='bx bx-coffee'></i>
                            </div>
                        <?php endif; ?>
                        <div style="flex: 1;">
                            <strong style="font-size: 14px;"><?= htmlspecialchars($product['name']) ?></strong>
                            <p style="color: #666; font-size: 12px; margin: 0;">
                                <?= number_format($product['totalSold']) ?> terjual
                            </p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: #666; text-align: center;">Belum ada data</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Summary -->
        <div class="card">
            <div class="card-header">
                <h2><i class='bx bx-pie-chart-alt-2'></i> Ringkasan</h2>
            </div>
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #eee;">
                    <span style="color: #666;"><i class='bx bx-user' style="margin-right: 8px;"></i>Total Pengguna</span>
                    <strong><?= number_format($totalUsers) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #eee;">
                    <span style="color: #666;"><i class='bx bx-category' style="margin-right: 8px;"></i>Kategori</span>
                    <strong><?= number_format($categoriesCount) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #eee;">
                    <span style="color: #666;"><i class='bx bx-chair' style="margin-right: 8px;"></i>Total Meja</span>
                    <strong><?= number_format($totalTables) ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #666;"><i class='bx bx-receipt' style="margin-right: 8px;"></i>Total Transaksi</span>
                    <strong><?= number_format($totalOrders) ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
