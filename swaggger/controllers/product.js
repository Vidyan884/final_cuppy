const { PrismaClient } = require("@prisma/client");
const prisma = new PrismaClient();

// GET ALL PRODUCTS
exports.getAllProducts = async (req, res) => {
  try {
    const { category } = req.query;
    
    const where = { isAvailable: true };
    if (category) {
      where.category = category;
    }

    const products = await prisma.product.findMany({
      where,
      orderBy: { createdAt: "desc" },
    });

    res.json({
      success: true,
      data: products,
    });
  } catch (err) {
    console.error("Get products error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data produk",
    });
  }
};

// GET PRODUCT BY ID
exports.getProductById = async (req, res) => {
  try {
    const { id } = req.params;

    const product = await prisma.product.findUnique({
      where: { id: parseInt(id) },
    });

    if (!product) {
      return res.status(404).json({
        success: false,
        message: "Produk tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: product,
    });
  } catch (err) {
    console.error("Get product error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data produk",
    });
  }
};

// CREATE PRODUCT
exports.createProduct = async (req, res) => {
  try {
    const { name, description, price, image, category, size } = req.body;

    if (!name || !price) {
      return res.status(400).json({
        success: false,
        message: "Nama dan harga wajib diisi",
      });
    }

    const product = await prisma.product.create({
      data: {
        name,
        description,
        price: parseFloat(price),
        image,
        category: category || "coffee",
        size,
      },
    });

    res.status(201).json({
      success: true,
      message: "Produk berhasil ditambahkan",
      data: product,
    });
  } catch (err) {
    console.error("Create product error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal menambahkan produk",
    });
  }
};

// UPDATE PRODUCT
exports.updateProduct = async (req, res) => {
  try {
    const { id } = req.params;
    const { name, description, price, image, category, size, isAvailable } = req.body;

    const product = await prisma.product.update({
      where: { id: parseInt(id) },
      data: {
        name,
        description,
        price: price ? parseFloat(price) : undefined,
        image,
        category,
        size,
        isAvailable,
      },
    });

    res.json({
      success: true,
      message: "Produk berhasil diupdate",
      data: product,
    });
  } catch (err) {
    console.error("Update product error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengupdate produk",
    });
  }
};

// DELETE PRODUCT (soft delete)
exports.deleteProduct = async (req, res) => {
  try {
    const { id } = req.params;

    await prisma.product.update({
      where: { id: parseInt(id) },
      data: { isAvailable: false },
    });

    res.json({
      success: true,
      message: "Produk berhasil dihapus",
    });
  } catch (err) {
    console.error("Delete product error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal menghapus produk",
    });
  }
};

// SEED PRODUCTS (untuk demo)
exports.seedProducts = async (req, res) => {
  try {
    const products = [
      // Coffee
      { name: "Signature Cream Brew", description: "Kopi signature dengan cream khas cafe kami", price: 25000, image: "kopi_1.png", category: "coffee" },
      { name: "Caramel Swirl Latte", description: "Latte dengan swirl caramel yang manis", price: 28000, image: "kopi_2.png", category: "coffee" },
      { name: "Americano", description: "Espresso dengan air panas, rasa kopi yang kuat", price: 20000, image: "kopi_3.png", category: "coffee" },
      { name: "Cappuccino", description: "Espresso dengan steamed milk dan foam", price: 25000, image: "kopi_4.png", category: "coffee" },
      // Non-Coffee
      { name: "Matcha Latte", description: "Green tea matcha dengan susu", price: 27000, image: "non_kopi_1.png", category: "non_coffee" },
      { name: "Chocolate Frappe", description: "Minuman coklat blend dengan es", price: 30000, image: "non_kopi_2.png", category: "non_coffee" },
      { name: "Strawberry Smoothie", description: "Smoothie strawberry segar", price: 28000, image: "non_kopi_3.png", category: "non_coffee" },
      { name: "Thai Tea", description: "Teh Thailand dengan susu", price: 22000, image: "non_kopi_4.png", category: "non_coffee" },
      // Food
      { name: "Blush Bite Croissant", description: "Croissant renyah dengan isian cream", price: 15000, image: "makanan_1.png", category: "food" },
      { name: "Cheese Sandwich", description: "Sandwich dengan keju leleh", price: 25000, image: "makanan_2.png", category: "food" },
      { name: "Chicken Pasta", description: "Pasta dengan potongan ayam", price: 35000, image: "makanan_3.png", category: "food" },
      { name: "French Fries", description: "Kentang goreng crispy", price: 18000, image: "makanan_4.png", category: "food" },
    ];

    await prisma.product.createMany({
      data: products,
      skipDuplicates: true,
    });

    res.json({
      success: true,
      message: "Seed products berhasil",
    });
  } catch (err) {
    console.error("Seed products error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal seed products",
    });
  }
};
