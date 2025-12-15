<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Kelola Transaksi';
$currentPage = 'orders';

$message = '';
$messageType = '';

// Check if Order table exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'Order'");
$orderTableExists = $tableCheck && $tableCheck->num_rows > 0;

if (!$orderTableExists) {
    // Try lowercase
    $tableCheck2 = $conn->query("SHOW TABLES LIKE 'order'");
    $orderTableExists = $tableCheck2 && $tableCheck2->num_rows > 0;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $orderTableExists) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $orderId = intval($_POST['order_id'] ?? 0);
        $status = $_POST['status'] ?? '';

        $validStatuses = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];
        if (in_array($status, $validStatuses)) {
            $stmt = $conn->prepare("UPDATE `Order` SET status = ?, updatedAt = NOW() WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("si", $status, $orderId);
                
                if ($stmt->execute()) {
                    // If completed or cancelled, free the table
                    if (in_array($status, ['completed', 'cancelled'])) {
                        $conn->query("UPDATE CafeTable SET isOccupied = 0 WHERE id = (SELECT tableId FROM `Order` WHERE id = $orderId)");
                    }
                    
                    $message = 'Status pesanan berhasil diupdate';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal mengupdate status';
                    $messageType = 'danger';
                }
                $stmt->close();
            }
        }
    }
}

// Initialize orders as empty array
$orders = [];
$orderDetail = null;
$orderItems = [];

if ($orderTableExists) {
    // Filters
    $status = $_GET['status'] ?? '';
    $date = $_GET['date'] ?? '';
    $search = $_GET['search'] ?? '';

    $sql = "SELECT o.*, u.name as userName, u.email as userEmail, t.tableNumber 
            FROM `Order` o 
            LEFT JOIN user u ON o.userId = u.id 
            LEFT JOIN CafeTable t ON o.tableId = t.id 
            WHERE 1=1";

    if ($status) {
        $sql .= " AND o.status = '" . $conn->real_escape_string($status) . "'";
    }
    if ($date) {
        $sql .= " AND DATE(o.createdAt) = '" . $conn->real_escape_string($date) . "'";
    }
    if ($search) {
        $sql .= " AND (o.orderNumber LIKE '%" . $conn->real_escape_string($search) . "%' 
                  OR u.name LIKE '%" . $conn->real_escape_string($search) . "%')";
    }
    $sql .= " ORDER BY o.createdAt DESC";

    $ordersResult = $conn->query($sql);
    if ($ordersResult) {
        $orders = $ordersResult;
    }

    // Get order details for modal
    if (isset($_GET['view'])) {
        $viewId = intval($_GET['view']);
        $detailResult = $conn->query("
            SELECT o.*, u.name as userName, u.email as userEmail, t.tableNumber 
            FROM `Order` o 
            LEFT JOIN user u ON o.userId = u.id 
            LEFT JOIN CafeTable t ON o.tableId = t.id 
            WHERE o.id = $viewId
        ");
        
        if ($detailResult && $detailResult->num_rows > 0) {
            $orderDetail = $detailResult->fetch_assoc();
            
            $itemsResult = $conn->query("
                SELECT oi.*, p.name as productName, p.image 
                FROM OrderItem oi 
                JOIN product p ON oi.productId = p.id 
                WHERE oi.orderId = $viewId
            ");
            if ($itemsResult) {
                $orderItems = $itemsResult;
            }
        }
    }
} else {
    $status = $_GET['status'] ?? '';
    $date = $_GET['date'] ?? '';
    $search = $_GET['search'] ?? '';
}

include 'includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class='bx bx-<?= $messageType === 'success' ? 'check-circle' : 'error-circle' ?>'></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<?php if (!$orderTableExists): ?>
    <div class="alert alert-warning">
        <i class='bx bx-info-circle'></i>
        Tabel Order belum tersedia. Silakan jalankan migrasi database terlebih dahulu atau buat pesanan pertama dari aplikasi mobile.
    </div>
<?php endif; ?>

<!-- Order Detail Modal -->
<?php if ($orderDetail): ?>
<div class="modal-overlay" id="orderDetailModal" style="display: flex;">
    <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
            <h3><i class='bx bx-receipt'></i> Detail Pesanan #<?= htmlspecialchars($orderDetail['orderNumber']) ?></h3>
            <button class="modal-close" onclick="window.location='orders.php'">&times;</button>
        </div>
        <div class="modal-body">
            <!-- Order Info -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                <div>
                    <strong>Pelanggan:</strong><br>
                    <?= htmlspecialchars($orderDetail['userName'] ?? 'Guest') ?>
                </div>
                <div>
                    <strong>Tanggal:</strong><br>
                    <?= date('d M Y H:i', strtotime($orderDetail['createdAt'])) ?>
                </div>
                <div>
                    <strong>Tipe:</strong><br>
                    <?= $orderDetail['orderType'] === 'dine_in' ? 'Dine In' : 'Take Away' ?>
                    <?= $orderDetail['tableNumber'] ? ' - Meja ' . $orderDetail['tableNumber'] : '' ?>
                </div>
                <div>
                    <strong>Status:</strong><br>
                    <?php
                    $statusClass = [
                        'pending' => 'warning',
                        'preparing' => 'info',
                        'ready' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger'
                    ][$orderDetail['status']] ?? 'secondary';
                    $statusLabel = [
                        'pending' => 'Menunggu',
                        'preparing' => 'Diproses',
                        'ready' => 'Siap',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan'
                    ][$orderDetail['status']] ?? $orderDetail['status'];
                    ?>
                    <span class="badge badge-<?= $statusClass ?>"><?= $statusLabel ?></span>
                </div>
            </div>

            <!-- Order Items -->
            <h4 style="margin-bottom: 12px;"><i class='bx bx-food-menu'></i> Item Pesanan</h4>
            <table class="table" style="margin-bottom: 20px;">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Harga</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orderItems && $orderItems->num_rows > 0): ?>
                        <?php while ($item = $orderItems->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($item['productName']) ?>
                                <?php if (!empty($item['size'])): ?>
                                    <br><small>Size: <?= $item['size'] ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= $item['qty'] ?></td>
                            <td>Rp <?= number_format($item['price'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format($item['total'], 0, ',', '.') ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #666;">Tidak ada item</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Totals -->
            <div style="text-align: right; border-top: 1px solid #eee; padding-top: 16px;">
                <p>Subtotal: Rp <?= number_format($orderDetail['subtotal'] ?? 0, 0, ',', '.') ?></p>
                <p>Pajak (12%): Rp <?= number_format($orderDetail['tax'] ?? 0, 0, ',', '.') ?></p>
                <p style="font-size: 18px; font-weight: bold; color: var(--primary);">
                    Total: Rp <?= number_format($orderDetail['total'] ?? 0, 0, ',', '.') ?>
                </p>
            </div>

            <?php if (!empty($orderDetail['notes'])): ?>
                <div style="margin-top: 16px; padding: 12px; background: #f5f5f5; border-radius: 8px;">
                    <strong><i class='bx bx-note'></i> Catatan:</strong><br>
                    <?= htmlspecialchars($orderDetail['notes']) ?>
                </div>
            <?php endif; ?>

            <!-- Update Status -->
            <?php if (!in_array($orderDetail['status'], ['completed', 'cancelled'])): ?>
            <form method="POST" style="margin-top: 20px; padding-top: 16px; border-top: 1px solid #eee;">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" value="<?= $orderDetail['id'] ?>">
                <div style="display: flex; gap: 12px;">
                    <select name="status" class="form-control">
                        <option value="pending" <?= $orderDetail['status'] === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="preparing" <?= $orderDetail['status'] === 'preparing' ? 'selected' : '' ?>>Diproses</option>
                        <option value="ready" <?= $orderDetail['status'] === 'ready' ? 'selected' : '' ?>>Siap</option>
                        <option value="completed" <?= $orderDetail['status'] === 'completed' ? 'selected' : '' ?>>Selesai</option>
                        <option value="cancelled" <?= $orderDetail['status'] === 'cancelled' ? 'selected' : '' ?>>Batal</option>
                    </select>
                    <button type="submit" class="btn btn-primary">
                        <i class='bx bx-check'></i> Update Status
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2><i class='bx bx-receipt'></i> Daftar Transaksi</h2>
    </div>
    <div class="card-body">
        <!-- Filter -->
        <form method="GET" class="search-box" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px;">
            <input type="text" name="search" placeholder="Cari no. order atau pelanggan..." 
                   value="<?= htmlspecialchars($search) ?>" class="form-control" style="flex: 1; min-width: 200px;">
            <select name="status" class="form-control" style="width: 150px;">
                <option value="">Semua Status</option>
                <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Menunggu</option>
                <option value="preparing" <?= $status === 'preparing' ? 'selected' : '' ?>>Diproses</option>
                <option value="ready" <?= $status === 'ready' ? 'selected' : '' ?>>Siap</option>
                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Selesai</option>
                <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>Dibatalkan</option>
            </select>
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" class="form-control" style="width: 150px;">
            <button type="submit" class="btn btn-primary">
                <i class='bx bx-filter-alt'></i> Filter
            </button>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Order</th>
                        <th>Pelanggan</th>
                        <th>Tipe</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orderTableExists && $orders && $orders->num_rows > 0): ?>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($order['orderNumber']) ?></strong></td>
                            <td>
                                <?= htmlspecialchars($order['userName'] ?? 'Guest') ?>
                                <br><small style="color: #666;"><?= htmlspecialchars($order['userEmail'] ?? '') ?></small>
                            </td>
                            <td>
                                <?= $order['orderType'] === 'dine_in' ? 'Dine In' : 'Take Away' ?>
                                <?php if ($order['tableNumber']): ?>
                                    <br><small>Meja <?= htmlspecialchars($order['tableNumber']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>Rp <?= number_format($order['total'], 0, ',', '.') ?></td>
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
                            <td><?= date('d/m/Y H:i', strtotime($order['createdAt'])) ?></td>
                            <td>
                                <a href="?view=<?= $order['id'] ?>" class="btn btn-info btn-sm">
                                    <i class='bx bx-show'></i> Detail
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                                <i class='bx bx-receipt' style="font-size: 48px; color: #ddd;"></i>
                                <p style="margin-top: 12px;">Belum ada transaksi</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
