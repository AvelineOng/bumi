<?php
include 'koneksi.php'; // koneksi ke database

$filter_invoice = isset($_GET['filter_invoice']) ? $_GET['filter_invoice'] : '';
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';
$nama_supplier_filter = isset($_GET['nama_supplier']) ? $_GET['nama_supplier'] : '';

// Ambil semua data hutang
$filter_invoice = isset($_GET['filter_invoice']) ? $_GET['filter_invoice'] : '';

$sql = "SELECT h.*, p.invoice 
        FROM hutang h
        LEFT JOIN pembelian p ON h.pembelian_id = p.pembelian_id
        WHERE 1";

if (!empty($filter_invoice)) {
    $safe_invoice = mysqli_real_escape_string($koneksi, $filter_invoice);
    $sql .= " AND p.invoice = '$safe_invoice'";
}

$sql .= " ORDER BY h.hutang_id DESC";

$query = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daftar Hutang</title>
<style>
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

    table { 
        width:100%; 
        border-collapse:separate; 
        border-spacing: 0;
        margin-top:20px; 
        border-radius:10px; 
        overflow:hidden; 
        box-shadow:0 0 10px rgba(0,0,0,0.05);
    }
    
    thead { 
        background: linear-gradient(90deg, #2563eb, #3b82f6);
        color:white; 
    }

    th, td { 
        padding:12px 14px; 
        font-size:13.5px;
        text-align:left; 
        vertical-align:middle; 
    }
    
    tbody tr:nth-child(even){ 
        background:#f9fafb; 
    }
    tbody tr:hover { 
        background:#eff6ff; 
        transition:.2s; 
    }

    .status-lunas {
        color: #10b981;
        font-weight: 600;
    }

    .status-belum {
        color: #ef4444;
        font-weight: 600;
    }

    .btn {
        padding: 6px 12px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 13px;
        font-weight: 600;
        transition: 0.3s;
    }

    .btn-detail {
        background: #2563eb;
        color: white;
    }
    .btn-detail:hover {
        background: #1d4ed8;
    }

    @media (max-width: 768px) {
        .container { padding: 20px; }
        th, td { font-size: 12px; padding: 8px; }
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
    <h2>💳 Daftar Hutang</h2>
    <div class="filter-container">
        <?php if (!empty($filter_invoice)) { ?>
    <div style="margin-bottom:15px; color:#1e40af; font-weight:600;">
        🔎 Menampilkan hutang untuk invoice: <span style="color:#2563eb;"><?= htmlspecialchars($filter_invoice) ?></span>
        <a href="index_admin.php?page=hutang" style="margin-left:10px; color:#ef4444; text-decoration:none;">❌ Hapus Filter</a>
    </div>
<?php } ?>

        <label for="tgl_awal" class="filter-label">📅 Dari:</label>
        <input type="date" id="tgl_awal" class="filter-input" value="<?= htmlspecialchars($tgl_awal) ?>">

        <label for="tgl_akhir" class="filter-label">📅 Sampai:</label>
        <input type="date" id="tgl_akhir" class="filter-input" value="<?= htmlspecialchars($tgl_akhir) ?>">

        <label for="nama_supplier" class="filter-label">🏭 Nama Supplier:</label>
        <input type="text" id="nama_supplier" class="filter-input" placeholder="Ketik nama..." value="<?= htmlspecialchars($nama_supplier_filter) ?>">

        <button id="btnFilter" class="filter-btn">🔍 Terapkan Filter</button>
    </div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>ID Hutang</th>
                <th>ID Pembelian</th>
                <th>Tanggal Bayar</th>
                <th>Jumlah Bayar (Rp)</th>
                <th>Sisa Hutang (Rp)</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            while ($row = mysqli_fetch_assoc($query)) { 
                $statusClass = ($row['sisa_hutang'] == 0) ? 'status-lunas' : 'status-belum';
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['hutang_id']) ?></td>
                <td><?= htmlspecialchars($row['pembelian_id']) ?></td>
                <td><?= htmlspecialchars($row['tanggal_bayar']) ?></td>
                <td><?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></td>
                <td><?= number_format($row['sisa_hutang'], 0, ',', '.') ?></td>
                <td class="<?= $statusClass ?>"><?= htmlspecialchars(ucwords($row['keterangan'])) ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
</body>
</html>
