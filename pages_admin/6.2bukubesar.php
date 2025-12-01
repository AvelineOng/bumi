<?php
include 'koneksi.php';

// === 1. Ambil filter periode & akun ===
$filter_tipe = $_GET['filter_tipe'] ?? 'semua';
$tgl_awal = $_GET['tgl_awal'] ?? '';
// Hanya gunakan tgl_akhir jika filter_tipe adalah 'range'
$tgl_akhir = ($filter_tipe == 'range' && isset($_GET['tgl_akhir'])) ? $_GET['tgl_akhir'] : '';
$kode_akun_filter = $_GET['kode_akun'] ?? '';

// === 2. Ambil daftar akun untuk dropdown (Pastikan koneksi benar-benar terpisah dari query ledger di bawah) ===
$akun_list_query = "SELECT kode_akun, nama_akun FROM akun ORDER BY kode_akun";
$akun_list = mysqli_query($koneksi, $akun_list_query);

// === 3. Query dasar dan penentuan kondisi WHERE ===
$where = "1"; // Kondisi default (tanpa filter)

if ($filter_tipe == 'hari' && !empty($tgl_awal)) {
    // Memastikan kita hanya membandingkan tanggal (YYYY-MM-DD)
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $where = "DATE(j.tanggal) = '$safe_tgl_awal'";
} elseif ($filter_tipe == 'minggu' && !empty($tgl_awal)) {
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $where = "YEARWEEK(j.tanggal, 1) = YEARWEEK('$safe_tgl_awal', 1)";
} elseif ($filter_tipe == 'bulan' && !empty($tgl_awal)) {
    // Menggunakan MONTH dan YEAR agar lebih spesifik
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $where = "MONTH(j.tanggal) = MONTH('$safe_tgl_awal') AND YEAR(j.tanggal) = YEAR('$safe_tgl_awal')";
} elseif ($filter_tipe == 'range' && !empty($tgl_awal) && !empty($tgl_akhir)) {
    // Filter rentang tanggal
    $safe_tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $safe_tgl_akhir = mysqli_real_escape_string($koneksi, $tgl_akhir);
    // Transaksi dari tgl_awal 00:00:00 hingga tgl_akhir 23:59:59
    $where = "j.tanggal BETWEEN '$safe_tgl_awal 00:00:00' AND '$safe_tgl_akhir 23:59:59'";
}

// === 4. Tambahkan filter akun jika dipilih ===
if (!empty($kode_akun_filter)) {
    $safe_kode_akun = mysqli_real_escape_string($koneksi, $kode_akun_filter);
    // Jika ada filter periode, tambahkan AND, jika tidak, mulai dengan kondisi akun
    if ($where == "1") {
        $where = "a.kode_akun = '$safe_kode_akun'";
    } else {
        $where .= " AND a.kode_akun = '$safe_kode_akun'";
    }
}


// === 5. Ambil data jurnal berdasarkan filter (menggunakan LEFT JOIN agar akun tanpa transaksi tetap muncul jika filter akun tidak aktif) ===
$sql = "
    SELECT 
        a.kode_akun,
        a.nama_akun,
        j.tanggal,
        j.no_transaksi,
        j.posisi,
        j.nominal
    FROM akun a
    LEFT JOIN jurnal_umum j ON a.kode_akun = j.kode_akun
    WHERE $where
    ORDER BY a.kode_akun, j.tanggal
";

$result = mysqli_query($koneksi, $sql);

// === 6. Olah data ke array ledger ===
$ledger = [];
while ($row = mysqli_fetch_assoc($result)) {
    $kode = $row['kode_akun'] ?? '';
    $nama = $row['nama_akun'] ?? '';

    // Hanya proses transaksi yang memiliki kode akun yang valid
    if (!empty($kode)) {
        if (!isset($ledger[$kode])) {
            $ledger[$kode] = [
                'nama_akun' => $nama,
                'debit' => 0,
                'kredit' => 0,
                'transaksi' => []
            ];
        }

        // Hitung total Debit dan Kredit untuk saldo akhir
        if (($row['posisi'] ?? '') === 'Debit') {
            $ledger[$kode]['debit'] += $row['nominal'] ?? 0;
        } elseif (($row['posisi'] ?? '') === 'Kredit') {
            $ledger[$kode]['kredit'] += $row['nominal'] ?? 0;
        }

        // Kumpulkan data transaksi detail
        // Hanya tambahkan jika ada data transaksi (j.no_transaksi tidak NULL)
        if (!empty($row['no_transaksi'])) {
             $ledger[$kode]['transaksi'][] = $row;
        }
    }
}

// === 7. Update saldo ke tabel akun jika tombol ditekan ===
if (isset($_GET['update_saldo']) && $_GET['update_saldo'] == 1) {
    
    // Ulangi query untuk memastikan kita mendapat semua akun, terlepas dari filter periode
    $all_accounts_query = mysqli_query($koneksi, "
        SELECT 
            a.kode_akun,
            SUM(CASE WHEN j.posisi = 'Debit' THEN j.nominal ELSE 0 END) as total_debit,
            SUM(CASE WHEN j.posisi = 'Kredit' THEN j.nominal ELSE 0 END) as total_kredit
        FROM akun a
        LEFT JOIN jurnal_umum j ON a.kode_akun = j.kode_akun
        GROUP BY a.kode_akun
    ");

    while($acc = mysqli_fetch_assoc($all_accounts_query)) {
        $saldo_akhir = $acc['total_debit'] - $acc['total_kredit'];
        $kode_akun_update = $acc['kode_akun'];

        if (!empty($kode_akun_update)) {
            // Menggunakan Prepared Statement untuk keamanan
            $update = $koneksi->prepare("UPDATE akun SET saldo = ? WHERE kode_akun = ?");
            $update->bind_param("ds", $saldo_akhir, $kode_akun_update);
            $update->execute();
        }
    }
    
    // Redirect kembali ke halaman buku besar setelah update berhasil
    echo "<script>alert('Saldo akun berhasil diperbarui!'); window.location='index_admin.php?page=bb';</script>";
    exit;
}

// === 8. Helper agar aman number_format ===
function nf($num) {
    return number_format($num ?? 0, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Buku Besar</title>
<style>
    body {
      font-family: 'Segoe UI', Tahoma, sans-serif;
      background-color: #f4f6f9;
      margin: 0;
      padding: 0;
    }

    .container {
      width: calc(100% - 325px);
      margin-left: 290px;
      margin-top: 40px;
      margin-right: 20px;
      padding: 30px;
      background-color: white;
      border-radius: 12px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
    }
    h2 { color: #1e3a8a; margin-bottom: 20px; }
    .filter-box { 
        background: #e0f2fe; 
        padding: 15px; 
        border-radius: 10px; 
        margin-bottom: 20px; 
        display: flex; /* Tambahkan flexbox */
        align-items: center;
        gap: 10px; /* Jarak antar elemen */
        flex-wrap: wrap;
    }
    select, input[type="date"] { padding: 6px 10px; border: 1px solid #93c5fd; border-radius: 6px; }
    button { background: #2563eb; color: white; border: none; padding: 7px 14px; border-radius: 8px; cursor: pointer; transition: 0.2s; }
    button:hover { background: #1e40af; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
    th { background: #2563eb; color: #fff; text-align: left; }
    tr:nth-child(even){ background:#f1f5f9; }
    .debit { color: #16a34a; text-align:right; }
    .kredit { color: #dc2626; text-align:right; }
    .saldo { font-weight: bold; text-align:right; color: #1e3a8a; }
    .akun-box { background: #fff; border-radius: 10px; padding: 15px; margin-bottom: 30px; box-shadow: 0 1px 6px rgba(0,0,0,0.08); }
    /* Style untuk tombol Update Saldo */
    .btn-update { background:#059669; }
    .btn-update:hover { background:#047857; }
    .debit { color: #16a34a; text-align: right; }
.kredit { color: #dc2626; text-align: right; }
.saldo { font-weight: bold; text-align: right; color: #1e3a8a; }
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
      <h2>📘 Buku Besar (General Ledger)</h2>
            <a href="index_admin.php?page=laporan" class="back-btn">Kembali</a>
    </div>
    
    <form method="get" class="filter-box" action="index_admin.php">
        <input type="hidden" name="page" value="bb"> 

        <label>Filter Periode:</label>
        <select name="filter_tipe" id="filter_tipe">
            <option value="semua" <?= ($filter_tipe=='semua'?'selected':'') ?>>Semua</option>
            <option value="hari" <?= ($filter_tipe=='hari'?'selected':'') ?>>Hari</option>
            <option value="minggu" <?= ($filter_tipe=='minggu'?'selected':'') ?>>Minggu</option>
            <option value="bulan" <?= ($filter_tipe=='bulan'?'selected':'') ?>>Bulan</option>
            <option value="range" <?= ($filter_tipe=='range'?'selected':'') ?>>Rentang Tanggal</option>
        </select>

        <input type="date" name="tgl_awal" id="tgl_awal" value="<?= htmlspecialchars($tgl_awal ?? '') ?>">
        <input type="date" name="tgl_akhir" id="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir ?? '') ?>">

        <label style="margin-left:10px;">Filter Akun:</label>
        <select name="kode_akun">
            <option value="">-- Semua Akun --</option>
            <?php 
            // Mengembalikan pointer hasil query ke awal, karena sudah digunakan di PHP di atas
            if(is_object($akun_list)) {
                 mysqli_data_seek($akun_list, 0); 
            }

            if(is_object($akun_list)) {
                while($a = mysqli_fetch_assoc($akun_list)): ?>
                    <option value="<?= htmlspecialchars($a['kode_akun']) ?>" <?= ($kode_akun_filter == $a['kode_akun'] ? 'selected' : '') ?>>
                        <?= htmlspecialchars($a['kode_akun']) ?> - <?= htmlspecialchars($a['nama_akun']) ?>
                    </option>
                <?php endwhile;
            }
            ?>
        </select>

        <button type="submit">🔍 Tampilkan</button>
        
        <a href="index_admin.php?page=bb&update_saldo=1">
            <button type="button" class="btn-update">💾 Update Saldo Akun</button>
        </a>
    </form>

    <?php if (empty($ledger) && empty($kode_akun_filter)): ?>
        <p style="text-align:center; color:#475569; padding:20px;">Tidak ada data jurnal yang ditemukan untuk periode ini. Coba ubah filter.</p>
    <?php else: ?>
        <?php foreach ($ledger as $kode => $data): ?>
        <div class="akun-box">
            <h3><?= htmlspecialchars($kode ?? '') ?> - <?= htmlspecialchars($data['nama_akun'] ?? '') ?></h3>
            <table>
    <thead>
        <tr>
            <th style="width:15%;">Tanggal</th>
            <th style="width:25%;">No. Transaksi</th>
            <th style="width:10%;">Posisi</th>
            <th style="width:25%; text-align:right;">Debit (Rp)</th>   <!-- kolom debit -->
            <th style="width:25%; text-align:right;">Kredit (Rp)</th>  <!-- kolom kredit -->
        </tr>
    </thead>
    <tbody>
    <?php 
    if (!empty($data['transaksi'])):
        foreach ($data['transaksi'] as $t): ?>
        <tr>
            <td><?= htmlspecialchars(date('d-m-Y', strtotime($t['tanggal'] ?? ''))); ?></td>
            <td><?= htmlspecialchars($t['no_transaksi'] ?? ''); ?></td>
            <td style="text-align:left;"><?= htmlspecialchars($t['posisi'] ?? ''); ?></td>

            <!--  tampilkan jumlah di kolom Debit atau Kredit sesuai posisi -->
            <?php if (isset($t['posisi']) && strtolower($t['posisi']) === 'debit'): ?>
                <td class="debit" style="text-align:right;"><?= nf($t['nominal'] ?? 0); ?></td>
                <td style="text-align:right;"></td>
            <?php else: ?>
                <td style="text-align:right;"></td>
                <td class="kredit" style="text-align:right;"><?= nf($t['nominal'] ?? 0); ?></td>
            <?php endif; ?>
        </tr>
    <?php 
        endforeach;
    else: ?>
        <tr><td colspan="5" style="text-align:center; color:gray;">Tidak ada transaksi pada periode ini.</td></tr>
    <?php endif; ?>
    </tbody>

    <tfoot>
        <tr>
            <td colspan="3" style="text-align:right; font-weight:600;">Total Debit:</td>
            <td class="debit" style="text-align:right;"><?= nf($data['debit'] ?? 0); ?></td>
            <td style="text-align:right;"></td>
        </tr>
        <tr>
            <td colspan="3" style="text-align:right; font-weight:600;">Total Kredit:</td>
            <td style="text-align:right;"></td>
            <td class="kredit" style="text-align:right;"><?= nf($data['kredit'] ?? 0); ?></td>
        </tr>
        <tr>
            <td colspan="3" style="text-align:right; font-weight:700; background:#e2e8f0;">Saldo Akhir:</td>
            <td colspan="2" class="saldo" style="background:#e2e8f0; text-align:right;"><?= nf(($data['debit'] ?? 0) - ($data['kredit'] ?? 0)); ?></td>
        </tr>
    </tfoot>
</table>

        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const filterTipe = document.getElementById('filter_tipe');
        const tglAkhirInput = document.getElementById('tgl_akhir');
        const tglAwalInput = document.getElementById('tgl_awal');

        function toggleTglAkhir() {
            // Sembunyikan tgl_akhir jika bukan range
            tglAkhirInput.style.display = (filterTipe.value === 'range') ? 'inline-block' : 'none';
            // Bersihkan tgl_akhir jika bukan range agar tidak terbawa di URL
            if (filterTipe.value !== 'range') {
                 tglAkhirInput.value = '';
            }

            // Atur label tgl_awal
            if (filterTipe.value === 'semua') {
                tglAwalInput.style.display = 'none';
                tglAwalInput.value = '';
            } else {
                 tglAwalInput.style.display = 'inline-block';
            }
        }
        
        // Panggil saat halaman dimuat dan saat filter berubah
        toggleTglAkhir();
        filterTipe.addEventListener('change', toggleTglAkhir);
    });
</script>
</html>