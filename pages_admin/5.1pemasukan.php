<?php
include 'koneksi.php';

// Ambil nilai filter dari URL (GET request)
// Gunakan operator Null Coalescing (?? '') untuk handling yang lebih ringkas di PHP 7+
// Gunakan isset untuk kompatibilitas yang lebih luas
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';
$nama_customer_filter = isset($_GET['nama_customer']) ? $_GET['nama_customer'] : '';
$page_param = isset($_GET['page']) ? $_GET['page'] : 'pemasukan'; // Untuk mempertahankan parameter page

// Mulai query dasar
$query = "
    SELECT 
        t.no_transaksi,
        -- **PENTING: Gunakan DATE() untuk menghilangkan jam, menit, detik**
        DATE(t.tanggal_transaksi) AS tanggal, 
        c.name AS nama_customer,
        t.metode_pembayaran,
        t.total_transaksi,
        t.uang_muka,
        (t.total_transaksi - t.uang_muka) AS sisa_piutang,
        t.status
    FROM transaksi t
    LEFT JOIN customers c ON t.id_customer = c.id_customer
    WHERE t.metode_pembayaran IN ('Tunai', 'Piutang')
";

// Tambahkan kondisi filter secara dinamis
$conditions = [];

// 1. Filter Tanggal
if (!empty($tgl_awal)) {
    // Memastikan filter tanggal_transaksi >= tanggal awal (di awal hari 00:00:00)
    // Pastikan string tanggal sudah bersih dari SQL Injection jika input tidak type="date"
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $conditions[] = "t.tanggal_transaksi >= '$safe_tgl_awal 00:00:00'";
}
if (!empty($tgl_akhir)) {
    // Memastikan filter tanggal_transaksi <= tanggal akhir (di akhir hari 23:59:59)
    $safe_tgl_akhir = mysqli_real_escape_string($koneksi, $tgl_akhir);
    $conditions[] = "t.tanggal_transaksi <= '$safe_tgl_akhir 23:59:59'";
}

// 2. Filter Nama Customer
if (!empty($nama_customer_filter)) {
    // Menggunakan LIKE untuk pencarian sebagian nama
    // **PENTING**: Gunakan mysqli_real_escape_string untuk mencegah SQL Injection
    $safe_name = mysqli_real_escape_string($koneksi, $nama_customer_filter);
    $conditions[] = "c.name LIKE '%$safe_name%'";
}

// Gabungkan semua kondisi tambahan dengan AND
if (count($conditions) > 0) {
    $query .= " AND " . implode(" AND ", $conditions);
}

// Tambahkan ORDER BY di akhir
$query .= " ORDER BY t.tanggal_transaksi DESC";

$result = mysqli_query($koneksi, $query);

// Inisialisasi variabel total untuk foter tabel, harus di-reset setiap kali query dijalankan
$total_pemasukan = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pemasukan</title>
    <style>
        /* ... Kode CSS Anda (tidak berubah) ... */
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0;
        }

        .container {
            width: calc(97% - 280px);
            margin-left: 290px;
            margin-top: 40px;
            margin-right: 20px;
            padding: 30px;
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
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
            letter-spacing: 0.3px;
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

        /* ==== BADGES ==== */
        .tunai {
            color: #16a34a;
            font-weight: bold;
        }

        .piutang {
            color: #dc2626;
            font-weight: bold;
        }

        .status {
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 100px;
            font-size: 13px;
        }

        .status-lunas {
            background-color: #16a34a;
            color: white;
        }

        .status-belum {
            background-color: #dc2626;
            color: white;
        }

        tfoot td {
            background: #f1f5f9;
            font-weight: bold;
            color: #1d4ed8;
            font-size: 15px;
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
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ffffffb5;
            padding: 6px 14px;
            border-radius: 8px;
            box-shadow: inset 0 0 3px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .filter-label:hover {
            background: #fff;
            color: #1565c0;
            transform: scale(1.03);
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

        .filter-input:focus {
            border-color: #1976d2;
            box-shadow: 0 0 6px rgba(25, 118, 210, 0.3);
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
            float: right; /* Tambahkan ini agar tombol kembali ke kanan */
            margin-top: -30px; /* Sesuaikan posisi agar sejajar dengan judul */
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>📘 Pemasukan</h2>
            <a href="index_admin.php?page=master" class="back-btn">Kembali</a>
        </div>

        <div class="filter-container">
            <label for="tgl_awal" class="filter-label">📅 Dari:</label>
            <input type="date" id="tgl_awal" class="filter-input" style="margin-right:10px;" 
                   value="<?= htmlspecialchars($tgl_awal) ?>">

            <label for="tgl_akhir" class="filter-label">📅 Sampai:</label>
            <input type="date" id="tgl_akhir" class="filter-input" 
                   value="<?= htmlspecialchars($tgl_akhir) ?>">

            <label for="nama_customer" class="filter-label">👤 Nama Customer:</label>
            <input type="text" id="nama_customer" class="filter-input" placeholder="Ketik nama..." 
                   value="<?= htmlspecialchars($nama_customer_filter) ?>">

            <button id="btnFilter" class="filter-btn">🔍 Terapkan Filter</button>
        </div>

        <table id="tabel_pemasukan">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>No Transaksi</th>
                    <th>Nama Customer</th>
                    <th>Metode Pembayaran</th>
                    <th>Total Transaksi</th>
                    <th>Uang Muka</th>
                    <th>Sisa Piutang</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $no = 1;
                if ($result) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $total_pemasukan += $row['total_transaksi']; 
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $row['tanggal'] ?></td> 
                    <td><?= $row['no_transaksi'] ?></td>
                    <td><?= $row['nama_customer'] ?></td>
                    <td class="<?= strtolower($row['metode_pembayaran']) ?>">
                        <?php if ($row['metode_pembayaran'] == 'Piutang' && $row['sisa_piutang'] > 0) { ?>
                            <a href="index_admin.php?page=piutang&no_transaksi=<?= urlencode($row['no_transaksi']) ?>" 
                               style="color: inherit;"
                               title="Klik untuk lihat riwayat pembayaran invoice ini">
                               <?= $row['metode_pembayaran'] ?>
                            </a>
                        <?php } else { ?>
                            <?= $row['metode_pembayaran'] ?>
                        <?php } ?>
                    </td>
                    <td>Rp <?= number_format($row['total_transaksi'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($row['uang_muka'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($row['sisa_piutang'], 0, ',', '.') ?></td>
                    <td style="text-align:left;">
                        <?php 
                            $statusClass = ($row['status'] == 'Lunas') ? 'status-lunas' : 'status-belum';
                        ?>
                        <span class="status <?= $statusClass ?>">
                            <?= $row['status'] ?>
                        </span>
                    </td>
                    <td>
                        <a href="index_admin.php?page=detail_pemasukan&no_transaksi=<?= urlencode($row['no_transaksi']) ?>">
                            Detail
                        </a>
                    </td>
                </tr>
                <?php 
                    } 
                } else {
                    echo "<tr><td colspan='9' style='text-align:center; color: red;'>Error mengambil data: " . mysqli_error($koneksi) . "</td></tr>";
                }
                ?>

                <tr style="background-color:#f3f4f6; font-weight:bold; text-align:left;">
                    <td colspan="4"></td> 
                    <td style="color:#1d4ed8;">Total Pemasukan</td> 
                    <td style="color:#2563eb; text-align:left;">
                        Rp <?= number_format($total_pemasukan, 0, ',', '.') ?>
                    </td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
    </div>

    <script>
        document.getElementById('btnFilter').addEventListener('click', function() {
            var tglAwal = document.getElementById('tgl_awal').value;
            var tglAkhir = document.getElementById('tgl_akhir').value;
            var namaCustomer = document.getElementById('nama_customer').value;
            
            var baseUrl = window.location.pathname.split('?')[0];
            var pageParam = '<?= $page_param ?>';

            var params = [];
            params.push('page=' + pageParam);

            if (tglAwal) {
                params.push('tgl_awal=' + tglAwal);
            }
            if (tglAkhir) {
                params.push('tgl_akhir=' + tglAkhir);
            }
            if (namaCustomer) {
                params.push('nama_customer=' + encodeURIComponent(namaCustomer));
            }
            
            window.location.href = baseUrl + '?' + params.join('&');
        });
    </script>
</body>
</html>