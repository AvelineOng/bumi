<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f1f5f9;
        }

        .container {
            width: calc(100% - 325px);
            margin-left: 30px;
            margin-top: 40px;
            margin-right: 20px;
            padding: 30px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-left: 290px;
            margin-bottom: 50px;
        }

        h2, h3, h4 {
            margin: 5px 0;
            color: #1e293b;
        }


        /* TABLE STYLING */
        table { 
            width: 100%; 
            border-collapse: collapse; 
            border-radius: 10px; 
            overflow: hidden; 
            box-shadow: 0 0 10px rgba(0,0,0,0.05); 
        }
        thead { 
            background: linear-gradient(90deg,#2563eb,#3b82f6); 
            color: white; 
        }
        th, td { 
            padding: 12px 14px; 
            font-size: 14px; 
            text-align: left; 
        }
        tbody tr:nth-child(even){ 
            background:#f9fafb; 
        }
        tbody tr:hover { 
            background:#eff6ff; 
            transition:.2s; 
        }
        tfoot td {
            font-weight: bold;
            background: #f3f4f6;
        }

        /* BACK BUTTON */
        .back-btn {
            margin-top: 20px;
            display: inline-block;
            padding: 10px 16px;
            background: #2563eb;
            color: white;
            border-radius: 8px;
            text-decoration: none;
        }
        .back-btn:hover {
            background: #1d4ed8;
        }
    </style>
</head>

<body>

<div class="container">

<?php 
include "koneksi.php";

$no_transaksi = $_GET['no_transaksi'] ?? '';

if (!$no_transaksi) {
    echo "<h3 style='color:red'>Nomor transaksi tidak ditemukan.</h3>";
    exit;
}

// Ambil data transaksi
$qTransaksi = mysqli_query($koneksi, "
    SELECT id_transaksi, no_transaksi, tanggal_transaksi, total_transaksi 
    FROM transaksi 
    WHERE no_transaksi = '$no_transaksi'
");

$dataTransaksi = mysqli_fetch_assoc($qTransaksi);

if (!$dataTransaksi) {
    echo "<h3 style='color:red'>Transaksi dengan nomor tersebut tidak ditemukan.</h3>";
    exit;
}

$id_transaksi = $dataTransaksi['id_transaksi'];

// Ambil detail transaksi
$qDetail = mysqli_query($koneksi, "
    SELECT *
    FROM transaksi_detail
    WHERE id_transaksi = '$id_transaksi'
");

if (!$qDetail) {
    die("Query Error: " . mysqli_error($koneksi));
}
?>

<div class="card">

    <h2>Detail Pemasukan</h2>
    <h3>No Transaksi : <?= $dataTransaksi['no_transaksi'] ?></h3>
    <h4>Tanggal : <?= $dataTransaksi['tanggal_transaksi'] ?></h4>
    <br>

    <table>
        <thead>
            <tr>
                <th>ID Detail</th>
                <th>ID Produk</th>
                <th>Nama Produk</th>
                <th>Qty</th>
                <th>Harga</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        <tbody>
        <?php
        $total = 0;
        while ($row = mysqli_fetch_assoc($qDetail)) {
            $total += $row['subtotal'];
        ?>
            <tr>
                <td><?= $row['id_detail'] ?></td>
                <td><?= $row['id_produk'] ?></td>
                <td><?= $row['nama_produk'] ?></td>
                <td><?= $row['qty'] ?></td>
                <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
                <td>Rp <?= number_format($row['subtotal'], 0, ',', '.') ?></td>
            </tr>
        <?php } ?>
        </tbody>

        <tfoot>
            <tr>
                <td colspan="5" align="right">TOTAL</td>
                <td>Rp <?= number_format($total, 0, ',', '.') ?></td>
            </tr>
        </tfoot>
    </table>

    <a href="index_admin.php?page=pemasukan" class="back-btn">⬅ Kembali</a>

</div>

</div>

</body>
</html>
