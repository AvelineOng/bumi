<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Keranjang Belanja</title>
  <link rel="stylesheet" href="style.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <style>
      /* 🌈 Root Variabel Warna */
      :root {
        --primary: #4a90e2;
        --secondary: #6a5acd;
        --danger: #ef4444;
        --light: #f8faff;
        --border: #e5e7eb;
        --text: #1f2937;
        --bg-gradient: linear-gradient(135deg, #e8f0ff, #f9f9ff);
      }

      /* ⚙️ Global Reset */
      * {
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
      }

      body {
        margin: 0;
        padding: 0;
        background: var(--bg-gradient);
        color: var(--text);
        min-height: 100vh;
        display: flex;
        justify-content: center;
      }

      /* ===========================
        🛒 Container Utama
        =========================== */
      .container {
        width: 95%;
        margin-top: 50px;
        margin-left: 20px;
        margin-right: 20px;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(14px);
        border-radius: 16px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
        padding: 30px 40px;
        transition: all 0.3s ease;
      }

      /* ===========================
        🔹 Header
        =========================== */
      .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 3px solid rgba(74, 144, 226, 0.2);
        padding-bottom: 14px;
        margin-bottom: 20px;
      }

      .header h2 {
        font-size: 1.8rem;
        color: var(--primary);
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
      }

      .back-link {
        text-decoration: none;
        color: var(--primary);
        font-weight: 500;
        transition: all 0.2s;
      }

      .back-link:hover {
        color: var(--secondary);
        text-decoration: underline;
      }

      /* ===========================
        📋 Tabel Keranjang
        =========================== */
      table {
        width: 100%;
        border-collapse: collapse;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        background: #fff;
      }

      th {
        background: linear-gradient(135deg, #4a90e2, #6a5acd);
        color: white;
        padding: 14px;
        text-align: center;
        font-weight: 600;
        font-size: 14px;
      }

      td {
        padding: 12px;
        text-align: center;
        border-bottom: 1px solid #f0f3f8;
        font-size: 14px;
      }

      tr:hover td {
        background-color: #f9fbff;
      }

      input[type="number"] {
        width: 65px;
        padding: 6px 8px;
        text-align: center;
        border: 1px solid #d0d5dd;
        border-radius: 8px;
        font-size: 14px;
        transition: 0.2s ease;
      }

      input[type="number"]:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 2px rgba(74,144,226,0.15);
        outline: none;
      }

      /* ===========================
        💰 Total dan Tombol
        =========================== */
      .total {
        text-align: right;
        margin-top: 16px;
        font-size: 1.2rem;
        font-weight: 700;
        color: #2c3e50;
      }

      .btn-group {
        display: flex;
        justify-content: flex-end;
        gap: 14px;
        margin-top: 30px;
      }

      .btn {
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.25s ease;
        font-size: 14px;
        box-shadow: 0 2px 8px rgba(74,144,226,0.25);
      }

      .btn-checkout {
        background: linear-gradient(135deg, #22c55e, #16a34a); /* hijau gradasi */
        color: white;
        box-shadow: 0 2px 8px rgba(34, 197, 94, 0.3);
      }

      .btn:hover {
        transform: translateY(-2px);
      }

      .btn-primary {
        background: linear-gradient(135deg, #4a90e2, #6a5acd);
        color: white;
      }

      .btn-primary:hover {
        background: linear-gradient(135deg, #3b7bd4, #5948c2);
      }

      .btn-danger {
        background: #ef4444;
        color: white;
        box-shadow: 0 2px 8px rgba(239, 68, 68, 0.3);
      }

      .btn-danger:hover {
        background: #dc2626;
      }

      .btn-back {
      text-decoration: none;
      color: var(--primary);
      font-weight: 600;
      transition: 0.25s;
      }

      /* ===========================
        🪶 Empty Cart Message
        =========================== */
      p.empty {
        text-align: center;
        color: #9ca3af;
        font-size: 1.1rem;
        margin: 60px 0;
        letter-spacing: 0.2px;
        animation: fadeIn 0.4s ease;
      }

      /* ===========================
        📱 Responsif
        =========================== */
      @media (max-width: 900px) {
        .container {
          width: 95%;
          padding: 20px;
          margin: 20px auto;
        }

        .header {
          flex-direction: column;
          align-items: flex-start;
          gap: 8px;
        }

        table, th, td {
          font-size: 13px;
        }

        .btn {
          font-size: 13px;
          padding: 8px 12px;
        }
      }

      /* ===========================
        ✨ Animasi Lembut
        =========================== */
      @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-8px); }
        to { opacity: 1; transform: translateY(0); }
      }
      </style>
</head>

<body>
  <div class="container">
    <div class="header">
      <h2>🛍️ Keranjang Belanja</h2>
      <a href="index_kasir.php?page=kasir" class="btn-back">⬅️ Kembali</a>
    </div>

    <div id="cartContainer"></div>

    <div class="btn-group">
      <button class="btn btn-checkout" onclick="checkout()">Checkout</button>
      <button class="btn btn-danger" onclick="clearCart()">Kosongkan</button>
    </div>
  </div>

  <script>
  let cart = JSON.parse(localStorage.getItem('cart')) || [];

  function renderCart() {
    const container = document.getElementById('cartContainer');
    if (cart.length === 0) {
      container.innerHTML = `<p class="empty">Keranjang masih kosong 😢</p>`;
      return;
    }

    let html = `
    <table>
      <tr>
        <th>ID</th>
        <th>Nama Produk</th>
        <th>Harga</th>
        <th>Qty</th>
        <th>Subtotal</th>
        <th>Aksi</th>
      </tr>
  `;


    let total = 0;
    cart.forEach((item, index) => {
  let subtotal = item.harga * item.qty;
  total += subtotal;
  html += `
    <tr>
      <td>${item.id}</td>
      <td>${item.nama}</td>
      <td>Rp${item.harga.toLocaleString()}</td>
      <td><input type="number" min="1" value="${item.qty}" onchange="updateQuantity(${index}, this.value)"></td>
      <td>Rp${subtotal.toLocaleString()}</td>
      <td><button class="btn btn-danger" style="padding:6px 10px;" onclick="removeItem(${index})">Hapus</button></td>
    </tr>
  `;
});

    html += `
      <tr>
        <th colspan="3" style="text-align:right;">Total</th>
        <th colspan="2">Rp${total.toLocaleString()}</th>
      </tr>
      </table>
    `;

    container.innerHTML = html;
  }

  function updateQuantity(index, newQty) {
    newQty = parseInt(newQty);
    if (newQty < 1 || isNaN(newQty)) return;
    cart[index].qty = newQty;
    localStorage.setItem('cart', JSON.stringify(cart));
    renderCart();
  }

  function removeItem(index) {
    Swal.fire({
      title: 'Hapus produk ini?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, hapus',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        cart.splice(index, 1);
        localStorage.setItem('cart', JSON.stringify(cart));
        renderCart();
        Swal.fire('Dihapus!', 'Produk telah dihapus dari keranjang.', 'success');
      }
    });
  }

  function clearCart() {
    Swal.fire({
      title: 'Kosongkan semua keranjang?',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: 'Ya, kosongkan',
      cancelButtonText: 'Batal'
    }).then((result) => {
      if (result.isConfirmed) {
        localStorage.removeItem('cart');
        cart = [];
        renderCart();
        Swal.fire('Keranjang dikosongkan!', '', 'success');
      }
    });
  }

  function checkout() {
  if (cart.length === 0) {
    Swal.fire('Keranjang kosong!', 'Tambahkan produk terlebih dahulu.', 'info');
    return;
  }

  // Simpan dulu data cart ke localStorage (biar halaman 2.2checkout.php bisa ambil)
  localStorage.setItem('cart', JSON.stringify(cart));

  Swal.fire({
    title: 'Lanjut ke Checkout?',
    text: 'Anda akan diarahkan ke halaman pembayaran.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Ya, lanjut',
    cancelButtonText: 'Batal'
  }).then((result) => {
    if (result.isConfirmed) {
      // Redirect ke halaman checkout
      window.location.href = "index_kasir.php?page=checkout";
    }
  });
}


  window.onload = renderCart;
  </script>
</body>
</html>
