<?php
include 'koneksi.php';

if (!isset($_GET['pembelian_id'])) {
    echo "<h3 style='color:red;'>Pembelian ID tidak ditemukan.</h3>";
    exit;
}

$pembelian_id = mysqli_real_escape_string($koneksi, $_GET['pembelian_id']);

// Ambil data header pembelian
$qPembelian = "
    SELECT p.*, s.nama_supplier
    FROM pembelian p
    LEFT JOIN supplier s ON p.supplier_id = s.supplier_id
    WHERE p.pembelian_id = '$pembelian_id'
";

$resPembelian = mysqli_query($koneksi, $qPembelian);
$dataPembelian = mysqli_fetch_assoc($resPembelian);

// Ambil detail pembelian
$qDetail = "
    SELECT *
    FROM detail_pembelian
    WHERE pembelian_id = '$pembelian_id'
";

$resDetail = mysqli_query($koneksi, $qDetail);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Detail Pengeluaran</title>

<style>
body { font-family:'Segoe UI'; background:#f1f5f9; margin:0; padding:0; }
.container { width:calc(97% - 280px); margin:30px 20px; padding:30px; background:#fff; border-radius:12px; box-shadow:0 3px 10px rgba(0,0,0,0.1); margin-left:290px; }
h2 { font-weight:700; margin-bottom:20px; }
.table-detail, .table-item { width:100%; border-collapse:collapse; margin-top:20px; }
.table-item th { background:#1e3a8a; color:white; }
.table-item th, .table-item td { padding:12px; border-bottom:1px solid #e2e8f0; }
.table-item tr:nth-child(even){ background:#f8fafc; }
.back-link { text-decoration:none; color:#2563eb; font-weight:600; }
</style>

</head>
<body>

<div class="container">

    <a href="index_admin.php?page=tpengeluaran" class="back-link">← Kembali</a>

    <h2>📦 Detail Pengeluaran</h2>

    <table class="table-detail">
        <tr><td><b>Invoice</b></td><td>: <?= $dataPembelian['invoice'] ?></td></tr>
        <tr><td><b>Tanggal</b></td><td>: <?= $dataPembelian['tanggal'] ?></td></tr>
        <tr><td><b>Supplier</b></td><td>: <?= $dataPembelian['nama_supplier'] ?></td></tr>
        <tr><td><b>Metode Pembayaran</b></td><td>: <?= $dataPembelian['metode_pembayaran'] ?></td></tr>
        <tr><td><b>Total</b></td><td>: Rp <?= number_format($dataPembelian['total'], 0, ',', '.') ?></td></tr>
        <tr><td><b>Uang Muka</b></td><td>: Rp <?= number_format($dataPembelian['uang_muka'], 0, ',', '.') ?></td></tr>
        <tr><td><b>Jatuh Tempo</b></td><td>: <?= $dataPembelian['jatuh_tempo'] ?></td></tr>
        <tr><td><b>Status</b></td><td>: <?= $dataPembelian['status'] ?></td></tr>
    </table>

    <h3 style="margin-top:30px;">📄 Item Pembelian</h3>

    <table class="table-item">
        <thead>
            <tr>
                <th>No</th>
                <th>Kategori</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $no = 1;
        while ($item = mysqli_fetch_assoc($resDetail)) {
            echo "
            <tr>
                <td>$no</td>
                <td>{$item['kategori']}</td>
                <td>{$item['nama_barang']}</td>
                <td>{$item['jumlah']}</td>
                <td>Rp " . number_format($item['harga'], 0, ',', '.') . "</td>
                <td>Rp " . number_format($item['subtotal'], 0, ',', '.') . "</td>
            </tr>";
            $no++;
        }
        ?>
        </tbody>
    </table>

</div>

</body>
</html>
