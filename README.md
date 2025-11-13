# Nimonspedia - Tugas Besar IF3110

## Informasi Umum
- **Kode Mata Kuliah**: IF3110
- **Nama Mata Kuliah**: Pengembangan Aplikasi Berbasis Web
- **Nama Aplikasi**: Nimonspedia
- **Tahun Akademik**: 2025/2026

## Deskripsi aplikasi web
Nimonspedia adalah platform e-commerce berbasis web yang dirancang khusus untuk komunitas Nimons. Platform ini memungkinkan pengguna untuk berperan sebagai Buyer (pembeli) atau Seller (penjual) dalam ekosistem marketplace yang lengkap.

## Fitur Utama:

### Untuk Buyer:

- Autentikasi dan manajemen profil pengguna
- Pencarian dan filtering produk berdasarkan kategori dan harga
- Shopping cart dengan persistensi data
- Sistem checkout dan manajemen balance
- Order history dengan tracking status pengiriman
- Top-up balance untuk melakukan pembelian

### Untuk Seller:

- Dashboard toko dengan statistik penjualan
- Manajemen produk (CRUD operations)
- Order management dengan sistem approval
- Tracking pengiriman dan konfirmasi penerimaan
- Rich text editor untuk deskripsi produk dan toko

## Teknologi yang Digunakan:

- Frontend: HTML5, CSS3, JavaScript (Vanilla)
- Backend: PHP (Native, tanpa framework)
- Database: PostgreSQL
- Containerization: Docker & Docker Compose
- Rich Text Editor: Quill.js

## Arsitektur Sistem

### Pattern: MVC + Middleware
```
Client (Browser)
    ↓
Router (web_routes.php / api_routes.php)
    ↓
Middleware (Auth, Cors, Role, Validation)
    ↓
Controller (UserController, ProductController, etc.)
    ↓
Model (User, Product, Order, etc.)
    ↓
Database (PostgreSQL)
```

### Struktur Direktori
```
app/
├── controllers/    # Business logic
├── models/         # Data access layer
├── views/          # UI templates
├── core/           # Core components (Router, Database, etc.)
├── middleware/     # Authentication & Authorization
└── config/         # Configuration files
```

## Daftar requirement

### Software Requirements:
- Docker Desktop (versi 20.10 atau lebih baru)
- Docker Compose (versi 2.0 atau lebih baru)
- Web Browser modern (Chrome, Firefox, Safari, atau Edge)
- Git (untuk clone repository)

### System Requirements:
- RAM minimal 4GB (8GB direkomendasikan)
- Storage minimal 2GB free space
- Port 8080 dan 5432 harus tersedia (tidak digunakan aplikasi lain)

### Optional:
- PostgreSQL Client (untuk debugging database)
- Postman/Insomnia (untuk testing API)

## Langkah-langkah Menjalankan

1. **Clone repository**
   ```bash
   git clone https://github.com/Labpro-22/milestone-1-tugas-besar-if-3110-web-based-development-k03-10
   cd milestone-1-tugas-besar-if-3110-web-based-development-k03-10
   ```
   
2. **Jalankan Server dengan Docker (local run)**
   Pastikan docker sudah terinstall dan berjalan di sistem Anda.
   ```bash
   docker-compose up -d
   ```
   
4. **Akses Aplikasi**
   - **Local (Server on Docker)**: http://localhost:8080
   - **Deployed (Cloud)**: https://nazeeh.raihaan.jovandra.cloud
     
5. **Database Configuration**
   - Host: `db`
   - Port: `5432`
   - Database: `tokped_db`
   - User: `tokped_user`
   - Password: `tokped_password123`
     
6. **Stopping the Application**
   ```bash
   docker-compose down
   ```

## Tangkapan layar tampilan aplikasi

### 1. Halaman Login
![Halaman Login](doc/screenshot_app/login.png)
*Tampilan halaman login untuk Buyer dan Seller*

---

### 2. Halaman Register
![Halaman Register](doc/screenshot_app/register.png)
*Form registrasi dengan pilihan role (Buyer/Seller)*

![Halaman Register Toko](doc/screenshot_app/register_store.png)
*Form tambahan untuk Seller (nama toko, deskripsi toko)*

---

### 3. Halaman Product Discovery (Home Buyer)
![Home Page](doc/screenshot_app/home.png)

![Product Discovery](doc/screenshot_app/shop.png)
*Katalog produk dengan fitur search, serta pagination. Menampilkan foto produk, nama, kategori, harga, dan nama toko*

---

### 4. Halaman Detail Produk
![Detail Produk](doc/screenshot_app/product_detail.png)
*Informasi lengkap produk dengan rich informasi stok, kategori, harga, dan quantity selector.*

---

### 5. Halaman Detail Toko
![Detail Toko](doc/screenshot_app/store_info.png)
*Halaman public yang menampilkan profil toko (logo, nama, deskripsi)*

---

### 6. Halaman Shopping Cart
![Shopping Cart](doc/screenshot_app/cart.png)
*Keranjang belanja dengan grouping items per toko, quantity selector (+/-), subtotal per item, total per toko, grand total, dan tombol checkout. Cart data persisten di database*

---

### 7. Halaman Checkout
![Checkout](doc/screenshot_app/checkout.png)
*Proses checkout dengan ringkasan order (grouped by toko), info alamat pengiriman (editable), validasi balance*

---

### 8. Halaman Order History (Buyer)
![Order History](doc/screenshot_app/orders_history.png)
*Riwayat pembelian dengan filter per status, detail order, tracking status, dan info refund untuk order yang ditolak*

---

### 9. Halaman Profile Buyer
![Profile Buyer](doc/screenshot_app/profil1.png)
*Manajemen profil buyer: edit nama, alamat (email readonly), top-up balance via modal*

![Edit Profile](doc/screenshot_app/profil2_edit-info.png)
*Form edit profil*

---

### 10. Halaman Dashboard Seller
![Dashboard Seller](doc/screenshot_app/dashboard_seller.png)
*Overview toko dengan quick stats (Total Produk, Pending Orders, Stok Menipis, Total Pendapatan), informasi toko (nama, deskripsi, dan logo editable), dan quick action buttons ke Product Management, Order Management, dan Add Product*

---

### 11. Halaman Product Management (Seller)
![Product Management](doc/screenshot_app/manajemen_produk.png)
*Daftar semua produk dengan tabel (thumbnail, nama, kategori, harga, stok, status), search bar (debounce), filter kategori, sort (nama/harga/stok), dan tombol Edit/Delete per produk*

---

### 12. Halaman Order Management (Seller)
![Order Management](doc/screenshot_app/manajemen_order.png)
*Manajemen order dengan filter/tab per status, tabel order (Order ID, tanggal, buyer, produk, total, status badge), tombol Approve/Reject untuk waiting_approval, set delivery_time untuk approved, search by Order ID atau nama buyer, dan pagination*

---

## Kontributor

| NIM | Nama | GitHub |
|-----|------|--------|
| 13523124 | Muhammad Raihan Perdana | [github.com/fliegenhaan](https://github.com/fliegenhaan) |
| 13523141 | Jovandra Orniel P S | [github.com/jovan196](https://github.com/jovan196) |
| 13523144 | Muhammad Nazih Najmudin | [github.com/nazihnajmudin](https://github.com/nazihnajmudin) |

## Catatan Penting
- Aplikasi ini dikembangkan mengikuti spesifikasi Tugas Besar IF3110 Milestone 1
- Semua kode ditulis tanpa menggunakan framework CSS/JS (vanilla)
- Mengimplementasikan best practices untuk keamanan web
- Responsive design untuk desktop dan mobile
- Support untuk semua fitur wajib sesuai spesifikasi
## Troubleshooting
Jika mengalami masalah saat menjalankan:
1. Pastikan Docker berjalan dengan baik
2. Check port 8080 tidak digunakan aplikasi lain
3. Pastikan semua service berjalan: `docker-compose ps`
4. Check logs: `docker-compose logs php` atau `docker-compose logs db`
