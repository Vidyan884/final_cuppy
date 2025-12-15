require("dotenv").config();   // <-- WAJIB ADA PALING ATAS

const express = require("express");
const cors = require("cors");
const path = require("path");
const authRoutes = require("./routes/index");

const app = express();

app.use(cors());
app.use(express.json());

// Serve static files dari folder uploads admin
app.use("/uploads", express.static(path.join(__dirname, "../admin/uploads")));

// Serve static files dari folder assets Flutter demo
app.use("/assets", express.static(path.join(__dirname, "../demo/assets")));

app.use("/api/auth", authRoutes);

app.get("/api/test", (req, res) => {
  res.json({ message: "Backend connected successfully!" });
});

const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`Server running on http://localhost:${PORT}`);
});