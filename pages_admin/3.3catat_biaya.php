<?php
include 'koneksi.php';

if (isset($_POST['simpan'])) {
    $tanggal = $_POST['tanggal'];
    $jenis_biaya = $_POST['jenis_biaya'];
    $nominal = preg_replace('/[^0-9]/', '', $_POST['nominal']);
    $keterangan = $_POST['keterangan'];

    // Simpan ke tabel biaya
    $insert_biaya = mysqli_query($conn, "INSERT INTO biaya (tanggal, jenis_biaya, nominal, keterangan)
                                         VALUES ('$tanggal', '$jenis_biaya', '$nominal', '$keterangan')");

    if ($insert_biaya) {

        switch ($jenis_biaya) {
            case 'Biaya Listrik': $kode_akun = '5101'; break;
            case 'Biaya Air': $kode_akun = '5201'; break;
            case 'Biaya Keamanan': $kode_akun = '5301'; break;
            case 'Biaya Kebersihan': $kode_akun = '5401'; break;
            default: $kode_akun = '9999';
        }

        $no_transaksi = 'BYA' . date('YmdHis');

        mysqli_query($conn, "INSERT INTO jurnal_umum (no_transaksi, tanggal, posisi, nominal, kode_akun)
                             VALUES ('$no_transaksi', '$tanggal', 'Debit', '$nominal', '$kode_akun')");
        mysqli_query($conn, "INSERT INTO jurnal_umum (no_transaksi, tanggal, posisi, nominal, kode_akun)
                             VALUES ('$no_transaksi', '$tanggal', 'Kredit', '$nominal', '1101')");

        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: 'Biaya berhasil disimpan dan dicatat di jurnal umum.',
            showConfirmButton: false,
            timer: 1600
        }).then(() => {
            window.location.href = 'http://localhost/bumi/index_admin.php?page=catat_biaya';
        });
        </script>";
        exit();
    } else {
        echo "
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: 'Gagal menyimpan data biaya!'
        }).then(() => {
            window.location.href = 'http://localhost/bumi/index_admin.php?page=Catat_biaya';
        });
        </script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<title>Pencatatan Biaya Operasional</title>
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
        text-align: center;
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
    
    input[type="date"],
    input[type="number"],
    input[type="text"],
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
        <h2>💰 Form Pencatatan Biaya Operasional</h2>
        <a href="index_admin.php?page=pengeluaran" class="back-btn">Kembali</a>
    </div>
  
  <form method="POST">
    <label>Tanggal:</label>
    <input type="date" name="tanggal" required>

    <label>Kategori Biaya:</label>
    <select name="jenis_biaya" required>
      <option value="">-- Pilih Jenis Biaya --</option>
      <option>Biaya Listrik</option>
      <option>Biaya Air</option>
      <option>Biaya Keamanan</option>
      <option>Biaya Kebersihan</option>
    </select>

    <label>Nominal (Rp):</label>
    <input type="text" name="nominal" required>

    <label>Keterangan:</label>
    <textarea name="keterangan" rows="3" placeholder="Opsional..."></textarea>

    <button type="submit" name="simpan" class="btn btn-primary">💾 Simpan Biaya</button>
  </form>
</div>

<script>
// format angka → Rupiah
function formatRupiah(angka) {
    return "Rp " + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// hapus format Rp → angka murni
function toAngka(rp) {
    return rp.replace(/[^0-9]/g, "");
}

const nominalInput = document.querySelector('input[name="nominal"]');

// format otomatis saat user mengetik
nominalInput.addEventListener('input', function () {
    let angka = toAngka(this.value);
    if (angka === "") angka = "0";
    this.value = formatRupiah(angka);
});
</script>


</body>
</html>
