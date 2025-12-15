<?php
require_once 'config/database.php';
require_once 'config/auth.php';
requireLogin();

$pageTitle = 'Kelola Produk';
$currentPage = 'products';

$message = '';
$messageType = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = floatval($_POST['price'] ?? 0);
        $categoryId = !empty($_POST['categoryId']) ? intval($_POST['categoryId']) : null;
        $categorySlug = $_POST['categorySlug'] ?? '';
        $sizes = trim($_POST['sizes'] ?? '');
        $isAvailable = isset($_POST['isAvailable']) ? 1 : 0;
        $isFeatured = isset($_POST['isFeatured']) ? 1 : 0;

        // Handle image upload
        $image = $_POST['current_image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/';
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (in_array($ext, $allowed)) {
                $filename = uniqid('product_') . '.' . $ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                    $image = $filename;
                }
            }
        }

        if (empty($name) || $price <= 0) {
            $message = 'Nama dan harga wajib diisi';
            $messageType = 'danger';
        } else {
            $slug = strtolower(str_replace(' ', '-', $name));
            
            if ($action === 'add') {
                $stmt = $conn->prepare("INSERT INTO product (name, slug, description, price, image, categoryId, category, sizes, isAvailable, isFeatured, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->bind_param("sssdsissii", $name, $slug, $description, $price, $image, $categoryId, $categorySlug, $sizes, $isAvailable, $isFeatured);
                
                if ($stmt->execute()) {
                    $message = 'Produk berhasil ditambahkan';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal menambahkan produk: ' . $conn->error;
                    $messageType = 'danger';
                }
            } else {
                $stmt = $conn->prepare("UPDATE product SET name=?, slug=?, description=?, price=?, image=?, categoryId=?, category=?, sizes=?, isAvailable=?, isFeatured=?, updatedAt=NOW() WHERE id=?");
                $stmt->bind_param("sssdsissiii", $name, $slug, $description, $price, $image, $categoryId, $categorySlug, $sizes, $isAvailable, $isFeatured, $id);
                
                if ($stmt->execute()) {
                    $message = 'Produk berhasil diupdate';
                    $messageType = 'success';
                } else {
                    $message = 'Gagal mengupdate produk';
                    $messageType = 'danger';
                }
            }
            $stmt->close();
        }
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE product SET isAvailable = 0 WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = 'Produk berhasil dihapus';
            $messageType = 'success';
        }
        $stmt->close();
    }
}

// Get categories for dropdown
$categoriesResult = $conn->query("SELECT * FROM category WHERE isActive = 1 ORDER BY sortOrder ASC");
$categories = [];
while ($cat = $categoriesResult->fetch_assoc()) {
    $categories[] = $cat;
}

// Get products with filters
$categoryFilter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$showAll = isset($_GET['all']);

$sql = "SELECT p.*, c.name as categoryName 
        FROM product p 
        LEFT JOIN category c ON p.categoryId = c.id 
        WHERE 1=1";

if (!$showAll) {
    $sql .= " AND p.isAvailable = 1";
}
if ($categoryFilter) {
    $sql .= " AND (p.categoryId = " . intval($categoryFilter) . " OR p.category = '" . $conn->real_escape_string($categoryFilter) . "')";
}
if ($search) {
    $sql .= " AND p.name LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$sql .= " ORDER BY p.createdAt DESC";

$products = $conn->query($sql);

// Get product for edit
$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editResult = $conn->query("SELECT * FROM product WHERE id = $editId");
    $editProduct = $editResult->fetch_assoc();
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
<div class="modal-overlay" id="productModal" <?= (isset($_GET['action']) && $_GET['action'] === 'add') || $editProduct ? 'style="display:flex;"' : '' ?>>
    <div class="modal" style="max-width: 600px;">
        <div class="modal-header">
            <h3><?= $editProduct ? 'Edit Produk' : 'Tambah Produk Baru' ?></h3>
            <button class="modal-close" onclick="closeModal('productModal'); window.location='products.php';">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <div class="modal-body">
                <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
                <?php if ($editProduct): ?>
                    <input type="hidden" name="id" value="<?= $editProduct['id'] ?>">
                    <input type="hidden" name="current_image" value="<?= htmlspecialchars($editProduct['image'] ?? '') ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Nama Produk *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="categoryId" class="form-control" onchange="updateCategorySlug(this)">
                            <option value="">Pilih Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" 
                                        data-slug="<?= $cat['slug'] ?>"
                                        <?= ($editProduct['categoryId'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="categorySlug" id="categorySlugInput" 
                               value="<?= htmlspecialchars($editProduct['category'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Harga (Rp) *</label>
                        <input type="number" name="price" class="form-control" required min="0"
                               value="<?= $editProduct['price'] ?? '' ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Ukuran (pisahkan dengan koma)</label>
                    <input type="text" name="sizes" class="form-control" placeholder="S,M,L"
                           value="<?= htmlspecialchars($editProduct['sizes'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Gambar</label>
                    <input type="file" name="image" class="form-control" accept="image/*"
                           onchange="previewImage(this, 'imagePreview')">
                    <?php 
                    $currentImage = $editProduct['image'] ?? '';
                    $imageUrl = getProductImageUrl($currentImage);
                    ?>
                    <?php if ($currentImage): ?>
                        <img id="imagePreview" src="<?= $imageUrl ?>" class="image-preview">
                    <?php else: ?>
                        <img id="imagePreview" class="image-preview" style="display: none;">
                    <?php endif; ?>
                </div>

                <div style="display: flex; gap: 24px;">
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="isAvailable" 
                                   <?= ($editProduct['isAvailable'] ?? 1) ? 'checked' : '' ?>>
                            Tersedia
                        </label>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="isFeatured" 
                                   <?= ($editProduct['isFeatured'] ?? 0) ? 'checked' : '' ?>>
                            Tampilkan di Terlaris
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn" onclick="closeModal('productModal'); window.location='products.php';">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class='bx bx-save'></i> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class='bx bx-coffee'></i> Daftar Produk</h2>
        <button onclick="openModal('productModal')" class="btn btn-primary">
            <i class='bx bx-plus'></i> Tambah Produk
        </button>
    </div>
    <div class="card-body">
        <!-- Filter & Search -->
        <form method="GET" class="search-box">
            <input type="text" name="search" placeholder="Cari produk..." 
                   value="<?= htmlspecialchars($search) ?>">
            <select name="category">
                <option value="">Semua Kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label style="display: flex; align-items: center; gap: 6px;">
                <input type="checkbox" name="all" <?= $showAll ? 'checked' : '' ?>> Tampilkan semua
            </label>
            <button type="submit" class="btn btn-primary">
                <i class='bx bx-search'></i> Cari
            </button>
        </form>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($product = $products->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php $imgUrl = getProductImageUrl($product['image']); ?>
                            <?php if ($product['image']): ?>
                                <img src="<?= $imgUrl ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                            <?php else: ?>
                                <div class="product-img"><i class='bx bx-image'></i></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($product['name']) ?></strong>
                            <?php if ($product['isFeatured']): ?>
                                <span class="badge badge-warning" style="margin-left: 6px;">
                                    <i class='bx bx-star'></i> Terlaris
                                </span>
                            <?php endif; ?>
                            <?php if ($product['description']): ?>
                                <br><small style="color: #666;"><?= htmlspecialchars(substr($product['description'], 0, 60)) ?>...</small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-primary">
                                <?= htmlspecialchars($product['categoryName'] ?? getCategoryName($product['category'])) ?>
                            </span>
                        </td>
                        <td><?= formatRupiah($product['price']) ?></td>
                        <td>
                            <?php if ($product['isAvailable']): ?>
                                <span class="badge badge-success"><span class="status-dot available"></span>Tersedia</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><span class="status-dot unavailable"></span>Tidak Tersedia</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="?edit=<?= $product['id'] ?>" class="btn btn-warning btn-sm">
                                    <i class='bx bx-edit'></i>
                                </a>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Hapus produk ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $product['id'] ?>">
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
function updateCategorySlug(select) {
    const option = select.options[select.selectedIndex];
    document.getElementById('categorySlugInput').value = option.dataset.slug || '';
}

function previewImage(input, previewId) {
    const preview = document.getElementById(previewId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/footer.php'; ?>
