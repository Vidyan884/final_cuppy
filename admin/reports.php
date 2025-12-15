<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Laporan';
$currentPage = 'reports';

// Check if Order table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'Order'");
$orderTableExists = $tableCheck && $tableCheck->num_rows > 0;

// Date range
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Initialize default values
$revenueStats = [
    'totalOrders' => 0,
    'totalRevenue' => 0,
    'avgOrder' => 0
];
$dailyRevenue = null;
$topProducts = null;
$categoryStats = null;
$orderTypeStats = null;

if ($orderTableExists) {
    // Revenue stats
    $revenueResult = $conn->query("
        SELECT 
            COUNT(*) as totalOrders,
            COALESCE(SUM(total), 0) as totalRevenue,
            COALESCE(AVG(total), 0) as avgOrder
        FROM `Order` 
        WHERE status != 'cancelled' 
        AND DATE(createdAt) BETWEEN '$startDate' AND '$endDate'
    ");
    if ($revenueResult) {
        $revenueStats = $revenueResult->fetch_assoc();
    }

    // Daily revenue
    $dailyRevenue = $conn->query("
        SELECT DATE(createdAt) as date, 
               COUNT(*) as orders, 
               SUM(total) as revenue
        FROM `Order` 
        WHERE status != 'cancelled' 
        AND DATE(createdAt) BETWEEN '$startDate' AND '$endDate'
        GROUP BY DATE(createdAt)
        ORDER BY date DESC
    ");

    // Check if OrderItem table exists
    $orderItemCheck = $conn->query("SHOW TABLES LIKE 'OrderItem'");
    $orderItemExists = $orderItemCheck && $orderItemCheck->num_rows > 0;

    if ($orderItemExists) {
        // Top products
        $topProducts = $conn->query("
            SELECT p.name, p.category, SUM(oi.qty) as totalSold, SUM(oi.total) as totalRevenue
            FROM OrderItem oi
            JOIN product p ON oi.productId = p.id
            JOIN `Order` o ON oi.orderId = o.id
            WHERE o.status != 'cancelled'
            AND DATE(o.createdAt) BETWEEN '$startDate' AND '$endDate'
            GROUP BY p.id
            ORDER BY totalSold DESC
            LIMIT 10
        ");

        // Category stats
        $categoryStats = $conn->query("
            SELECT p.category, SUM(oi.qty) as totalSold, SUM(oi.total) as totalRevenue
            FROM OrderItem oi
            JOIN product p ON oi.productId = p.id
            JOIN `Order` o ON oi.orderId = o.id
            WHERE o.status != 'cancelled'
            AND DATE(o.createdAt) BETWEEN '$startDate' AND '$endDate'
            GROUP BY p.category
        ");
    }

    // Order type stats
    $orderTypeStats = $conn->query("
        SELECT orderType, COUNT(*) as count, SUM(total) as revenue
        FROM `Order`
        WHERE status != 'cancelled'
        AND DATE(createdAt) BETWEEN '$startDate' AND '$endDate'
        GROUP BY orderType
    ");
}

include 'includes/header.php';
?>

<!-- Date Filter -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" style="display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="margin: 0;">
                <label><i class='bx bx-calendar'></i> Tanggal Mulai</label>
                <input type="date" name="start_date" class="form-control" value="<?= $startDate ?>">
            </div>
            <div class="form-group" style="margin: 0;">
                <label><i class='bx bx-calendar'></i> Tanggal Akhir</label>
                <input type="date" name="end_date" class="form-control" value="<?= $endDate ?>">
            </div>
            <button type="submit" class="btn btn-primary">
                <i class='bx bx-filter-alt'></i> Filter
            </button>
            <a href="?start_date=<?= date('Y-m-01') ?>&end_date=<?= date('Y-m-d') ?>" class="btn">
                Bulan Ini
            </a>
            <a href="?start_date=<?= date('Y-m-d', strtotime('-7 days')) ?>&end_date=<?= date('Y-m-d') ?>" class="btn">
                7 Hari Terakhir
            </a>
        </form>
    </div>
</div>

<?php if (!$orderTableExists): ?>
<div class="alert alert-warning">
    <i class='bx bx-info-circle'></i>
    Tabel Order belum tersedia. Data laporan akan muncul setelah ada transaksi pertama dari aplikasi mobile.
</div>
<?php endif; ?>

<!-- Summary Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon success">
            <i class='bx bx-money'></i>
        </div>
        <div class="stat-info">
            <h3>Rp <?= number_format($revenueStats['totalRevenue'] ?? 0, 0, ',', '.') ?></h3>
            <p>Total Pendapatan</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon primary">
            <i class='bx bx-shopping-bag'></i>
        </div>
        <div class="stat-info">
            <h3><?= number_format($revenueStats['totalOrders'] ?? 0) ?></h3>
            <p>Total Pesanan</p>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="stat-icon info">
            <i class='bx bx-calculator'></i>
        </div>
        <div class="stat-info">
            <h3>Rp <?= number_format($revenueStats['avgOrder'] ?? 0, 0, ',', '.') ?></h3>
            <p>Rata-rata Pesanan</p>
        </div>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 24px;">
    <!-- Category Stats -->
    <div class="card">
        <div class="card-header">
            <h2><i class='bx bx-pie-chart-alt-2'></i> Penjualan per Kategori</h2>
        </div>
        <div class="card-body">
            <?php if ($categoryStats && $categoryStats->num_rows > 0): ?>
                <?php while ($cat = $categoryStats->fetch_assoc()): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #eee;">
                    <div>
                        <strong><?= ucfirst(str_replace('_', '-', $cat['category'] ?? 'Lainnya')) ?></strong>
                        <br><small style="color: #666;"><?= number_format($cat['totalSold'] ?? 0) ?> item terjual</small>
                    </div>
                    <div style="text-align: right;">
                        <strong style="color: var(--primary);">Rp <?= number_format($cat['totalRevenue'] ?? 0, 0, ',', '.') ?></strong>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class='bx bx-pie-chart-alt-2' style="font-size: 48px; color: #ddd;"></i>
                    <p style="margin-top: 12px;">Belum ada data kategori</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Order Type Stats -->
    <div class="card">
        <div class="card-header">
            <h2><i class='bx bx-restaurant'></i> Tipe Pesanan</h2>
        </div>
        <div class="card-body">
            <?php if ($orderTypeStats && $orderTypeStats->num_rows > 0): ?>
                <?php while ($type = $orderTypeStats->fetch_assoc()): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #eee;">
                    <div>
                        <strong><?= ($type['orderType'] ?? '') === 'dine_in' ? 'Dine In' : 'Take Away' ?></strong>
                        <br><small style="color: #666;"><?= number_format($type['count'] ?? 0) ?> pesanan</small>
                    </div>
                    <div style="text-align: right;">
                        <strong style="color: var(--primary);">Rp <?= number_format($type['revenue'] ?? 0, 0, ',', '.') ?></strong>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <i class='bx bx-restaurant' style="font-size: 48px; color: #ddd;"></i>
                    <p style="margin-top: 12px;">Belum ada data tipe pesanan</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Top Products -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-header">
        <h2><i class='bx bx-star'></i> Produk Terlaris</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if ($topProducts && $topProducts->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Terjual</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $rank = 1; while ($product = $topProducts->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?= $rank++ ?></strong></td>
                        <td><strong><?= htmlspecialchars($product['name'] ?? '') ?></strong></td>
                        <td><span class="badge badge-primary"><?= ucfirst(str_replace('_', '-', $product['category'] ?? '')) ?></span></td>
                        <td><?= number_format($product['totalSold'] ?? 0) ?> item</td>
                        <td>Rp <?= number_format($product['totalRevenue'] ?? 0, 0, ',', '.') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class='bx bx-star' style="font-size: 48px; color: #ddd;"></i>
            <p style="margin-top: 12px;">Belum ada data produk terlaris</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Daily Revenue -->
<div class="card">
    <div class="card-header">
        <h2><i class='bx bx-line-chart'></i> Pendapatan Harian</h2>
    </div>
    <div class="card-body" style="padding: 0;">
        <?php if ($dailyRevenue && $dailyRevenue->num_rows > 0): ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jumlah Pesanan</th>
                        <th>Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($day = $dailyRevenue->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d M Y', strtotime($day['date'])) ?></td>
                        <td><?= number_format($day['orders'] ?? 0) ?> pesanan</td>
                        <td><strong>Rp <?= number_format($day['revenue'] ?? 0, 0, ',', '.') ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class='bx bx-line-chart' style="font-size: 48px; color: #ddd;"></i>
            <p style="margin-top: 12px;">Belum ada data pendapatan harian</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
