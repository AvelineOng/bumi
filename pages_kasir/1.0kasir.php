<?php
include 'koneksi.php';

// Ambil nama user dari session
$email = $_SESSION['email'] ?? '';
$nama_user = explode('@', $email)[0];

// Simpan produk baru jika form dikirim
if (isset($_POST['simpan_produk'])) {
  $nama_produk = $_POST['nama_produk'];
  $kategori = $_POST['kategori_produk'];
  $harga = $_POST['harga'];
  $stok = $_POST['stok'];

  // Upload Gambar ke database sebagai binary (LONGBLOB)
  $gambar = null;
  if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
    $gambar = addslashes(file_get_contents($_FILES['gambar']['tmp_name']));
  }
  $sql = "INSERT INTO produk (nama_produk, kategori_produk, harga, stok, gambar)
          VALUES ('$nama_produk', '$kategori', '$harga', '$stok', '$gambar')";
  mysqli_query($koneksi, $sql);
  }
  
  // Ambil daftar pelanggan dari database
  
$query_customer = "SELECT id_customer, name FROM customers ORDER BY name ASC";
$result_customer = mysqli_query($koneksi, $query_customer);

?>

<!-- <head> -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Point Of Sales -->
<main class="main">
  <div class="header">
    <h2>Point of Sale (POS)</h2>
    <div class="header-right">
      <div class="search">🔎 Cari jasa / produk...</div>
      <div class="small">Hi, <?= $nama_user ?></div>
    </div>
  </div>

  <!-- Bagian Jasa & Produk -->
  <section class="card">
    <h2>Daftar Produk 
      
      <a href="index_kasir.php?page=keranjang" class="btn" style="margin-left: 20px; font-size: 16px; padding: 8px 16px;">🛒 Keranjang</a> 
      <a href="index_kasir.php?page=form_piutang" class="btn" style="margin-left: 20px; font-size: 16px; padding: 8px 16px;"> 🧾 Piutang</a>
    </h2>
        
        <?php
        // Ambil semua data produk dari database
        $query = "SELECT * FROM produk ORDER BY id_produk DESC";
        $result = mysqli_query($koneksi, $query);
        ?>

        <div class="grid-2 list-item">
          <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="item-card">
              <!-- Gambar dari database -->
              <img src="data:image/jpeg;base64,<?= base64_encode($row['gambar']) ?>" 
                  alt="<?= htmlspecialchars($row['nama_produk']) ?>" 
                  style="width:80px;height:80px;object-fit:cover;border-radius:8px;">
              
              <!-- Nama produk -->
              <div style="margin-top:8px;font-weight:bold;">
                <?= htmlspecialchars($row['nama_produk']) ?>
              </div>

              <!-- Kategori -->
              <div>Id : <?= htmlspecialchars($row['id_produk']) ?></div>

              <!-- Kategori -->
              <div>Kategori: <?= htmlspecialchars($row['kategori_produk']) ?></div>
              
              <!-- Stok -->
              <div>Stok: <?= htmlspecialchars($row['stok']) ?></div>
              
              <!-- Harga -->
              <div style="margin:8px 0;">
                Rp<?= number_format($row['harga'], 0, ',', '.') ?>
              </div>
              
              <button class="btn" 
              onclick="addItem(<?= $row['id_produk'] ?>, '<?= addslashes($row['nama_produk']) ?>', <?= $row['harga'] ?>)">
              Tambah ke Keranjang
              </button>

            </div>
          <?php endwhile; ?>
        </div>
  </section>

</main>

<!-- ================= SCRIPT ================= -->
<script>
//Add Product Modal
function showAddProductModal() {
  document.getElementById('addProductModal').style.display = 'flex';
}
function closeAddProductModal() {
  document.getElementById('addProductModal').style.display = 'none';
}

//  KERANJANG 
let cart = JSON.parse(localStorage.getItem('cart')) || [];

function addItem(id, nama, harga) {
  // Pastikan tipe data benar
  id = Number(id);
  harga = Number(harga);
  
  let item = cart.find(i => i.id === id);
  
  if (item) {
    item.qty++;
  } else {
    cart.push({ id, nama, harga, qty: 1 });
  }

  localStorage.setItem('cart', JSON.stringify(cart));

  Swal.fire({
    title: 'Berhasil!',
    text: nama + ' telah ditambahkan ke keranjang!',
    icon: 'success',
    confirmButtonText: 'Lihat Keranjang',
    showCancelButton: true,
    cancelButtonText: 'Lanjut Belanja'
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = "index_kasir.php?page=keranjang";
    }
  });
}

</script>

<style>
/* 🌟 GLOBAL STYLE RESET */
* {
  box-sizing: border-box;
  margin: 0;
  padding: 0;
  font-family: 'Poppins', sans-serif;
}

body {
  background: linear-gradient(135deg, #f0f4ff, #f8f9fb);
  color: #333;
}

/* ===========================
   🔹 LAYOUT STRUKTUR UTAMA
   =========================== */
.main {
  padding: 30px;
  min-height: 100vh;
}

.header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 25px;
  background: linear-gradient(135deg, #4a90e2, #6a5acd);
  color: white;
  padding: 18px 24px;
  border-radius: 14px;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15);
}

.header h2 {
  font-size: 1.6rem;
  letter-spacing: 0.5px;
}

.header-right {
  display: flex;
  gap: 16px;
  align-items: center;
}

.search {
  background: white;
  border-radius: 12px;
  padding: 8px 14px;
  color: #555;
  box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
  cursor: text;
}

.small {
  font-size: 14px;
  font-weight: 500;
}

/* ===========================
   🔹 KARTU / CARD UMUM
   =========================== */
.card {
  background: white;
  border-radius: 16px;
  padding: 22px;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
  margin-bottom: 24px;
  transition: all 0.25s ease;
}

.card:hover {
  transform: translateY(-3px);
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
}

/* ===========================
   🔹 GRID PRODUK
   =========================== */
.grid-2 {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
  gap: 20px;
  margin-top: 15px;
}

.item-card {
  background: #ffffff;
  border-radius: 14px;
  padding: 16px;
  text-align: center;
  border: 1px solid #eef2f6;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  transition: all 0.25s ease;
  position: relative;
}

.item-card:hover {
  border-color: #4a90e2;
  box-shadow: 0 6px 14px rgba(74,144,226,0.2);
  transform: translateY(-4px);
}

.item-card img {
  width: 90px;
  height: 90px;
  object-fit: cover;
  border-radius: 10px;
  margin-bottom: 10px;
}

.item-card div {
  margin-bottom: 4px;
}

.item-card .price {
  font-weight: 600;
  font-size: 15px;
  color: #2c7efb;
}

/* ===========================
   🔹 BUTTONS
   =========================== */
.btn,
.btn-secondary {
  border: none;
  padding: 9px 16px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  font-size: 14px;
  transition: all 0.25s ease;
}

.btn {
  background: linear-gradient(135deg, #4a90e2, #6a5acd);
  color: white;
  box-shadow: 0 2px 8px rgba(74,144,226,0.3);
}

.btn:hover {
  background: linear-gradient(135deg, #3d7cd8, #5748c3);
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(74,144,226,0.4);
}

.btn-secondary {
  background: #f1f3f6;
  color: #333;
}

.btn-secondary:hover {
  background: #e0e2e7;
  transform: translateY(-2px);
}

/* ===========================
   🔹 MODAL
   =========================== */
.modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: none;
  justify-content: center;
  align-items: center;
  background: rgba(20, 25, 30, 0.5);
  z-index: 999;
}

.modal-content {
  width: 480px;
  background: #fff;
  border-radius: 16px;
  padding: 26px;
  box-shadow: 0 8px 30px rgba(0,0,0,0.2);
  animation: fadeIn 0.3s ease;
}

.modal-content h3 {
  text-align: center;
  margin-bottom: 14px;
  font-size: 20px;
  color: #2f3e70;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  margin-top: 14px;
  gap: 12px;
}

.input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  margin-top: 6px;
  margin-bottom: 12px;
  font-size: 14px;
  transition: border 0.2s ease;
}

.input:focus {
  border-color: #4a90e2;
  outline: none;
  box-shadow: 0 0 0 2px rgba(74,144,226,0.15);
}

/* ===========================
   🔹 TABLE
   =========================== */
.table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 16px;
  font-size: 14px;
}

.table th, .table td {
  padding: 10px 12px;
  border-bottom: 1px solid #eef2f6;
}

.table th {
  background: #f7f9fc;
  font-weight: 600;
}

/* ===========================
   🔹 RESPONSIVE
   =========================== */
@media (max-width: 768px) {
  .header {
    flex-direction: column;
    text-align: center;
    gap: 10px;
  }

  .card {
    padding: 18px;
  }

  .grid-2 {
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  }

  .modal-content {
    width: 92%;
  }
}

/* ===========================
   ✨ ANIMASI HALUS
   =========================== */
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(-10px); }
  to { opacity: 1; transform: translateY(0); }
}

a[href*="keranjang"],
a[href*="piutang"] {
  text-decoration: none !important;
  color: white !important;
}

</style>

