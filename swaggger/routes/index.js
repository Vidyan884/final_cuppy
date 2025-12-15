const express = require("express");
const {
  register,
  login,
  forgotPassword,
  verifyOtp,
  resetPassword,
  getProfile,
  updateProfile,
  logout,
} = require("../controllers/auth");

const {
  getAllProducts,
  getProductById,
  createProduct,
  updateProduct,
  deleteProduct,
  seedProducts,
} = require("../controllers/product");

const {
  getAllCategories,
  getCategoryById,
  getCategoryBySlug,
  seedCategories,
} = require("../controllers/category");

const {
  getAllTables,
  getTableByQR,
  getTableByNumber,
  createTable,
  updateTableStatus,
  deleteTable,
  seedTables,
} = require("../controllers/table");

const {
  getCart,
  addToCart,
  updateCartItem,
  removeFromCart,
  clearCart,
} = require("../controllers/cart");

const {
  createOrder,
  getOrdersByUser,
  getOrderById,
  getOrderByNumber,
  updateOrderStatus,
  getAllOrders,
  getActiveOrders,
} = require("../controllers/order");

const router = express.Router();

// ===== AUTH =====
router.post("/register", register);
router.post("/login", login);
router.post("/forgot-password", forgotPassword);
router.post("/verify-otp", verifyOtp);
router.post("/reset-password", resetPassword);
router.get("/profile", getProfile);
router.put("/profile", updateProfile);
router.post("/logout", logout);

// ===== CATEGORIES =====
router.get("/categories", getAllCategories);
router.get("/categories/:id", getCategoryById);
router.get("/categories/slug/:slug", getCategoryBySlug);
router.post("/categories/seed", seedCategories);

// ===== PRODUCTS =====
router.get("/products", getAllProducts);
router.get("/products/:id", getProductById);
router.post("/products", createProduct);
router.put("/products/:id", updateProduct);
router.delete("/products/:id", deleteProduct);
router.post("/products/seed", seedProducts);

// ===== TABLES =====
router.get("/tables", getAllTables);
router.get("/tables/qr/:qrCode", getTableByQR);
router.get("/tables/number/:tableNumber", getTableByNumber);
router.post("/tables", createTable);
router.put("/tables/:id", updateTableStatus);
router.delete("/tables/:id", deleteTable);
router.post("/tables/seed", seedTables);

// ===== CART =====
router.get("/cart/:userId", getCart);
router.post("/cart", addToCart);
router.put("/cart/item/:id", updateCartItem);
router.delete("/cart/item/:id", removeFromCart);
router.delete("/cart/:userId", clearCart);

// ===== ORDERS =====
router.post("/orders", createOrder);
router.get("/orders/user/:userId", getOrdersByUser);
router.get("/orders/active", getActiveOrders);
router.get("/orders/all", getAllOrders);
router.get("/orders/:id", getOrderById);
router.get("/orders/number/:orderNumber", getOrderByNumber);
router.put("/orders/:id/status", updateOrderStatus);

module.exports = router;