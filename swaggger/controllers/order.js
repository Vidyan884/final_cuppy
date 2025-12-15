const { PrismaClient } = require("@prisma/client");
const prisma = new PrismaClient();

// Generate order number
function generateOrderNumber() {
  const date = new Date();
  const dateStr = date.toISOString().slice(0, 10).replace(/-/g, "");
  const random = Math.floor(1000 + Math.random() * 9000);
  return `ORD-${dateStr}-${random}`;
}

// CREATE ORDER
exports.createOrder = async (req, res) => {
  try {
    const { userId, tableId, orderType, notes } = req.body;

    if (!userId || !orderType) {
      return res.status(400).json({
        success: false,
        message: "userId dan orderType wajib diisi",
      });
    }

    if (orderType === "dine_in" && !tableId) {
      return res.status(400).json({
        success: false,
        message: "tableId wajib untuk dine-in",
      });
    }

    // Ambil cart user
    const cart = await prisma.cart.findUnique({
      where: { userId: parseInt(userId) },
      include: {
        items: {
          include: { product: true },
        },
      },
    });

    if (!cart || cart.items.length === 0) {
      return res.status(400).json({
        success: false,
        message: "Keranjang kosong",
      });
    }

    // Hitung total
    let subtotal = 0;
    const orderItems = cart.items.map((item) => {
      const itemTotal = item.product.price * item.qty;
      subtotal += itemTotal;
      return {
        productId: item.productId,
        qty: item.qty,
        size: item.size,
        addOns: item.addOns,
        price: item.product.price,
        total: itemTotal,
        notes: item.notes,
      };
    });

    const tax = subtotal * 0.12;
    const total = subtotal + tax;

    // Buat order
    const order = await prisma.order.create({
      data: {
        orderNumber: generateOrderNumber(),
        userId: parseInt(userId),
        tableId: tableId ? parseInt(tableId) : null,
        orderType,
        subtotal,
        tax,
        total,
        notes,
        items: {
          create: orderItems,
        },
      },
      include: {
        items: {
          include: { product: true },
        },
        table: true,
        user: {
          select: { id: true, name: true, email: true },
        },
      },
    });

    // Update table status jika dine-in
    if (orderType === "dine_in" && tableId) {
      await prisma.cafeTable.update({
        where: { id: parseInt(tableId) },
        data: { isOccupied: true },
      });
    }

    // Kosongkan cart
    await prisma.cartItem.deleteMany({
      where: { cartId: cart.id },
    });

    res.status(201).json({
      success: true,
      message: "Pesanan berhasil dibuat",
      data: order,
    });
  } catch (err) {
    console.error("Create order error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal membuat pesanan",
    });
  }
};

// GET ORDERS BY USER
exports.getOrdersByUser = async (req, res) => {
  try {
    const { userId } = req.params;

    const orders = await prisma.order.findMany({
      where: { userId: parseInt(userId) },
      include: {
        items: {
          include: { product: true },
        },
        table: true,
      },
      orderBy: { createdAt: "desc" },
    });

    res.json({
      success: true,
      data: orders,
    });
  } catch (err) {
    console.error("Get orders error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil pesanan",
    });
  }
};

// GET ORDER BY ID
exports.getOrderById = async (req, res) => {
  try {
    const { id } = req.params;

    const order = await prisma.order.findUnique({
      where: { id: parseInt(id) },
      include: {
        items: {
          include: { product: true },
        },
        table: true,
        user: {
          select: { id: true, name: true, email: true },
        },
      },
    });

    if (!order) {
      return res.status(404).json({
        success: false,
        message: "Pesanan tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: order,
    });
  } catch (err) {
    console.error("Get order error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil pesanan",
    });
  }
};

// GET ORDER BY ORDER NUMBER
exports.getOrderByNumber = async (req, res) => {
  try {
    const { orderNumber } = req.params;

    const order = await prisma.order.findUnique({
      where: { orderNumber },
      include: {
        items: {
          include: { product: true },
        },
        table: true,
        user: {
          select: { id: true, name: true, email: true },
        },
      },
    });

    if (!order) {
      return res.status(404).json({
        success: false,
        message: "Pesanan tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: order,
    });
  } catch (err) {
    console.error("Get order error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil pesanan",
    });
  }
};

// UPDATE ORDER STATUS
exports.updateOrderStatus = async (req, res) => {
  try {
    const { id } = req.params;
    const { status } = req.body;

    const validStatuses = ["pending", "preparing", "ready", "completed", "cancelled"];
    if (!validStatuses.includes(status)) {
      return res.status(400).json({
        success: false,
        message: "Status tidak valid",
      });
    }

    const order = await prisma.order.update({
      where: { id: parseInt(id) },
      data: { status },
      include: {
        table: true,
      },
    });

    // Jika completed atau cancelled, bebaskan meja
    if ((status === "completed" || status === "cancelled") && order.tableId) {
      await prisma.cafeTable.update({
        where: { id: order.tableId },
        data: { isOccupied: false },
      });
    }

    res.json({
      success: true,
      message: `Status pesanan diubah ke ${status}`,
      data: order,
    });
  } catch (err) {
    console.error("Update order status error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal update status pesanan",
    });
  }
};

// GET ALL ORDERS (for admin/staff)
exports.getAllOrders = async (req, res) => {
  try {
    const { status } = req.query;

    const where = {};
    if (status) {
      where.status = status;
    }

    const orders = await prisma.order.findMany({
      where,
      include: {
        items: {
          include: { product: true },
        },
        table: true,
        user: {
          select: { id: true, name: true, email: true },
        },
      },
      orderBy: { createdAt: "desc" },
    });

    res.json({
      success: true,
      data: orders,
    });
  } catch (err) {
    console.error("Get all orders error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil pesanan",
    });
  }
};

// GET ACTIVE ORDERS (pending, preparing, ready)
exports.getActiveOrders = async (req, res) => {
  try {
    const orders = await prisma.order.findMany({
      where: {
        status: {
          in: ["pending", "preparing", "ready"],
        },
      },
      include: {
        items: {
          include: { product: true },
        },
        table: true,
        user: {
          select: { id: true, name: true, email: true },
        },
      },
      orderBy: { createdAt: "asc" },
    });

    res.json({
      success: true,
      data: orders,
    });
  } catch (err) {
    console.error("Get active orders error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil pesanan aktif",
    });
  }
};
