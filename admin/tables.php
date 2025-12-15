<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Kelola Meja';
$currentPage = 'tables';
$useDataTables = true; // Flag untuk load DataTables

$message = '';
$messageType = '';

// Check if CafeTable exists
$tableCheck = $conn->query("SHOW TABLES LIKE 'CafeTable'");
$cafeTableExists = $tableCheck && $tableCheck->num_rows > 0;

// If table doesn't exist, try to create it
if (!$cafeTableExists) {
    $createTableSQL = "CREATE TABLE IF NOT EXISTS CafeTable (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tableNumber VARCHAR(10) NOT NULL UNIQUE,
        qrCode VARCHAR(100) NOT NULL UNIQUE,
        capacity INT DEFAULT 4,
        isOccupied TINYINT(1) DEFAULT 0,
        createdAt DATETIME DEFAULT CURRENT_TIMESTAMP,
        updatedAt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    if ($conn->query($createTableSQL)) {
        $cafeTableExists = true;
        $message = 'Tabel meja berhasil dibuat';
        $messageType = 'success';
    }
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cafeTableExists) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $tableNumber = trim($_POST['tableNumber'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 4);

        if (empty($tableNumber)) {
            $message = 'Nomor meja wajib diisi';
            $messageType = 'danger';
        } else {
            // Generate QR code
            $qrCode = 'TABLE_' . $tableNumber . '_' . strtoupper(bin2hex(random_bytes(4)));

            $stmt = $conn->prepare("INSERT INTO CafeTable (tableNumber, qrCode, capacity, createdAt) VALUES (?, ?, ?, NOW())");
            if ($stmt) {
                $stmt->bind_param("ssi", $tableNumber, $qrCode, $capacity);
                
                if ($stmt->execute()) {
                    $newTableId = $conn->insert_id;
                    $message = 'Meja berhasil ditambahkan';
                    $messageType = 'success';
                    header("Location: tables.php?showqr=$newTableId&success=1");
                    exit;
                } else {
                    if ($conn->errno === 1062) {
                        $message = 'Nomor meja sudah ada';
                    } else {
                        $message = 'Gagal menambahkan meja: ' . $conn->error;
                    }
                    $messageType = 'danger';
                }
                $stmt->close();
            } else {
                $message = 'Gagal prepare statement: ' . $conn->error;
                $messageType = 'danger';
            }
        }
    }

    if ($action === 'edit') {
        $id = intval($_POST['id'] ?? 0);
        $tableNumber = trim($_POST['tableNumber'] ?? '');
        $capacity = intval($_POST['capacity'] ?? 4);
        $isOccupied = isset($_POST['isOccupied']) ? 1 : 0;

        $stmt = $conn->prepare("UPDATE CafeTable SET tableNumber=?, capacity=?, isOccupied=? WHERE id=?");
        if ($stmt) {
            $stmt->bind_param("siii", $tableNumber, $capacity, $isOccupied, $id);
            
            if ($stmt->execute()) {
                $message = 'Meja berhasil diupdate';
                $messageType = 'success';
            } else {
                $message = 'Gagal mengupdate meja';
                $messageType = 'danger';
            }
            $stmt->close();
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        
        // Check if Order table exists first
        $orderTableCheck = $conn->query("SHOW TABLES LIKE 'Order'");
        $hasOrders = false;
        
        if ($orderTableCheck && $orderTableCheck->num_rows > 0) {
            $checkResult = $conn->query("SELECT COUNT(*) as count FROM `Order` WHERE tableId = $id");
            if ($checkResult) {
                $check = $checkResult->fetch_assoc();
                $hasOrders = $check['count'] > 0;
            }
        }
        
        if ($hasOrders) {
            $message = 'Meja tidak dapat dihapus karena memiliki riwayat pesanan';
            $messageType = 'danger';
        } else {
            $stmt = $conn->prepare("DELETE FROM CafeTable WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $message = 'Meja berhasil dihapus';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal menghapus meja';
                    $messageType = 'danger';
                }
                $stmt->close();
            }
        }
    }

    if ($action === 'toggle_status') {
        $id = intval($_POST['id'] ?? 0);
        $conn->query("UPDATE CafeTable SET isOccupied = NOT isOccupied WHERE id = $id");
        $message = 'Status meja diupdate';
        $messageType = 'success';
    }

    if ($action === 'seed') {
        $count = 0;
        for ($i = 1; $i <= 50; $i++) {
            $tableNumber = str_pad($i, 2, '0', STR_PAD_LEFT);
            $qrCode = 'TABLE_' . $tableNumber . '_' . strtoupper(bin2hex(random_bytes(4)));
            
            // Kapasitas berdasarkan nomor meja
            if ($i <= 10) {
                $capacity = 2; // Meja 1-10: 2 orang
            } elseif ($i <= 30) {
                $capacity = 4; // Meja 11-30: 4 orang
            } elseif ($i <= 40) {
                $capacity = 6; // Meja 31-40: 6 orang
            } else {
                $capacity = 8; // Meja 41-50: 8 orang (VIP/keluarga)
            }

            $stmt = $conn->prepare("INSERT IGNORE INTO CafeTable (tableNumber, qrCode, capacity, createdAt) VALUES (?, ?, ?, NOW())");
            if ($stmt) {
                $stmt->bind_param("ssi", $tableNumber, $qrCode, $capacity);
                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $count++;
                }
                $stmt->close();
            }
        }
        $message = "$count meja berhasil ditambahkan (total 50 meja)";
        $messageType = 'success';
    }
}

// Check for success message from redirect
if (isset($_GET['success'])) {
    $message = 'Meja berhasil ditambahkan! QR Code ditampilkan di bawah.';
    $messageType = 'success';
}

// Initialize variables
$tables = null;
$tablesForGrid = null;
$editTable = null;
$showQRTable = null;

if ($cafeTableExists) {
    // Get tables for list view
    $tablesResult = $conn->query("SELECT * FROM CafeTable ORDER BY tableNumber ASC");
    if ($tablesResult) {
        $tables = $tablesResult;
    }

    // Get table for edit
    if (isset($_GET['edit'])) {
        $editId = intval($_GET['edit']);
        $editResult = $conn->query("SELECT * FROM CafeTable WHERE id = $editId");
        if ($editResult && $editResult->num_rows > 0) {
            $editTable = $editResult->fetch_assoc();
        }
    }

    // Get table for QR display
    if (isset($_GET['showqr'])) {
        $showQRId = intval($_GET['showqr']);
        $showQRResult = $conn->query("SELECT * FROM CafeTable WHERE id = $showQRId");
        if ($showQRResult && $showQRResult->num_rows > 0) {
            $showQRTable = $showQRResult->fetch_assoc();
        }
    }
}

include 'includes/header.php';
?>

<style>
.qr-modal {
    max-width: 450px;
}
.qr-code-container {
    background: white;
    padding: 30px;
    border-radius: 16px;
    text-align: center;
    border: 3px dashed var(--primary);
}
.qr-code-container img {
    max-width: 200px;
    margin: 20px auto;
    display: block;
}
.qr-code-text {
    font-family: monospace;
    background: #f5f5f5;
    padding: 12px 20px;
    border-radius: 8px;
    font-size: 14px;
    word-break: break-all;
    margin: 16px 0;
}
.table-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.table-card {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    border-radius: 20px;
    padding: 24px;
    text-align: center;
    border: 2px solid #28a745;
    transition: transform 0.3s, box-shadow 0.3s;
    position: relative;
}
.table-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}
.table-card.occupied {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
    border-color: #ffc107;
}
.table-card .table-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 16px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}
.table-card .table-icon i {
    font-size: 28px;
}
.table-card h3 {
    margin: 0 0 8px;
    font-size: 20px;
}
.table-card .qr-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    background: var(--primary);
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    cursor: pointer;
    text-decoration: none;
}
.table-card .qr-badge:hover {
    background: #1e5a3a;
}
.print-qr-btn {
    background: linear-gradient(135deg, var(--primary) 0%, #1e5a3a 100%);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 16px;
}
.print-qr-btn:hover {
    opacity: 0.9;
}
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #666;
}
.empty-state i {
    font-size: 80px;
    color: #ddd;
    margin-bottom: 20px;
}
@media print {
    .no-print { display: none !important; }
    .qr-code-container { border: 2px solid #000; }
}
</style>

<?php if ($message): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class='bx bx-<?= $messageType === 'success' ? 'check-circle' : 'error-circle' ?>'></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- QR Code Display Modal -->
<?php if ($showQRTable): ?>
<div class="modal-overlay" id="qrModal" style="display:flex;">
    <div class="modal qr-modal">
        <div class="modal-header">
            <h3><i class='bx bx-qr'></i> QR Code Meja <?= htmlspecialchars($showQRTable['tableNumber']) ?></h3>
            <button class="modal-close" onclick="window.location='tables.php';">&times;</button>
        </div>
        <div class="modal-body">
            <div class="qr-code-container" id="printableQR">
                <h2 style="color: var(--primary); margin-bottom: 8px;">☕ Cuppy Coffee</h2>
                <p style="color: #666; margin-bottom: 16px;">Scan untuk memesan di meja ini</p>
                
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?= urlencode($showQRTable['qrCode']) ?>" 
                     alt="QR Code Meja <?= htmlspecialchars($showQRTable['tableNumber']) ?>">
                
                <h3 style="margin: 16px 0 8px;">Meja <?= htmlspecialchars($showQRTable['tableNumber']) ?></h3>
                <p style="color: #666;">Kapasitas: <?= $showQRTable['capacity'] ?> orang</p>
                
                <div class="qr-code-text">
                    <?= htmlspecialchars($showQRTable['qrCode']) ?>
                </div>
            </div>
            
            <div style="text-align: center;" class="no-print">
                <button onclick="printQR()" class="print-qr-btn">
                    <i class='bx bx-printer'></i> Cetak QR Code
                </button>
                <button onclick="downloadQR('<?= htmlspecialchars($showQRTable['qrCode']) ?>', '<?= htmlspecialchars($showQRTable['tableNumber']) ?>')" class="print-qr-btn" style="background: #17a2b8;">
                    <i class='bx bx-download'></i> Download
                </button>
            </div>
        </div>
        <div class="modal-footer no-print">
            <button type="button" class="btn btn-primary" onclick="window.location='tables.php';">
                <i class='bx bx-check'></i> Selesai
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add/Edit Modal -->
<div class="modal-overlay" id="tableModal" <?= isset($_GET['action']) || $editTable ? 'style="display:flex;"' : '' ?>>
    <div class="modal">
        <div class="modal-header">
            <h3><i class='bx bx-<?= $editTable ? 'edit' : 'plus' ?>'></i> <?= $editTable ? 'Edit Meja' : 'Tambah Meja Baru' ?></h3>
            <button class="modal-close" onclick="closeModal('tableModal'); window.location='tables.php';">&times;</button>
        </div>
        <form method="POST">
            <div class="modal-body">
                <input type="hidden" name="action" value="<?= $editTable ? 'edit' : 'add' ?>">
                <?php if ($editTable): ?>
                    <input type="hidden" name="id" value="<?= $editTable['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label><i class='bx bx-hash'></i> Nomor Meja *</label>
                    <input type="text" name="tableNumber" class="form-control" required
                           value="<?= htmlspecialchars($editTable['tableNumber'] ?? '') ?>"
                           placeholder="Contoh: 01, 02, A1">
                </div>

                <div class="form-group">
                    <label><i class='bx bx-user'></i> Kapasitas (Orang)</label>
                    <input type="number" name="capacity" class="form-control" min="1" max="20"
                           value="<?= $editTable['capacity'] ?? 4 ?>">
                </div>

                <?php if ($editTable): ?>
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="isOccupied" 
                               <?= $editTable['isOccupied'] ? 'checked' : '' ?>>
                        Sedang Terisi
                    </label>
                </div>

                <div class="form-group">
                    <label><i class='bx bx-qr'></i> Kode QR</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" class="form-control" value="<?= htmlspecialchars($editTable['qrCode']) ?>" readonly style="flex:1;">
                        <a href="?showqr=<?= $editTable['id'] ?>" class="btn btn-info">
                            <i class='bx bx-show'></i> Lihat
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info" style="margin-top: 16px;">
                    <i class='bx bx-info-circle'></i>
                    QR Code akan otomatis dibuat setelah meja ditambahkan
                </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('tableModal'); window.location='tables.php';">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class='bx bx-save'></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class='bx bx-chair'></i> Daftar Meja</h2>
        <div style="display: flex; gap: 12px;">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="seed">
                <button type="submit" class="btn btn-info" onclick="return confirm('Tambah 50 meja sekaligus?')">
                    <i class='bx bx-magic-wand'></i> Seed 50 Meja
                </button>
            </form>
            <button onclick="openModal('tableModal')" class="btn btn-primary">
                <i class='bx bx-plus'></i> Tambah Meja
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php 
        // Get fresh data for grid
        $tablesForGrid = $cafeTableExists ? $conn->query("SELECT * FROM CafeTable ORDER BY tableNumber ASC") : null;
        
        if ($tablesForGrid && $tablesForGrid->num_rows > 0): 
        ?>
        <!-- Table Grid View -->
        <div class="table-card-grid">
            <?php while ($table = $tablesForGrid->fetch_assoc()): ?>
            <div class="table-card <?= $table['isOccupied'] ? 'occupied' : '' ?>">
                <a href="?showqr=<?= $table['id'] ?>" class="qr-badge" title="Lihat QR Code">
                    <i class='bx bx-qr'></i> QR
                </a>
                <div class="table-icon">
                    <i class='bx <?= $table['isOccupied'] ? 'bx-time' : 'bx-restaurant' ?>' 
                       style="color: <?= $table['isOccupied'] ? '#856404' : '#155724' ?>;"></i>
                </div>
                <h3>Meja <?= htmlspecialchars($table['tableNumber']) ?></h3>
                <p style="color: #666; font-size: 14px; margin: 0 0 12px;">
                    <i class='bx bx-user'></i> <?= $table['capacity'] ?> orang
                </p>
                <span class="badge badge-<?= $table['isOccupied'] ? 'warning' : 'success' ?>">
                    <?= $table['isOccupied'] ? 'Terisi' : 'Tersedia' ?>
                </span>
                <div style="margin-top: 16px; display: flex; gap: 8px; justify-content: center;">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="id" value="<?= $table['id'] ?>">
                        <button type="submit" class="btn btn-sm <?= $table['isOccupied'] ? 'btn-success' : 'btn-warning' ?>" title="<?= $table['isOccupied'] ? 'Set Kosong' : 'Set Terisi' ?>">
                            <i class='bx bx-<?= $table['isOccupied'] ? 'check' : 'x' ?>'></i>
                        </button>
                    </form>
                    <a href="?edit=<?= $table['id'] ?>" class="btn btn-info btn-sm" title="Edit">
                        <i class='bx bx-edit'></i>
                    </a>
                    <a href="?showqr=<?= $table['id'] ?>" class="btn btn-primary btn-sm" title="Lihat QR">
                        <i class='bx bx-qr-scan'></i>
                    </a>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <!-- Table List View with DataTables -->
        <h4 style="margin-bottom: 16px;"><i class='bx bx-list-ul'></i> Daftar Lengkap</h4>
        <div class="table-responsive">
            <table class="table" id="tablesDataTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nomor Meja</th>
                        <th>Kapasitas</th>
                        <th>Kode QR</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Get fresh data for table list
                    $tablesForList = $conn->query("SELECT * FROM CafeTable ORDER BY tableNumber ASC");
                    $no = 1;
                    while ($table = $tablesForList->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong>Meja <?= htmlspecialchars($table['tableNumber']) ?></strong></td>
                        <td><?= $table['capacity'] ?> orang</td>
                        <td>
                            <code style="font-size: 11px; background: #f5f5f5; padding: 4px 8px; border-radius: 4px;">
                                <?= htmlspecialchars(substr($table['qrCode'], 0, 20)) ?>...
                            </code>
                            <a href="?showqr=<?= $table['id'] ?>" style="margin-left: 8px; color: var(--primary);">
                                <i class='bx bx-show'></i>
                            </a>
                        </td>
                        <td>
                            <?php if ($table['isOccupied']): ?>
                                <span class="badge badge-warning">Terisi</span>
                            <?php else: ?>
                                <span class="badge badge-success">Tersedia</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($table['createdAt'])) ?></td>
                        <td>
                            <div class="action-btns">
                                <a href="?showqr=<?= $table['id'] ?>" class="btn btn-primary btn-sm" title="QR Code">
                                    <i class='bx bx-qr'></i>
                                </a>
                                <a href="?edit=<?= $table['id'] ?>" class="btn btn-warning btn-sm" title="Edit">
                                    <i class='bx bx-edit'></i>
                                </a>
                                <form method="POST" style="display: inline;"
                                      onsubmit="return confirm('Hapus meja ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $table['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" title="Hapus">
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
        <?php else: ?>
        <div class="empty-state">
            <i class='bx bx-chair'></i>
            <h3>Belum Ada Meja</h3>
            <p>Klik tombol "Tambah Meja" atau "Seed Meja" untuk menambahkan meja baru</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

<style>
/* =============================
   General Wrapper
============================= */
.dataTables_wrapper {
    padding: 20px 0;
}

/* Length (Show entries) & Search */
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter {
    margin-bottom: 20px;
}

.dataTables_wrapper .dataTables_length select {
    padding: 8px 32px 8px 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background: white;
    margin: 0 8px;
}

.dataTables_wrapper .dataTables_filter input {
    padding: 10px 16px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-left: 8px;
    min-width: 250px;
}

.dataTables_wrapper .dataTables_filter input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(46, 125, 90, 0.1);
}

/* Info */
.dataTables_wrapper .dataTables_info {
    padding-top: 16px;
    color: #666;
}


/* =============================
   Pagination Fix — Tidak turun kebawah
============================= */
.dataTables_paginate {
    white-space: nowrap !important;
}

.dataTables_paginate .pagination {
    display: flex !important;
    flex-wrap: nowrap !important;
    gap: 6px;
    align-items: center;
}

/* Pagination Buttons */
.dataTables_wrapper .dataTables_paginate .paginate_button {
    display: inline-block;
    padding: 8px 14px;
    margin: 0 2px;
    border-radius: 8px;
    border: 1px solid #ddd;
    background: white;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 16px;
    font-weight: 600;
    min-width: 38px;
    text-align: center;
}

.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
    background: var(--primary);
    color: white !important;
    border-color: var(--primary);
}

.dataTables_wrapper .dataTables_paginate .paginate_button.current {
    background: var(--primary);
    color: white !important;
    border-color: var(--primary);
}

/* Disabled */
.dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
    background: white;
    color: #777 !important;
    border-color: #ddd;
}

/* Previous & Next buttons */
.dataTables_wrapper .dataTables_paginate .paginate_button.previous,
.dataTables_wrapper .dataTables_paginate .paginate_button.next {
    font-size: 18px;
}

/* First & Last buttons */
.dataTables_wrapper .dataTables_paginate .paginate_button.first,
.dataTables_wrapper .dataTables_paginate .paginate_button.last {
    font-size: 16px;
}


/* =============================
   Table Header Styling
============================= */
#tablesDataTable thead th {
    background: linear-gradient(135deg, var(--primary) 0%, #1e5a3a 100%);
    color: white;
    font-weight: 600;
    padding: 14px 12px;
    border: none;
    cursor: pointer;
}

#tablesDataTable thead th:hover {
    background: linear-gradient(135deg, #1e5a3a 0%, var(--primary) 100%);
}

#tablesDataTable thead th.sorting:after,
#tablesDataTable thead th.sorting_asc:after,
#tablesDataTable thead th.sorting_desc:after {
    color: white !important;
    opacity: 0.9;
}


/* =============================
   Table Body
============================= */
#tablesDataTable tbody tr:hover {
    background-color: rgba(46, 125, 90, 0.05);
}

#tablesDataTable tbody td {
    padding: 12px;
    vertical-align: middle;
}


/* =============================
   DataTables Buttons (Excel, PDF, etc)
============================= */
.dt-buttons {
    margin-bottom: 16px;
}

.dt-buttons .dt-button {
    padding: 8px 16px;
    border-radius: 8px;
    border: 1px solid #ddd;
    background: white;
    margin-right: 8px;
    cursor: pointer;
    transition: all 0.2s;
}

.dt-buttons .dt-button:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}
</style>


<!-- jQuery (required for DataTables) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

<script>
function printQR() {
    window.print();
}

function downloadQR(qrCode, tableNumber) {
    const url = `https://api.qrserver.com/v1/create-qr-code/?size=400x400&data=${encodeURIComponent(qrCode)}`;
    const link = document.createElement('a');
    link.href = url;
    link.download = `QR_Meja_${tableNumber}.png`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Initialize DataTables
$(document).ready(function() {
    $('#tablesDataTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Semua"]],
        language: {
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            zeroRecords: "Data tidak ditemukan",
            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
            infoEmpty: "Tidak ada data tersedia",
            infoFiltered: "(difilter dari _MAX_ total data)",
            search: "Cari:",
            paginate: {
                first: "«",
                last: "»",
                next: "›",
                previous: "‹"
            },
            emptyTable: "Tidak ada data meja"
        },
        order: [[1, 'asc']],
        columnDefs: [
            { orderable: false, targets: [3, 6] },
            { className: 'text-center', targets: [0, 2, 4, 5] }
        ],

        /* pagination di bawah satu baris */
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>t<"row"<"col-sm-12"p>>',


        initComplete: function() {
            $('.dataTables_filter input').attr('placeholder', 'Ketik untuk mencari...');
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
