<?php
include 'koneksi.php';

// Ambil filter tanggal dari parameter GET (format yyyy-mm-dd)
$tgl_awal  = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';

// Buat query dasar dengan JOIN akun
$query = "
  SELECT 
    j.id_jurnal,
    j.tanggal,
    j.no_transaksi,
    j.kode_akun,
    a.nama_akun,
    j.posisi,
    j.nominal
  FROM jurnal_umum j
  LEFT JOIN akun a ON j.kode_akun = a.kode_akun
  WHERE 1=1
";

// Tambahkan kondisi tanggal jika user mengisi filter
if (!empty($tgl_awal)) {
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $query .= " AND j.tanggal >= '{$safe_tgl_awal} 00:00:00'";
}
if (!empty($tgl_akhir)) {
    $safe_tgl_akhir = mysqli_real_escape_string($koneksi, $tgl_akhir);
    $query .= " AND j.tanggal <= '{$safe_tgl_akhir} 23:59:59'";
}

// Urutkan agar tetap rapi (sama seperti sebelumnya)
$query .= " ORDER BY j.no_transaksi, j.id_jurnal ASC";

// Jalankan query yang sudah dipersenjatai filter (jika ada)
$result = mysqli_query($koneksi, $query);
if (!$result) {
    // Untuk debugging (bisa dihapus setelah yakin)
    die("Query error: " . mysqli_error($koneksi) . "<br>Query: " . htmlspecialchars($query));
}

// Siapkan array rows dan total
$rows = [];
$totalDebit = 0;
$totalKredit = 0;

while ($row = mysqli_fetch_assoc($result)) {
    if (strtolower($row['posisi']) === 'debit') {
        $totalDebit += $row['nominal'];
    } else {
        $totalKredit += $row['nominal'];
    }
    $rows[] = $row;
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Jurnal Umum</title>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, sans-serif;
      background-color: #f4f6f9;
      margin: 0;
      padding: 0;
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

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }

    th, td {
      padding: 10px 12px;
      border-bottom: 1px solid #e5e7eb;
      text-align: left;
    }

    th {
      background-color: #2563eb;
      color: white;
      font-weight: 600;
    }

    tr.transaction-separator td {
      border-bottom: 2px solid #2563eb;
      padding-bottom: 12px;
    }

    .debit-amount {
      color: #16a34a;
      font-weight: bold;
    }

    .kredit-amount {
      color: #dc2626;
      font-weight: bold;
    }

    .no-transaksi {
      background-color: #e0e7ff;
      color: #1e3a8a;
      font-weight: bold;
      border-radius: 6px;
      padding: 4px 10px;
      display: inline-block;
      margin-bottom: 8px;
    }

    .back-btn {
      text-decoration: none;
      color: #2563eb;
      border: 1px solid #2563eb;
      padding: 6px 12px;
      border-radius: 8px;
      transition: 0.2s;
    }

    .back-btn:hover {
      background-color: #2563eb;
      color: white;
    }

    .header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
    }

    tfoot td {
      font-weight: bold;
      background-color: #f8fafc;
      border-top: 2px solid #2563eb;
      padding-top: 10px;
    }

    .total-label {
      text-align: right;
      padding-right: 20px;
    }

    .total-debit {
      color: #16a34a;
      text-align: left;
    }

    .total-kredit {
      color: #dc2626;
      text-align: left;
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
      <h2>📘 Jurnal Umum</h2>
            <a href="index_admin.php?page=laporan" class="back-btn">Kembali</a>
    </div>
    <div class="filter-container">
    <label for="tgl_awal" class="filter-label">📅 Dari:</label>
    <input type="date" id="tgl_awal" class="filter-input" 
           value="<?= htmlspecialchars($tgl_awal) ?>">

    <label for="tgl_akhir" class="filter-label">📅 Sampai:</label>
    <input type="date" id="tgl_akhir" class="filter-input" 
           value="<?= htmlspecialchars($tgl_akhir) ?>">

    <button id="btnFilter" class="filter-btn">🔍 Terapkan Filter</button>
</div>



    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Tanggal</th>
          <th>No. Transaksi</th>
          <th>No. Bukti</th>
          <th>Akun</th>
          <th>Debit</th>
          <th>Kredit</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        if (!empty($rows)):
          $no = 1;
          foreach ($rows as $i => $row): 
            $nextTransaksi = isset($rows[$i + 1]) ? $rows[$i + 1]['no_transaksi'] : "";
        ?>
          <tr>
            <td><?= $no++; ?></td>
            <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])); ?></td>
            <td><span class="no-transaksi"><?= htmlspecialchars($row['no_transaksi']); ?></span></td>
            <td><?= htmlspecialchars($row['kode_akun']); ?></td>
            <td><?= htmlspecialchars($row['nama_akun']); ?></td>

            <?php if ($row['posisi'] === 'Debit'): ?>
              <td class="debit-amount" style="text-align:left;"><?= number_format($row['nominal'], 0, ',', '.'); ?></td>
              <td></td>
            <?php else: ?>
              <td></td>
              <td class="kredit-amount" style="text-align:left;"><?= number_format($row['nominal'], 0, ',', '.'); ?></td>
            <?php endif; ?>
          </tr>

          <?php if ($row['no_transaksi'] !== $nextTransaksi): ?>
            <tr class="transaction-separator"><td colspan="7"></td></tr>
          <?php endif; ?>
        <?php 
          endforeach;
        else: ?>
          <tr>
            <td colspan="7" style="text-align:center; color:gray;">Belum ada data jurnal</td>
          </tr>
        <?php endif; ?>
      </tbody>

      <!-- TOTAL DEBIT & KREDIT -->
      <tfoot>
        <tr>
          <td colspan="5" class="total-label">Total Debit</td>
          <td class="total-debit"><?= number_format($totalDebit, 0, ',', '.'); ?></td>
          <td></td>
        </tr>
        <tr>
          <td colspan="5" class="total-label">Total Kredit</td>
          <td></td>
          <td class="total-kredit"><?= number_format($totalKredit, 0, ',', '.'); ?></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <script>
document.getElementById('btnFilter').addEventListener('click', function() {
    var tglAwal = document.getElementById('tgl_awal').value;
    var tglAkhir = document.getElementById('tgl_akhir').value;

    var baseUrl = window.location.pathname.split('?')[0];
    var params = ['page=jurnal']; // ✅ sesuaikan dengan nama halamannya

    if (tglAwal) params.push('tgl_awal=' + tglAwal);
    if (tglAkhir) params.push('tgl_akhir=' + tglAkhir);

    window.location.href = baseUrl + '?' + params.join('&');
});
</script>


</body>
</html>
