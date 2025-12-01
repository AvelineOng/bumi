<?php
// cek status session, jika belum ada, mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan file koneksi.php ada dan berhasil di-include
if (!file_exists('koneksi.php')) {
    http_response_code(500);
    die("Error: File koneksi.php tidak ditemukan.");
}
include 'koneksi.php';

// --- FUNGSI AMBIL DATA SUPPLIER (TERMASUK MOCK FALLBACK) ---
$suppliers = [];
// Cek apakah variabel $conn terdefinisi (menandakan koneksi.php telah di-include)
if (isset($conn)) {
    // Logika nyata dari database
    // Pastikan nama tabel dan kolom sudah benar: supplier_id, nama_supplier
    $result = mysqli_query($conn, "SELECT supplier_id, nama_supplier FROM supplier ORDER BY nama_supplier ASC");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $suppliers[] = $row;
        }
    } else {
        // Handle error jika query gagal
        error_log("Gagal mengambil data supplier: " . mysqli_error($conn));
    }
} else {
    // Mock data untuk tampilan jika koneksi database tidak tersedia (untuk testing/preview)
    // Jika Anda melihat (MOCK), artinya $conn belum terdefinisi.
    $suppliers = [
        ['supplier_id' => 101, 'nama_supplier' => 'PT Makmur Jaya (MOCK)'],
        ['supplier_id' => 102, 'nama_supplier' => 'CV Sejahtera Abadi (MOCK)'],
    ];
}
// --- AKHIR FUNGSI AMBIL DATA SUPPLIER ---

// --- LOGIKA PHP PENYIMPANAN DATA ---
if (isset($_POST['simpan'])) {
    if (!isset($conn)) {
        echo "<script>alert('Error: Koneksi database tidak ditemukan. Data TIDAK disimpan.');</script>";
        exit;
    }

    $invoice = $_POST['invoice'];
    $tanggal = $_POST['tanggal'];
    $supplier_id = $_POST['supplier'];
    $metode = $_POST['metode_pembayaran'];
    $dp = isset($_POST['dp']) && $_POST['dp'] !== '' 
        ? intval(preg_replace('/[^0-9]/', '', $_POST['dp']))
        : 0;
    $keterangan = $_POST['keterangan'] ?? '';

    // Hitung total pembelian dari produk
    $total = 0;
    $total = 0;
    foreach ($_POST['harga'] as $i => $harga) {

        // BERSIHKAN FORMAT RUPIAH → SIMPAN ANGKA SAJA
        $harga_bersih = preg_replace('/[^0-9]/', '', $harga); 

        $jumlah = intval($_POST['jumlah'][$i]);

        $total += ($harga_bersih * $jumlah);
    }


    // Tentukan status dan jatuh tempo
    if ($metode == 'Tunai') {
        $status = 'Lunas';
        $jatuh_tempo = $tanggal;
        $sisa_hutang = 0;
    } else {
        $status = ($dp >= $total) ? 'Lunas' : 'Belum Lunas';
        $jatuh_tempo_timestamp = strtotime('+30 days', strtotime($tanggal));
        $jatuh_tempo = $jatuh_tempo_timestamp ? date('Y-m-d', $jatuh_tempo_timestamp) : $tanggal;
        $sisa_hutang = $total - $dp;
    }

    // Simpan ke tabel pembelian
    $query = "INSERT INTO pembelian (invoice, tanggal, supplier_id, total, uang_muka, metode_pembayaran, jatuh_tempo, status) 
              VALUES ('$invoice', '$tanggal', '$supplier_id', '$total', '$dp', '$metode', '$jatuh_tempo', '$status')";
    mysqli_query($conn, $query);
    $pembelian_id = mysqli_insert_id($conn);

    // Simpan detail produk
    foreach ($_POST['produk'] as $i => $produk) {
        $kategori = $_POST['kategori'][$i];
        $jumlah = $_POST['jumlah'][$i];
        $harga = preg_replace('/[^0-9]/', '', $_POST['harga'][$i]);
        $subtotal = $jumlah * $harga;

        mysqli_query($conn, "INSERT INTO detail_pembelian (pembelian_id, kategori, nama_barang, jumlah, harga, subtotal)
                              VALUES ('$pembelian_id', '$kategori', '$produk', '$jumlah', '$harga', '$subtotal')");
    }

    // SIMPAN KE TABEL HUTANG HANYA BILA ADA SISA HUTANG
    if ($metode == 'Kredit' && $sisa_hutang > 0) {
        mysqli_query($conn, 
            "INSERT INTO hutang (pembelian_id, tanggal_bayar, sisa_hutang, keterangan) 
            VALUES ('$pembelian_id', '$tanggal', '$sisa_hutang', '$keterangan')"
        );
    }


    // ====== PENCATATAN OTOMATIS KE JURNAL UMUM ======
    $no_transaksi = $invoice;
    $tanggal_jurnal = $tanggal;

    // Ambil total per kategori
    $kategori_total = [];
    $detail = mysqli_query($conn, "SELECT kategori, SUM(subtotal) as subtotal FROM detail_pembelian WHERE pembelian_id='$pembelian_id' GROUP BY kategori");
    while ($d = mysqli_fetch_assoc($detail)) {
        $kategori_total[strtolower($d['kategori'])] = $d['subtotal'];
    }

    // Masukkan jurnal debit per kategori (Perlengkapan 1301, Peralatan 1401)
    foreach ($kategori_total as $kategori => $subtotal) {
        if ($kategori == 'perlengkapan') {
            $kode_akun_debit = '1301'; 
        } elseif ($kategori == 'peralatan') {
            $kode_akun_debit = '1401'; 
        } else {
            continue;
        }
        mysqli_query($conn, "INSERT INTO jurnal_umum (tanggal, no_transaksi, posisi, nominal, kode_akun)
                              VALUES ('$tanggal_jurnal', '$no_transaksi', 'Debit', '$subtotal', '$kode_akun_debit')");
    }

    // Masukkan jurnal kredit sesuai metode pembayaran
    if ($metode == 'Tunai') {
        // Kredit Kas (1101) untuk Total
        $sql = "INSERT INTO jurnal_umum (tanggal, no_transaksi, posisi, nominal, kode_akun)
                VALUES ('$tanggal_jurnal', '$no_transaksi', 'Kredit', '$total', '1101')"; 
        mysqli_query($conn, $sql);
    } elseif ($metode == 'Kredit') {
        if ($dp > 0) {
            // Kredit Kas (1101) untuk DP
            $sql_dp = "INSERT INTO jurnal_umum (tanggal, no_transaksi, posisi, nominal, kode_akun)
                        VALUES ('$tanggal_jurnal', '$no_transaksi', 'Kredit', '$dp', '1101')"; 
            mysqli_query($conn, $sql_dp);
        }
        // Kredit Hutang Usaha (2101) untuk sisa
        $sisa_hutang = $total - $dp;
        if ($sisa_hutang > 0) {
            $sql_sisa = "INSERT INTO jurnal_umum (tanggal, no_transaksi, posisi, nominal, kode_akun)
                          VALUES ('$tanggal_jurnal', '$no_transaksi', 'Kredit', '$sisa_hutang', '2101')"; 
            mysqli_query($conn, $sql_sisa);
        }
    }
    // Redirect untuk menghindari resubmission form
        echo "<script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Data pembelian dan jurnal umum berhasil disimpan.',
            icon: 'success',
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: true
        }).then(() => {
            window.location.href = 'index_admin.php?page=catat_pembelian';
        });
        </script>";
        exit;

}
// --- AKHIR LOGIKA PHP ---
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<title>Form Pencatatan Pembelian</title>
<style>
    /* Styling disesuaikan dengan referensi CSS yang diberikan */
    body { 
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; /* Font diseragamkan */
        background-color: #f0f4f8; /* Biru muda sangat terang, senada dengan f4f6f9 */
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
    
    h3 {
        color: #2563eb; /* Menggunakan warna biru utama dari referensi */
        margin-top: 25px;
        margin-bottom: 15px;
        font-weight: 600;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 5px;
    }

    /* Label dan Input Form */
    label { 
        display: block; 
        font-weight: 500; /* Dibuat lebih tebal */
        color: #374151; /* Warna teks gelap */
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
        border-radius: 8px; /* Sudut membulat */
        border: 1px solid #cbd5e1; /* Border halus */
        box-sizing: border-box; 
        font-size: 14px; 
        background: #f9fafb; /* Latar belakang sedikit abu-abu */
        font-family: inherit; /* Font diseragamkan */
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
        font-weight:600; /* Dibuat lebih tebal */
        transition: background-color 0.3s, box-shadow 0.3s;
        margin-right: 10px;
    }
    
    .btn-primary { 
        background:#2563eb; 
        color:white; 
    }
    .btn-primary:hover { 
        background:#1d4ed8; 
    }
    
    .add-row {
        background: #10b981; /* Hijau yang lebih cerah */
        color: white;
        margin-bottom: 20px;
    }
    .add-row:hover {
        background: #059669;
    }

    /* Tombol Hapus Baris */
    .remove-row {
        background: #ef4444; /* Merah sama dengan del-btn */
        color: white;
        padding: 6px 10px;
        margin: 0;
        line-height: 1;
        font-size: 14px;
        font-weight: 400;
        border-radius: 6px;
    }
    .remove-row:hover {
        background: #dc2626;
    }

    /* Tabel Detail Produk */
    table { 
        width:100%; 
        border-collapse:separate; /* Menggunakan separate untuk radius */
        border-spacing: 0;
        margin-top:20px; 
        border-radius:10px; 
        overflow:hidden; 
        box-shadow:0 0 10px rgba(0,0,0,0.05);
    }
    
    thead { 
        background:#2563eb; 
        color:white; 
    }
    /* Menggunakan biru utama untuk thead */
    thead th {
        background: linear-gradient(90deg, #2563eb, #3b82f6);
        font-weight: 600;
    }

    th,td { 
        padding:12px 14px; 
        font-size:13.5px; /* Font size sedikit dikecilkan */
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

    /* Input di dalam tabel */
    #produkTable input, #produkTable select {
        padding: 8px 10px;
        border-radius: 6px;
        font-size: 13.5px;
        background: white;
        border: 1px solid #e5e7eb;
    }

    /* Penyesuaian Responsif (Opsional, tapi direkomendasikan) */
    @media (max-width: 768px) {
        .container {
            margin: 20px auto;
            padding: 20px;
        }
        th, td {
            padding: 8px 10px;
            font-size: 12px;
        }
        .btn {
            padding: 8px 12px;
            font-size: 13px;
        }
    }
    .btn-secondary {
    background: #3b82f6;
    color: white;
    }
    .btn-secondary:hover {
        background: #1e40af;
    }
    .supplier-row {
    display: flex;
    gap: 10px; 
    }

    .supplier-row select {
        flex: 1; /* supaya dropdown lebar penuh */
    }

    .add-supplier-btn {
        white-space: nowrap;
        height: 40px; /* sesuaikan tinggi tombol */
        padding: 0 14px;
        border-radius: 6px;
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
        margin-bottom: 0px;
    }
</style>
</head>
<body>

<div class="container">
    <div class="header-row">
        <h2>🛒 Form Pencatatan Pembelian</h2>
        <a href="index_admin.php?page=pengeluaran" class="back-btn">Kembali</a>
    </div>

    <form method="POST">
        <!-- Bagian Input Utama -->
        <div class="form-group">
            <label for="supplier">Supplier</label>

            <div class="supplier-row">
                <select class="form-control" id="supplier" name="supplier" required>
                    <option value="">-- Pilih Supplier --</option>
                    <?php 
                    $q = mysqli_query($conn, "SELECT * FROM supplier ORDER BY nama_supplier ASC");
                    while ($s = mysqli_fetch_assoc($q)){
                        echo "<option value='".$s['supplier_id']."'>".$s['nama_supplier']."</option>";
                    }
                    ?>
                </select>

                <button type="button" class="btn btn-secondary add-supplier-btn" onclick="showSupplierModal()">
                    + Supplier
                </button>
            </div>
        </div>

        <div class="form-group">
            <label for="invoice">No. Invoice:</label>
            <input type="text" name="invoice" id="invoice" placeholder="Masukkan nomor invoice" required>
        </div>

        <div>
            <label for="tanggal"> Tanggal:</label>
            <input type="date" name="tanggal" id="tanggal" required>
        </div>

        <div class="form-group">
            <label for="metode_pembayaran">Metode Pembayaran:</label>
            <select name="metode_pembayaran" id="metode_pembayaran">
                <option value="Tunai">Tunai</option>
                <option value="Kredit">Kredit (Tempo 30 Hari)</option>
            </select>
        </div>

        <div id="dpField" style="display:none;">
            <div class="form-group">
                <label for="dp">Uang Muka (DP):</label>
                <input type="text" name="dp" id="dp" placeholder="Masukkan jumlah DP">
            </div>
            <div class="form-group">
                <label for="keterangan">Keterangan:</label>
                <textarea name="keterangan" id="keterangan" placeholder="Tambahkan keterangan (opsional)"></textarea>
            </div>
        </div>

        <h3>🛒 Detail Produk</h3>
        <button type="button" class="btn add-row">➕ Tambah Produk</button>
        <table id="produkTable">
            <thead>
                <tr>
                    <th style="width: 30%;">Nama Produk</th>
                    <th style="width: 20%;">Kategori</th>
                    <th style="width: 10%;">Jumlah</th>
                    <th style="width: 15%;">Harga Satuan (Rp)</th>
                    <th style="width: 15%;">Subtotal</th>
                    <th style="width: 10%;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <!-- Baris default, minimal harus ada 1 -->
                <tr>
                    <td><input type="text" name="produk[]" required></td>
                    <td>
                        <select name="kategori[]" required>
                            <option value="">-- Pilih --</option>
                            <option value="Perlengkapan">Perlengkapan</option>
                            <option value="Peralatan">Peralatan</option>
                        </select>
                    </td>
                    <td><input type="number" name="jumlah[]" min="1" value="1" required></td>
                    <td><input type="text" class="harga" name="harga[]" value="0" required></td>
                    <td><input type="text" class="subtotal" value="Rp 0" readonly></td>
                    <td><button type="button" class="remove-row">🗑️</button></td>
                </tr>
            </tbody>
        </table>

        <button type="submit" name="simpan" class="btn btn-primary">💾 Simpan Transaksi Pembelian</button>
    </form>
</div>


<div id="supplierModal" 
     style="display:none; position:fixed; top:0; left:0; width:100%; height:100%;
     background:rgba(0,0,0,0.5); padding-top:100px; z-index:9999;">

    <div style="margin:auto; background:white; width:400px; padding:20px; 
        border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.3);">
        
        <h3 style="margin-top:0;">Tambah Supplier</h3>

        <label>Nama Supplier</label>
        <input type="text" id="supplier_nama" 
               style="width:100%; padding:10px; margin-bottom:10px; border-radius:6px;">
        
        <label>Alamat</label>
        <input type="text" id="supplier_alamat" 
               style="width:100%; padding:10px; margin-bottom:10px; border-radius:6px;">

        <label>Nomor Telephone</label>
        <input type="text" id="supplier_telepon" 
               style="width:100%; padding:10px; margin-bottom:10px; border-radius:6px;">

        <button onclick="simpanSupplier()" 
                class="btn btn-primary" style="width:100%; margin-top:10px;">
            Simpan Supplier
        </button>

        <button onclick="closeSupplierModal()" 
                class="btn" style="margin-top:10px; width:100%;">
            Batal
        </button>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const metodeSelect = document.getElementById('metode_pembayaran');
    const dpField = document.getElementById('dpField');
    const dpInput = document.getElementById('dp');
    const produkTableBody = document.querySelector('#produkTable tbody');
    const addRowButton = document.querySelector('.add-row');

    /* ------------------------------------------------------------------
       1. SHOW / HIDE DP FIELD
    ------------------------------------------------------------------ */
    dpField.style.display = (metodeSelect.value === 'Kredit') ? 'block' : 'none';

    metodeSelect.addEventListener('change', function() {
        dpField.style.display = (this.value === 'Kredit') ? 'block' : 'none';
        if (this.value === 'Tunai') {
            dpInput.value = '';
        }
    });

    /* ------------------------------------------------------------------
       2. ROW PRODUK BARU
    ------------------------------------------------------------------ */
    function createNewRow() {
        const row = document.createElement('tr');
        row.innerHTML = `
            <td><input type="text" name="produk[]" required></td>

            <td>
                <select name="kategori[]" required>
                    <option value="">-- Pilih --</option>
                    <option value="Perlengkapan">Perlengkapan</option>
                    <option value="Peralatan">Peralatan</option>
                </select>
            </td>

            <td><input type="number" name="jumlah[]" min="1" value="1" required></td>

            <td><input type="text" class="harga" name="harga[]" value="Rp 0" required></td>

            <td><input type="text" class="subtotal" value="Rp 0" readonly></td>

            <td><button type="button" class="remove-row">🗑️</button></td>
        `;
        return row;
    }

    addRowButton.addEventListener('click', function() {
        produkTableBody.appendChild(createNewRow());
    });

    /* ------------------------------------------------------------------
       3. REMOVE ROW
    ------------------------------------------------------------------ */
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-row')) {
            if (produkTableBody.children.length > 1) {
                e.target.closest('tr').remove();
            }
        }
    });

    /* ------------------------------------------------------------------
       4. FUNGSI FORMAT RUPIAH
    ------------------------------------------------------------------ */
    function toAngka(rp) {
        return Number(rp.replace(/[^0-9]/g, ''));
    }

    function formatRp(angka) {
        return "Rp " + angka.toLocaleString("id-ID");
    }

    /* ------------------------------------------------------------------
       5. EVENT INPUT : HARGA & JUMLAH → SUBTOTAL
    ------------------------------------------------------------------ */
    document.addEventListener("input", function(e) {

        // FORMAT HARGA
        if (e.target.classList.contains("harga")) {

            let angka = toAngka(e.target.value);
            if (isNaN(angka)) angka = 0;

            e.target.value = formatRp(angka);

            const row = e.target.closest('tr');
            hitungSubtotal(row);
        }

        // FORMAT JUMLAH
        if (e.target.name === "jumlah[]") {
            const row = e.target.closest("tr");
            hitungSubtotal(row);
        }
    });

    /* ------------------------------------------------------------------
       6. HITUNG SUBTOTAL
    ------------------------------------------------------------------ */
    function hitungSubtotal(row) {
        const jumlah = parseInt(row.querySelector('input[name="jumlah[]"]').value) || 0;
        const harga = toAngka(row.querySelector('.harga').value) || 0;

        const subtotal = jumlah * harga;

        row.querySelector('.subtotal').value = formatRp(subtotal);
    }

    /* ------------------------------------------------------------------
       7. FORMAT DP (UANG MUKA)
    ------------------------------------------------------------------ */
    dpInput.addEventListener("input", function () {
        let angka = toAngka(this.value);
        if (!angka) angka = 0;
        this.value = formatRp(angka);
    });

});

function showSupplierModal() {
    document.getElementById('supplierModal').style.display = 'block';
}

function closeSupplierModal() {
    document.getElementById('supplierModal').style.display = 'none';
}

function simpanSupplier() {
    const nama = document.getElementById("supplier_nama").value.trim();
    const alamat = document.getElementById("supplier_alamat").value.trim();
    const telepon = document.getElementById("supplier_telepon").value.trim();

    if (nama === "") {
        alert("Nama supplier tidak boleh kosong!");
        return;
    }

    fetch("simpan_supplier.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: 
            "nama_supplier=" + encodeURIComponent(nama) +
            "&alamat=" + encodeURIComponent(alamat) +
            "&telepon=" + encodeURIComponent(telepon)
    })
    .then(res => res.text())
    .then(response => {
        alert("Supplier berhasil ditambahkan!");
        location.reload();
    });
}


</script>
</body>
</html>
