<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Admin Panel' ?> - Cuppy Coffee</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class='bx bx-coffee-togo' style="font-size: 32px;"></i>
            <h2>Cuppy</h2>
            <span>Admin Panel</span>
        </div>
        <nav class="sidebar-menu">
            <a href="index.php" class="menu-item <?= ($currentPage ?? '') == 'dashboard' ? 'active' : '' ?>">
                <i class='bx bxs-dashboard'></i>
                <span>Dashboard</span>
            </a>
            <a href="products.php" class="menu-item <?= ($currentPage ?? '') == 'products' ? 'active' : '' ?>">
                <i class='bx bx-coffee'></i>
                <span>Produk</span>
            </a>
            <a href="categories.php" class="menu-item <?= ($currentPage ?? '') == 'categories' ? 'active' : '' ?>">
                <i class='bx bx-category'></i>
                <span>Kategori</span>
            </a>
            <a href="orders.php" class="menu-item <?= ($currentPage ?? '') == 'orders' ? 'active' : '' ?>">
                <i class='bx bx-cart'></i>
                <span>Transaksi</span>
            </a>
            <a href="tables.php" class="menu-item <?= ($currentPage ?? '') == 'tables' ? 'active' : '' ?>">
                <i class='bx bx-chair'></i>
                <span>Meja</span>
            </a>
            <a href="users.php" class="menu-item <?= ($currentPage ?? '') == 'users' ? 'active' : '' ?>">
                <i class='bx bx-user-circle'></i>
                <span>Pengguna</span>
            </a>
            <a href="reports.php" class="menu-item <?= ($currentPage ?? '') == 'reports' ? 'active' : '' ?>">
                <i class='bx bx-line-chart'></i>
                <span>Laporan</span>
            </a>
            <a href="settings.php" class="menu-item <?= ($currentPage ?? '') == 'settings' ? 'active' : '' ?>">
                <i class='bx bx-cog'></i>
                <span>Pengaturan</span>
            </a>
            <a href="logout.php" class="menu-item">
                <i class='bx bx-log-out'></i>
                <span>Keluar</span>
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar">
            <h1><?= $pageTitle ?? 'Dashboard' ?></h1>
            <div class="topbar-right">
                <div class="admin-info">
                    <div class="admin-avatar">
                        <?= strtoupper(substr(getAdminName(), 0, 1)) ?>
                    </div>
                    <div>
                        <span style="font-weight: 600;"><?= htmlspecialchars(getAdminName()) ?></span>
                        <small style="display: block; color: #666; font-size: 12px;">Administrator</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="content">
