<?php
include 'koneksi.php';

// Ambil data pembelian dengan metode kredit dan status belum lunas
$query_pembelian = "
  SELECT pembelian_id, invoice, total, uang_muka, (total - uang_muka) AS sisa_hutang
  FROM pembelian
  WHERE metode_pembayaran = 'Kredit' AND status = 'Belum Lunas'
";
$result_pembelian = mysqli_query($conn, $query_pembelian);

// Jika form disubmit
if (isset($_POST['simpan'])) {
    $pembelian_id = $_POST['pembelian_id'];
    $tanggal_bayar = $_POST['tanggal_bayar'];
    $jumlah_bayar = $_POST['jumlah_bayar'];
    $keterangan = $_POST['keterangan'];

    // Ambil data pembelian lengkap
    $cek = mysqli_query($conn, "SELECT invoice, total, uang_muka FROM pembelian WHERE pembelian_id='$pembelian_id'");
    $row = mysqli_fetch_assoc($cek);
    $invoice = $row['invoice'];
    $total = $row['total'];
    $uang_muka = $row['uang_muka'];
    $sisa_hutang = $total - $uang_muka;

    // Validasi agar tidak melebihi sisa hutang
    if ($jumlah_bayar > $sisa_hutang) {
        echo "<script>alert('Jumlah bayar tidak boleh melebihi sisa hutang!');</script>";
    } else {
        $sisa_baru = $sisa_hutang - $jumlah_bayar;

        // Simpan ke tabel hutang
        $insert = mysqli_query($conn, "
          INSERT INTO hutang (pembelian_id, tanggal_bayar, jumlah_bayar, sisa_hutang, keterangan)
          VALUES ('$pembelian_id', '$tanggal_bayar', '$jumlah_bayar', '$sisa_baru', '$keterangan')
        ");

        // Update uang muka dan status di tabel pembelian
        $uang_muka_baru = $uang_muka + $jumlah_bayar;
        $status = ($uang_muka_baru >= $total) ? 'Lunas' : 'Belum Lunas';

        $update = mysqli_query($conn, "
          UPDATE pembelian SET uang_muka='$uang_muka_baru', status='$status'
          WHERE pembelian_id='$pembelian_id'
        ");

        // ==== Catat ke jurnal umum ====
        $kode_akun_debit = '2101'; // Kas
        $kode_akun_kredit = '1101'; // Hutang Usaha
        $no_transaksi = $invoice; // gunakan nomor invoice

        // Insert jurnal debit (Kas bertambah)
        mysqli_query($conn, "
            INSERT INTO jurnal_umum (tanggal, no_transaksi, posisi, nominal, kode_akun)
            VALUES ('$tanggal_bayar', '$no_transaksi', 'Debit', '$jumlah_bayar', '$kode_akun_debit')
        ");

        // Insert jurnal kredit (Hutang berkurang)
        mysqli_query($conn, "
            INSERT INTO jurnal_umum (tanggal, no_transaksi, posisi, nominal, kode_akun)
            VALUES ('$tanggal_bayar', '$no_transaksi', 'Kredit', '$jumlah_bayar', '$kode_akun_kredit')
        ");

        if ($insert && $update) {
            echo "<script>alert('Data hutang & jurnal berhasil disimpan!'); window.location='index_admin.php?page=catat_hutang';</script>";
        } else {
            echo "<script>alert('Terjadi kesalahan saat menyimpan data.');</script>";
        }
    }
}


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat Pembayaran Hutang</title>
    <style>
        /* CSS yang disesuaikan agar senada dengan form sebelumnya */
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background-color: #f0f4f8; 
            margin:0; 
            padding:0; 
        }
        
        .container { 
        width: calc(97% - 280px); 
        margin:40px 20px; 
        padding:30px; 
        background:white; 
        border-radius:12px; 
        box-shadow:0 4px 12px rgba(0,0,0,0.1); 
        margin-left: 290px;
        } 
        
        h2 { 
            text-align: left;
            color: #1e293b; 
            margin-bottom: 25px; 
            font-weight: 700;
        }
        
        /* Label dan Input Form */
        label { 
            display: block; 
            font-weight: 500; 
            color: #374151; 
            margin-top: 15px; 
            margin-bottom: 6px; 
            font-size: 14px;
        }
        
        input[type="text"],
        input[type="date"],
        input[type="number"],
        select,
        textarea { 
            width: 100%; 
            padding: 10px 12px; 
            border-radius: 8px; 
            border: 1px solid #cbd5e1; 
            box-sizing: border-box; 
            font-size: 14px; 
            background: #f9fafb; 
            font-family: inherit; 
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        input:focus, select:focus, textarea:focus { 
            border-color:#2563eb; 
            background:white; 
            box-shadow:0 0 0 3px rgba(37,99,235,0.12); 
            outline:none;
        }

        /* Tombol Aksi */
        .btn { 
            padding:10px 16px; 
            border:none; 
            border-radius:8px; 
            cursor:pointer; 
            font-size:14px; 
            font-weight:600; 
            transition: background-color 0.3s, box-shadow 0.3s;
            margin-top: 25px; /* Tambahkan margin atas untuk pemisah */
        }
        
        .btn-primary { 
            background:#2563eb; 
            color:white; 
        }
        .btn-primary:hover { 
            background:#1d4ed8; 
        }

        /* Dropdown custom style untuk menampilkan sisa hutang */
        .form-select option {
            padding: 8px 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        /* Responsiveness */
        @media (max-width: 480px) {
            .container {
                margin: 15px auto;
                padding: 15px;
            }
        }

        .back-btn {
        text-decoration: none;
        color: #2563eb;
        border: 1px solid #2563eb;
        padding: 8px 16px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }
        .header-row {
        display: flex;
        justify-content: space-between; /* h2 di kiri - tombol di kanan */
        align-items: center;            /* biar tingginya sejajar rapi */
        margin-bottom: 20px;
    }
    </style>
</head>
<body>
    
<div class="container">
    <div class="header-row">
        <h2>💸 Form Pencatatan Pembayaran Hutang</h2>
        <a href="index_admin.php?page=pengeluaran" class="back-btn">Kembali</a>
    </div>
    <form method="POST" class="mt-3">
        <div class="form-group">
            <label for="pembelian_id">Pilih Invoice yang Dibayar:</label>
            <select name="pembelian_id" id="pembelian_id" required>
                <option value="">-- Pilih Invoice --</option>
                <?php 
                // Jika menggunakan array mock, loop menggunakan iterator
                if (!isset($conn)) {
                    foreach ($result_pembelian as $row) {
                        echo "<option value='{$row['pembelian_id']}'>";
                        echo "{$row['invoice']} | Total: Rp" . number_format($row['total'], 0, ',', '.') . " | Sisa Hutang: Rp" . number_format($row['sisa_hutang'], 0, ',', '.');
                        echo "</option>";
                    }
                } else {
                    // Jika menggunakan hasil query MySQLi
                    while ($row = mysqli_fetch_assoc($result_pembelian)) { 
                        // Pastikan $result_pembelian direset jika sudah digunakan sebelumnya
                        echo "<option value='{$row['pembelian_id']}'>";
                        // Tampilkan nama supplier jika tersedia
                        $supplier_info = isset($row['nama_supplier']) ? " ({$row['nama_supplier']})" : "";
                        echo "{$row['invoice']}{$supplier_info} | Total: Rp" . number_format($row['total'], 0, ',', '.') . " | Sisa: Rp" . number_format($row['sisa_hutang'], 0, ',', '.');
                        echo "</option>";
                    } 
                }
                ?>
            </select>
        </div>

        <div class="form-group">
            <label for="tanggal_bayar">Tanggal Bayar:</label>
            <input type="date" name="tanggal_bayar" id="tanggal_bayar" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="form-group">
            <label for="jumlah_bayar">Jumlah Bayar (Rp):</label>
            <input type="text" name="jumlah_bayar" id="jumlah_bayar" placeholder="Masukkan jumlah pembayaran" required>
        </div>

        <div class="form-group">
            <label for="keterangan">Keterangan:</label>
            <input type="text" name="keterangan" id="keterangan" placeholder="Contoh: Cicilan ke-1" value="Pembayaran Hutang" required>
        </div>

        <button type="submit" name="simpan" class="btn btn-primary">Simpan Pembayaran</button>
    </form>
</div>

<script>
const jumlahBayarInput = document.getElementById('jumlah_bayar');

jumlahBayarInput.addEventListener('input', function(e) {
    let value = e.target.value.replace(/[^0-9]/g, ''); // hanya angka
    if (value) {
        e.target.value = 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
    } else {
        e.target.value = '';
    }
});

// Saat submit, hapus "Rp" agar tetap angka di PHP
document.querySelector('form').addEventListener('submit', function() {
    jumlahBayarInput.value = jumlahBayarInput.value.replace(/[^0-9]/g, '');
});
</script>

</body>
</html>
