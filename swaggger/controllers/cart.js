const { PrismaClient } = require("@prisma/client");
const prisma = new PrismaClient();

// GET CART BY USER ID
exports.getCart = async (req, res) => {
  try {
    const { userId } = req.params;

    let cart = await prisma.cart.findUnique({
      where: { userId: parseInt(userId) },
      include: {
        items: {
          include: {
            product: true,
          },
          orderBy: { createdAt: "desc" },
        },
      },
    });

    // Jika cart belum ada, buat baru
    if (!cart) {
      cart = await prisma.cart.create({
        data: { userId: parseInt(userId) },
        include: {
          items: {
            include: {
              product: true,
            },
          },
        },
      });
    }

    // Hitung subtotal
    let subtotal = 0;
    const itemsWithTotal = cart.items.map((item) => {
      const itemTotal = item.product.price * item.qty;
      subtotal += itemTotal;
      return {
        ...item,
        itemTotal,
      };
    });

    const tax = subtotal * 0.12;
    const total = subtotal + tax;

    res.json({
      success: true,
      data: {
        ...cart,
        items: itemsWithTotal,
        subtotal,
        tax,
        total,
      },
    });
  } catch (err) {
    console.error("Get cart error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil keranjang",
    });
  }
};

// ADD ITEM TO CART
exports.addToCart = async (req, res) => {
  try {
    const { userId, productId, qty, size, addOns, notes } = req.body;

    if (!userId || !productId) {
      return res.status(400).json({
        success: false,
        message: "userId dan productId wajib diisi",
      });
    }

    // Cek produk ada
    const product = await prisma.product.findUnique({
      where: { id: parseInt(productId) },
    });

    if (!product) {
      return res.status(404).json({
        success: false,
        message: "Produk tidak ditemukan",
      });
    }

    // Cari atau buat cart
    let cart = await prisma.cart.findUnique({
      where: { userId: parseInt(userId) },
    });

    if (!cart) {
      cart = await prisma.cart.create({
        data: { userId: parseInt(userId) },
      });
    }

    // Cek apakah item dengan product, size, addOns yang sama sudah ada
    const existingItem = await prisma.cartItem.findFirst({
      where: {
        cartId: cart.id,
        productId: parseInt(productId),
        size: size || null,
        addOns: addOns ? JSON.stringify(addOns) : null,
      },
    });

    let cartItem;
    if (existingItem) {
      // Update qty
      cartItem = await prisma.cartItem.update({
        where: { id: existingItem.id },
        data: { qty: existingItem.qty + (qty || 1) },
        include: { product: true },
      });
    } else {
      // Buat item baru
      cartItem = await prisma.cartItem.create({
        data: {
          cartId: cart.id,
          productId: parseInt(productId),
          qty: qty || 1,
          size,
          addOns: addOns ? JSON.stringify(addOns) : null,
          notes,
        },
        include: { product: true },
      });
    }

    res.status(201).json({
      success: true,
      message: "Berhasil ditambahkan ke keranjang",
      data: cartItem,
    });
  } catch (err) {
    console.error("Add to cart error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal menambahkan ke keranjang",
    });
  }
};

// UPDATE CART ITEM QTY
exports.updateCartItem = async (req, res) => {
  try {
    const { id } = req.params;
    const { qty } = req.body;

    if (qty < 1) {
      // Hapus item jika qty < 1
      await prisma.cartItem.delete({
        where: { id: parseInt(id) },
      });

      return res.json({
        success: true,
        message: "Item dihapus dari keranjang",
      });
    }

    const cartItem = await prisma.cartItem.update({
      where: { id: parseInt(id) },
      data: { qty },
      include: { product: true },
    });

    res.json({
      success: true,
      message: "Keranjang diupdate",
      data: cartItem,
    });
  } catch (err) {
    console.error("Update cart item error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal update keranjang",
    });
  }
};

// REMOVE ITEM FROM CART
exports.removeFromCart = async (req, res) => {
  try {
    const { id } = req.params;

    await prisma.cartItem.delete({
      where: { id: parseInt(id) },
    });

    res.json({
      success: true,
      message: "Item dihapus dari keranjang",
    });
  } catch (err) {
    console.error("Remove from cart error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal menghapus item",
    });
  }
};

// CLEAR CART
exports.clearCart = async (req, res) => {
  try {
    const { userId } = req.params;

    const cart = await prisma.cart.findUnique({
      where: { userId: parseInt(userId) },
    });

    if (cart) {
      await prisma.cartItem.deleteMany({
        where: { cartId: cart.id },
      });
    }

    res.json({
      success: true,
      message: "Keranjang dikosongkan",
    });
  } catch (err) {
    console.error("Clear cart error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengosongkan keranjang",
    });
  }
};
