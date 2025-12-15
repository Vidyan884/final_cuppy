const { PrismaClient } = require("@prisma/client");
const crypto = require("crypto");
const prisma = new PrismaClient();

// GET ALL TABLES
exports.getAllTables = async (req, res) => {
  try {
    const tables = await prisma.cafeTable.findMany({
      orderBy: { tableNumber: "asc" },
    });

    res.json({
      success: true,
      data: tables,
    });
  } catch (err) {
    console.error("Get tables error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data meja",
    });
  }
};

// GET TABLE BY QR CODE
exports.getTableByQR = async (req, res) => {
  try {
    const { qrCode } = req.params;

    const table = await prisma.cafeTable.findUnique({
      where: { qrCode },
    });

    if (!table) {
      return res.status(404).json({
        success: false,
        message: "Meja tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: table,
    });
  } catch (err) {
    console.error("Get table by QR error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data meja",
    });
  }
};

// GET TABLE BY TABLE NUMBER
exports.getTableByNumber = async (req, res) => {
  try {
    const { tableNumber } = req.params;

    const table = await prisma.cafeTable.findUnique({
      where: { tableNumber },
    });

    if (!table) {
      return res.status(404).json({
        success: false,
        message: "Meja tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: table,
    });
  } catch (err) {
    console.error("Get table error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengambil data meja",
    });
  }
};

// CREATE TABLE
exports.createTable = async (req, res) => {
  try {
    const { tableNumber, capacity } = req.body;

    if (!tableNumber) {
      return res.status(400).json({
        success: false,
        message: "Nomor meja wajib diisi",
      });
    }

    // Generate unique QR code
    const qrCode = `TABLE_${tableNumber}_${crypto.randomBytes(4).toString("hex").toUpperCase()}`;

    const table = await prisma.cafeTable.create({
      data: {
        tableNumber,
        qrCode,
        capacity: capacity || 4,
      },
    });

    res.status(201).json({
      success: true,
      message: "Meja berhasil ditambahkan",
      data: table,
    });
  } catch (err) {
    console.error("Create table error:", err);
    if (err.code === "P2002") {
      return res.status(400).json({
        success: false,
        message: "Nomor meja sudah ada",
      });
    }
    res.status(500).json({
      success: false,
      message: "Gagal menambahkan meja",
    });
  }
};

// UPDATE TABLE STATUS
exports.updateTableStatus = async (req, res) => {
  try {
    const { id } = req.params;
    const { isOccupied } = req.body;

    const table = await prisma.cafeTable.update({
      where: { id: parseInt(id) },
      data: { isOccupied },
    });

    res.json({
      success: true,
      message: `Meja ${table.tableNumber} ${isOccupied ? "terisi" : "kosong"}`,
      data: table,
    });
  } catch (err) {
    console.error("Update table error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal update status meja",
    });
  }
};

// DELETE TABLE
exports.deleteTable = async (req, res) => {
  try {
    const { id } = req.params;

    await prisma.cafeTable.delete({
      where: { id: parseInt(id) },
    });

    res.json({
      success: true,
      message: "Meja berhasil dihapus",
    });
  } catch (err) {
    console.error("Delete table error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal menghapus meja",
    });
  }
};

// SEED TABLES (untuk demo - 50 meja)
exports.seedTables = async (req, res) => {
  try {
    const tables = [];
    for (let i = 1; i <= 50; i++) {
      const tableNumber = i.toString().padStart(2, "0");
      
      // Kapasitas berdasarkan nomor meja
      let capacity;
      if (i <= 10) {
        capacity = 2; // Meja 1-10: 2 orang
      } else if (i <= 30) {
        capacity = 4; // Meja 11-30: 4 orang
      } else if (i <= 40) {
        capacity = 6; // Meja 31-40: 6 orang
      } else {
        capacity = 8; // Meja 41-50: 8 orang (VIP/keluarga)
      }
      
      tables.push({
        tableNumber,
        qrCode: `TABLE_${tableNumber}_${crypto.randomBytes(4).toString("hex").toUpperCase()}`,
        capacity,
      });
    }

    const result = await prisma.cafeTable.createMany({
      data: tables,
      skipDuplicates: true,
    });

    res.json({
      success: true,
      message: `Seed tables berhasil (${result.count} meja ditambahkan, total 50 meja)`,
      data: { count: result.count }
    });
  } catch (err) {
    console.error("Seed tables error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal seed tables",
    });
  }
};
