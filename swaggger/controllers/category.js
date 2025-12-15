const { PrismaClient } = require("@prisma/client");
const prisma = new PrismaClient();

// GET ALL CATEGORIES
exports.getAllCategories = async (req, res) => {
  try {
    const categories = await prisma.category.findMany({
      where: { isActive: true },
      orderBy: [{ sortOrder: "asc" }, { name: "asc" }],
      include: {
        _count: {
          select: { products: { where: { isAvailable: true } } },
        },
      },
    });

    const result = categories.map((cat) => ({
      id: cat.id,
      name: cat.name,
      slug: cat.slug,
      icon: cat.icon,
      description: cat.description,
      image: cat.image,
      productCount: cat._count.products,
    }));

    res.json({
      success: true,
      data: result,
    });
  } catch (err) {
    console.error("Get categories error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data kategori",
    });
  }
};

// GET CATEGORY BY ID
exports.getCategoryById = async (req, res) => {
  try {
    const { id } = req.params;

    const category = await prisma.category.findUnique({
      where: { id: parseInt(id) },
      include: {
        _count: {
          select: { products: { where: { isAvailable: true } } },
        },
      },
    });

    if (!category) {
      return res.status(404).json({
        success: false,
        message: "Kategori tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: {
        id: category.id,
        name: category.name,
        slug: category.slug,
        icon: category.icon,
        description: category.description,
        image: category.image,
        productCount: category._count.products,
      },
    });
  } catch (err) {
    console.error("Get category error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data kategori",
    });
  }
};

// GET CATEGORY BY SLUG
exports.getCategoryBySlug = async (req, res) => {
  try {
    const { slug } = req.params;

    const category = await prisma.category.findUnique({
      where: { slug },
      include: {
        _count: {
          select: { products: { where: { isAvailable: true } } },
        },
      },
    });

    if (!category) {
      return res.status(404).json({
        success: false,
        message: "Kategori tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: {
        id: category.id,
        name: category.name,
        slug: category.slug,
        icon: category.icon,
        description: category.description,
        image: category.image,
        productCount: category._count.products,
      },
    });
  } catch (err) {
    console.error("Get category by slug error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data kategori",
    });
  }
};

// SEED CATEGORIES
exports.seedCategories = async (req, res) => {
  try {
    const categories = [
      {
        name: "Coffee",
        slug: "coffee",
        icon: "bx-coffee",
        description: "Berbagai pilihan kopi berkualitas",
        sortOrder: 1,
      },
      {
        name: "Non-Coffee",
        slug: "non_coffee",
        icon: "bx-drink",
        description: "Minuman non-kopi yang menyegarkan",
        sortOrder: 2,
      },
      {
        name: "Food",
        slug: "food",
        icon: "bx-food-menu",
        description: "Makanan lezat pendamping minuman",
        sortOrder: 3,
      },
    ];

    for (const cat of categories) {
      await prisma.category.upsert({
        where: { slug: cat.slug },
        update: cat,
        create: cat,
      });
    }

    res.json({
      success: true,
      message: "Seed categories berhasil",
    });
  } catch (err) {
    console.error("Seed categories error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal seed categories",
    });
  }
};
