<?php
include 'koneksi.php';

// ====== AMBIL FILTER DARI URL ======
$tgl_awal = isset($_GET['tgl_awal']) ? $_GET['tgl_awal'] : '';
$tgl_akhir = isset($_GET['tgl_akhir']) ? $_GET['tgl_akhir'] : '';
$nama_supplier_filter = isset($_GET['nama_supplier']) ? $_GET['nama_supplier'] : '';
$page_param = isset($_GET['page']) ? $_GET['page'] : 'pembelian';

// ====== QUERY DASAR ======
$query = "
    SELECT 
        p.pembelian_id,
        p.invoice,
        DATE(p.tanggal) AS tanggal,
        s.nama_supplier,
        p.total,
        p.uang_muka,
        COALESCE(h.sisa_hutang, 0) AS sisa_hutang,
        p.metode_pembayaran,
        p.jatuh_tempo,
        p.status
    FROM pembelian p
    LEFT JOIN supplier s ON p.supplier_id = s.supplier_id
    LEFT JOIN (
        SELECT pembelian_id, MAX(sisa_hutang) AS sisa_hutang
        FROM hutang
        GROUP BY pembelian_id
    ) h ON p.pembelian_id = h.pembelian_id
    WHERE 1
";


// ====== TAMBAHKAN FILTER JIKA ADA ======
$conditions = [];

if (!empty($tgl_awal)) {
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $conditions[] = "p.tanggal >= '$safe_tgl_awal 00:00:00'";
}
if (!empty($tgl_akhir)) {
    $safe_tgl_akhir = mysqli_real_escape_string($koneksi, $tgl_akhir);
    $conditions[] = "p.tanggal <= '$safe_tgl_akhir 23:59:59'";
}
if (!empty($nama_supplier_filter)) {
    $safe_name = mysqli_real_escape_string($koneksi, $nama_supplier_filter);
    $conditions[] = "s.nama_supplier LIKE '%$safe_name%'";
}

if (count($conditions) > 0) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " ORDER BY p.tanggal DESC";
$result = mysqli_query($koneksi, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>📦 Daftar Pengeluaran</title>
<style>
    body { font-family: 'Segoe UI', Tahoma; background-color: #f0f4f8; margin:0; padding:0; }
    .container { width: calc(97% - 280px); margin:40px 20px; padding:30px; background:white; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1);margin-left: 290px; }
    h2 { text-align:left; color:#1e293b; margin-bottom:25px; font-weight:700; }
    table { width:100%; border-collapse:collapse; margin-top:20px; border-radius:10px; overflow:hidden; box-shadow:0 0 10px rgba(0,0,0,0.05); }
    thead { background:linear-gradient(90deg,#2563eb,#3b82f6); color:white; }
    th, td { padding:12px 14px; font-size:13.5px; text-align:left; border-bottom:1px solid #e5e7eb; }
    tbody tr:nth-child(even){ background:#f9fafb; } tbody tr:hover{ background:#eff6ff; transition:.2s; }
    .status-lunas { color:#10b981; font-weight:600; }
    .status-belum { color:#ef4444; font-weight:600; }
    .filter-container { margin-bottom:25px; text-align:center; background:linear-gradient(135deg,#e3f2fd,#bbdefb); padding:18px 25px; border-radius:15px; box-shadow:0 2px 6px rgba(0,0,0,0.1); display:inline-block; }
    .filter-label { font-weight:600; color:#0d47a1; font-size:14px; margin:0 10px; display:inline-flex; align-items:center; gap:6px; background:#ffffffb5; padding:6px 14px; border-radius:8px; box-shadow:inset 0 0 3px rgba(0,0,0,0.1); }
    .filter-input { padding:8px 12px; border:1px solid #90caf9; border-radius:8px; font-size:14px; }
    .filter-btn { background:linear-gradient(90deg,#1e40af,#2563eb); color:white; border:none; padding:8px 16px; border-radius:8px; font-size:13px; cursor:pointer; margin-left:10px; transition:all 0.3s; }
    .filter-btn:hover { background:linear-gradient(90deg,#2563eb,#3b82f6); transform:scale(1.03); }
</style>
</head>
<body>
<div class="container">
    <h2>📦 Daftar Pengeluaran</h2>

    <!-- ===== FILTER ===== -->
    <div class="filter-container">
        <label for="tgl_awal" class="filter-label">📅 Dari:</label>
        <input type="date" id="tgl_awal" class="filter-input" value="<?= htmlspecialchars($tgl_awal) ?>">

        <label for="tgl_akhir" class="filter-label">📅 Sampai:</label>
        <input type="date" id="tgl_akhir" class="filter-input" value="<?= htmlspecialchars($tgl_akhir) ?>">

        <label for="nama_supplier" class="filter-label">🏭 Nama Supplier:</label>
        <input type="text" id="nama_supplier" class="filter-input" placeholder="Ketik nama..." value="<?= htmlspecialchars($nama_supplier_filter) ?>">

        <button id="btnFilter" class="filter-btn">🔍 Terapkan Filter</button>
    </div>

    <!-- ===== TABEL ===== -->
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Invoice</th>
                <th>Nama Supplier</th>
                <th>Metode Pembayaran</th>
                <th>Total Transaksi</th>
                <th>Uang Muka</th>
                <th>Sisa Hutang</th>
                <th>Jatuh Tempo</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $no = 1;
        if ($result && mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_assoc($result)) {
                $statusClass = ($row['status'] == 'Lunas') ? 'status-lunas' : 'status-belum';
                ?>
                <tr>
                    <td><?= $no ?></td>
                    <td><?= htmlspecialchars($row['tanggal']) ?></td>
                    <td><?= htmlspecialchars($row['invoice']) ?></td>
                    <td><?= htmlspecialchars($row['nama_supplier']) ?></td>
                    <td>
                        <?php if (strtolower(trim($row['metode_pembayaran'])) == 'kredit') { ?>
                            <a href="index_admin.php?page=hutang&filter_invoice=<?= urlencode($row['invoice']) ?>" 
                            style="color:#2563eb; text-decoration:none; font-weight:600;">Kredit 🔗</a>
                        <?php } else { ?>
                            <?= htmlspecialchars($row['metode_pembayaran']) ?>
                        <?php } ?>
                    </td>
                    <td>Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($row['uang_muka'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($row['sisa_hutang'] ?? 0, 0, ',', '.') ?></td>
                    <td><?= htmlspecialchars($row['jatuh_tempo']) ?></td>
                    <td class="<?= $statusClass ?>"><?= htmlspecialchars($row['status']) ?></td>
                    <td>
                        <a href="index_admin.php?page=detail_pengeluaran&pembelian_id=<?= urlencode($row['pembelian_id']) ?>">
                            Detail
                        </a>
                    </td>
                </tr>
                <?php
                $no++;
            }
        } else {
            echo "<tr><td colspan='10' style='text-align:center; color:red;'>Tidak ada data ditemukan</td></tr>";
        }
        ?>
        </tbody>
    </table>
</div>

<script>
document.getElementById('btnFilter').addEventListener('click', function() {
    var tglAwal = document.getElementById('tgl_awal').value;
    var tglAkhir = document.getElementById('tgl_akhir').value;
    var namaSupplier = document.getElementById('nama_supplier').value;
    var baseUrl = window.location.pathname.split('?')[0];
    var pageParam = '<?= $page_param ?>';
    var params = [];
    params.push('page=' + pageParam);
    if (tglAwal) params.push('tgl_awal=' + tglAwal);
    if (tglAkhir) params.push('tgl_akhir=' + tglAkhir);
    if (namaSupplier) params.push('nama_supplier=' + encodeURIComponent(namaSupplier));
    window.location.href = baseUrl + '?' + params.join('&');
});
</script>
</body>
</html>
