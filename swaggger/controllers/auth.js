const { PrismaClient } = require("@prisma/client");
const bcrypt = require("bcrypt");
const nodemailer = require("nodemailer");
const prisma = new PrismaClient();
require("dotenv").config();

// ---------------- EMAIL TRANSPORT ---------------- //
const transporter = nodemailer.createTransport({
  host: process.env.EMAIL_HOST,
  port: Number(process.env.EMAIL_PORT) || 587,
  secure: false,
  auth: {
    user: process.env.EMAIL_USER,
    pass: process.env.EMAIL_PASS,
  },
});

transporter
  .verify()
  .then(() => {
    console.log("✅ SMTP transporter siap mengirim email");
  })
  .catch((err) => {
    console.error("❌ Gagal connect ke SMTP. Cek EMAIL_HOST/USER/PASS:", err);
  });

// ---------------- REGISTER ---------------- //
exports.register = async (req, res) => {
  try {
    const { name, email, password } = req.body;

    if (!name || !email || !password) {
      return res.status(400).json({
        success: false,
        message: "Semua field harus diisi",
      });
    }

    const existingUser = await prisma.user.findUnique({ where: { email } });
    if (existingUser) {
      return res.status(400).json({
        success: false,
        message: "Email sudah digunakan",
      });
    }

    const hashedPassword = await bcrypt.hash(password, 10);

    const user = await prisma.user.create({
      data: { name, email, password: hashedPassword },
    });

    res.status(201).json({
      success: true,
      message: "Registrasi berhasil",
      user: { id: user.id, name: user.name, email: user.email },
    });
  } catch (err) {
    console.error("Register error:", err);
    res.status(500).json({
      success: false,
      message: "Terjadi kesalahan server",
    });
  }
};

// ---------------- LOGIN ---------------- //
exports.login = async (req, res) => {
  try {
    const { email, password } = req.body;

    const user = await prisma.user.findUnique({ where: { email } });
    if (!user) {
      return res.status(400).json({
        success: false,
        message: "Email tidak ditemukan",
      });
    }

    const isMatch = await bcrypt.compare(password, user.password);
    if (!isMatch) {
      return res.status(400).json({
        success: false,
        message: "Password salah",
      });
    }

    // update status login
    await prisma.user.update({
      where: { email },
      data: {
        isLoggedIn: true,
        lastLoginAt: new Date(),
      },
    });

    res.json({
      success: true,
      message: "Login berhasil",
      user: { id: user.id, name: user.name, email: user.email },
    });
  } catch (err) {
    console.error("Login error:", err);
    res.status(500).json({
      success: false,
      message: "Terjadi kesalahan server",
    });
  }
};

// ---------------- FORGOT PASSWORD (SEND OTP) ---------------- //
exports.forgotPassword = async (req, res) => {
  try {
    const { email } = req.body;

    if (!email) {
      return res.status(400).json({
        success: false,
        message: "Email wajib diisi",
      });
    }

    const user = await prisma.user.findUnique({ where: { email } });
    if (!user) {
      return res.status(400).json({
        success: false,
        message: "Email tidak ditemukan",
      });
    }

    const otp = Math.floor(1000 + Math.random() * 9000).toString();
    const otpExpires = new Date(Date.now() + 5 * 60 * 1000);

    await prisma.user.update({
      where: { email },
      data: { otp, otpExpires },
    });

    await transporter.sendMail({
      from: `"Cuppy App" <${process.env.EMAIL_USER}>`,
      to: email,
      subject: "Kode OTP Reset Password",
      html: `
        <h2>Kode OTP Anda</h2>
        <p>Gunakan kode berikut untuk reset password:</p>
        <h1>${otp}</h1>
        <p>Kode berlaku selama 5 menit.</p>
      `,
    });

    res.json({
      success: true,
      message: "OTP berhasil dikirim ke email",
    });
  } catch (err) {
    console.error("Forgot password error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal mengirim OTP",
      error: err.message,
    });
  }
};

// ---------------- VERIFY OTP ---------------- //
exports.verifyOtp = async (req, res) => {
  try {
    const { email, otp } = req.body;

    if (!email || !otp) {
      return res.status(400).json({
        success: false,
        message: "Email dan OTP wajib diisi",
      });
    }

    const user = await prisma.user.findUnique({ where: { email } });
    if (!user) {
      return res.status(400).json({
        success: false,
        message: "Email tidak ditemukan",
      });
    }

    if (!user.otp || !user.otpExpires) {
      return res.status(400).json({
        success: false,
        message: "OTP belum dibuat / tidak ditemukan",
      });
    }

    if (user.otp !== otp) {
      return res.status(400).json({
        success: false,
        message: "Kode OTP salah",
      });
    }

    if (new Date() > user.otpExpires) {
      return res.status(400).json({
        success: false,
        message: "Kode OTP sudah kadaluarsa",
      });
    }

    await prisma.user.update({
      where: { email },
      data: { otp: null, otpExpires: null },
    });

    res.json({
      success: true,
      message: "OTP benar, lanjut reset password",
    });
  } catch (err) {
    console.error("Verify OTP error:", err);
    res.status(500).json({
      success: false,
      message: "Terjadi kesalahan server",
    });
  }
};

// ---------------- RESET PASSWORD ---------------- //
exports.resetPassword = async (req, res) => {
  try {
    const { email, newPassword } = req.body;

    if (!email || !newPassword) {
      return res.status(400).json({
        success: false,
        message: "Email dan password baru wajib diisi",
      });
    }

    const hashed = await bcrypt.hash(newPassword, 10);

    await prisma.user.update({
      where: { email },
      data: { password: hashed, otp: null, otpExpires: null },
    });

    res.json({
      success: true,
      message: "Password berhasil direset",
    });
  } catch (err) {
    console.error("Reset password error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal reset password",
    });
  }
};

// ---------------- GET PROFILE ---------------- //
exports.getProfile = async (req, res) => {
  try {
    const { email } = req.query;

    if (!email) {
      return res.status(400).json({
        success: false,
        message: "Email wajib diisi",
      });
    }

    const user = await prisma.user.findUnique({ where: { email } });

    if (!user) {
      return res.status(404).json({
        success: false,
        message: "User tidak ditemukan",
      });
    }

    res.json({
      success: true,
      data: {
        id: user.id,
        name: user.name,
        email: user.email,
      },
    });
  } catch (err) {
    console.error("Get profile error:", err);
    res.status(500).json({
      success: false,
      message: "Terjadi kesalahan server",
    });
  }
};

// ---------------- UPDATE PROFILE ---------------- //
exports.updateProfile = async (req, res) => {
  try {
    const { email, name } = req.body;
    if (!email || !name) {
      return res.status(400).json({
        success: false,
        message: "Email dan name wajib diisi",
      });
    }

    const existingUser = await prisma.user.findUnique({ where: { email } });
    if (!existingUser) {
      return res.status(404).json({
        success: false,
        message: "User tidak ditemukan",
      });
    }

    const user = await prisma.user.update({
      where: { email },
      data: { name },
    });

    res.json({
      success: true,
      message: "Profil berhasil diperbarui",
      user: {
        id: user.id,
        name: user.name,
        email: user.email,
      },
    });
  } catch (err) {
    console.error("Update profile error:", err);
    res.status(500).json({
      success: false,
      message: "Gagal update profil",
    });
  }
};

// ---------------- LOGOUT (UPDATE DATABASE) ---------------- //
exports.logout = async (req, res) => {
  try {
    const { email } = req.body;

    if (!email) {
      return res.status(400).json({
        success: false,
        message: "Email wajib dikirim",
      });
    }

    const user = await prisma.user.findUnique({ where: { email } });
    if (!user) {
      return res.status(404).json({
        success: false,
        message: "User tidak ditemukan",
      });
    }

    await prisma.user.update({
      where: { email },
      data: {
        isLoggedIn: false,
        lastLogoutAt: new Date(),
      },
    });

    return res.json({
      success: true,
      message: "Logout berhasil",
    });
  } catch (err) {
    console.error("Logout error:", err);
    return res.status(500).json({
      success: false,
      message: "Gagal logout",
    });
  }
};