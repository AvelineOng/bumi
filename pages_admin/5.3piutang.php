<?php
include 'koneksi.php';

// --- Ambil Parameter Filter ---
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';
$nama_customer_filter = isset($_GET['nama_customer']) ? $_GET['nama_customer'] : '';
// LOGIKA PENTING: Tangkap no_transaksi dari URL
$no_transaksi_filter = isset($_GET['no_transaksi']) ? $_GET['no_transaksi'] : ''; 
$page_param = isset($_GET['page']) ? $_GET['page'] : 'piutang'; 

// Cek koneksi
if (!isset($koneksi) || !$koneksi) {
    $errorMessage = "Koneksi ke database gagal. Cek file koneksi.php Anda.";
    $result = null; 
} else {
    $query = "
        SELECT 
            p.id_piutang,
            p.id_transaksi,
            t.no_transaksi,
            c.name AS nama_customer,
            DATE(p.tanggal_bayar) AS tanggal_bayar, 
            p.jumlah_bayar,
            p.sisa_piutang,
            p.keterangan
        FROM piutang p
        LEFT JOIN transaksi t ON p.id_transaksi = t.id_transaksi
        LEFT JOIN customers c ON t.id_customer = c.id_customer
    ";

    $conditions = [];

    // 1. Filter No Transaksi (Jika diklik dari halaman Pemasukan)
    if (!empty($no_transaksi_filter)) {
        $safe_no_transaksi = mysqli_real_escape_string($koneksi, $no_transaksi_filter);
        $conditions[] = "t.no_transaksi = '$safe_no_transaksi'";
    }

    // 2. Filter Tanggal Bayar (Hanya diaktifkan jika tidak ada filter no_transaksi)
    if (!empty($tgl_awal) && empty($no_transaksi_filter)) {
        $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
        $conditions[] = "p.tanggal_bayar >= '$safe_tgl_awal 00:00:00'";
    }
    if (!empty($tgl_akhir) && empty($no_transaksi_filter)) {
        $safe_tgl_akhir = mysqli_real_escape_string($koneksi, $tgl_akhir);
        $conditions[] = "p.tanggal_bayar <= '$safe_tgl_akhir 23:59:59'";
    }

    // 3. Filter Nama Customer (Hanya diaktifkan jika tidak ada filter no_transaksi)
    if (!empty($nama_customer_filter) && empty($no_transaksi_filter)) {
        $safe_name = mysqli_real_escape_string($koneksi, $nama_customer_filter);
        $conditions[] = "c.name LIKE '%$safe_name%'";
    }

    // Gabungkan semua kondisi
    if (count($conditions) > 0) {
        $query .= " WHERE " . implode(" AND ", $conditions);
    }

    $query .= " ORDER BY p.tanggal_bayar DESC";

    $result = mysqli_query($koneksi, $query);

    if (!$result) {
        $errorMessage = "Error saat menjalankan query: " . mysqli_error($koneksi);
        $result = null; 
    }
}

$total_bayar_semua = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Piutang</title>
    <style>
        /* CSS yang Anda berikan */
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }

        .container {
            width: calc(97% - 280px);
            margin: 40px auto;
            padding: 30px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-left: 290px;
        }

        h2 {
            text-align: center;
            color: #1e293b;
            margin-bottom: 10px;
        }

        .sub {
            text-align: center;
            color: gray;
            margin-bottom: 20px;
        }

        /* ==== TABLE ==== */
        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }

        thead {
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            color: white;
        }

        th {
            padding: 14px 12px;
            font-weight: 600;
            text-align: left;
            font-size: 14px;
        }

        td {
            padding: 12px 12px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        tbody tr:hover {
            background-color: #eff6ff;
            transition: 0.2s ease;
        }

        tfoot td {
            background: #f1f5f9;
            font-weight: bold;
            color: #1d4ed8;
            font-size: 15px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        /* ==== FILTER SECTION ==== */
        .filter-container {
            margin-bottom: 25px;
            text-align: center;
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            padding: 18px 25px;
            border-radius: 15px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            display: inline-block;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }

        .filter-label {
            font-weight: 600;
            color: #0d47a1;
            font-size: 14px;
            margin: 0 10px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffffb5;
            padding: 6px 14px;
            border-radius: 8px;
            box-shadow: inset 0 0 3px rgba(0,0,0,0.1);
        }

        .filter-input {
            padding: 8px 12px;
            border: 1px solid #90caf9;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, sans-serif;
        }

        .filter-btn {
            background: linear-gradient(90deg, #1e40af, #2563eb);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            cursor: pointer;
            margin-left: 10px;
            transition: all 0.3s ease;
        }

        .filter-btn:hover {
            background: linear-gradient(90deg, #2563eb, #3b82f6);
            transform: scale(1.03);
        }

        .back-btn {
            text-decoration: none;
            color: #2563eb;
            border: 1px solid #2563eb;
            padding: 6px 12px;
            border-radius: 8px;
            transition: 0.2s;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>💰 Data Riwayat Piutang</h2>
            <a href="index_admin.php?page=transaksi" class="back-btn">Kembali</a>
        </div>

        <div class="filter-container">
            <?php if (!empty($no_transaksi_filter)) { ?>
                <span class="filter-label" style="background-color: #fce762; color: #1e293b; font-weight: bold;">
                    Filter Riwayat Pembayaran Invoice: **<?= htmlspecialchars($no_transaksi_filter) ?>**
                </span>
                <a href="index_admin.php?page=piutang" class="filter-btn" style="background-color: #f44336;">❌ Hapus Filter</a>
            <?php } else { ?>
                <label class="filter-label">📅 Dari:</label>
                <input type="date" id="tgl_awal" class="filter-input" style="margin-right:10px;"
                       value="<?= htmlspecialchars($tgl_awal) ?>">

                <label class="filter-label">📅 Sampai:</label>
                <input type="date" id="tgl_akhir" class="filter-input"
                       value="<?= htmlspecialchars($tgl_akhir) ?>">

                <label class="filter-label">👤 Nama Customer:</label>
                <input type="text" id="nama_customer" class="filter-input" placeholder="Ketik nama..."
                       value="<?= htmlspecialchars($nama_customer_filter) ?>">

                <button id="btnFilter" class="filter-btn">🔍 Terapkan Filter</button>
            <?php } ?>
        </div>

        <table id="tabel_piutang">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal Bayar</th>
                    <th>No Transaksi</th>
                    <th>Nama Customer</th>
                    <th>Jumlah Bayar</th>
                    <th>Sisa Piutang (Setelah Bayar)</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                
                if (isset($errorMessage)) {
                    echo "<tr><td colspan='7' style='text-align:center; color: red; font-weight:bold;'>".$errorMessage."</td></tr>";
                } elseif ($result && mysqli_num_rows($result) > 0) {
                    
                    while ($row = mysqli_fetch_assoc($result)) {
                        $total_bayar_semua += $row['jumlah_bayar'];
                        
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $row['tanggal_bayar'] ?></td> 
                    <td><?= $row['no_transaksi'] ?></td>
                    <td><?= $row['nama_customer'] ?></td>
                    <td>Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($row['sisa_piutang'], 0, ',', '.') ?></td>
                    <td><?= $row['keterangan'] ?></td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='7' style='text-align:center;'>Tidak ada riwayat pembayaran piutang ditemukan.</td></tr>";
                }
                ?>
                <tr style="background-color:#f3f4f6; font-weight:bold;">
                    <td colspan="4">Total Pembayaran Piutang yang Ditampilkan</td>
                    <td>Rp <?= number_format($total_bayar_semua, 0, ',', '.') ?></td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>

    <script>
    document.getElementById("btnFilter").addEventListener("click", function() {
        const tgl_awal = document.getElementById("tgl_awal").value;
        const tgl_akhir = document.getElementById("tgl_akhir").value;
        const nama_customer = document.getElementById("nama_customer").value;

        const pageParam = '<?= $page_param ?>'; 
        const baseUrl = window.location.pathname.split('?')[0];

        const params = [];
        params.push('page=' + pageParam);

        if (tgl_awal) {
            params.push('tgl_awal=' + tgl_awal);
        }
        if (tgl_akhir) {
            params.push('tgl_akhir=' + tgl_akhir);
        }
        if (nama_customer) {
            params.push('nama_customer=' + encodeURIComponent(nama_customer));
        }
        
        window.location.href = baseUrl + '?' + params.join('&');
    });
    </script>

</body>
</html>