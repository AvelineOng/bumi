<?php
// Pastikan koneksi dan sesi dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Assume 'koneksi.php' contains the $koneksi object
include 'koneksi.php'; 

$errors = [];
$success = '';

// --- FUNGSI POST (Hanya untuk Tambah Akun) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Catatan: Dalam kode ini, saya tidak menyertakan CSRF token seperti file customer
    // karena file Akun original Anda tidak memilikinya. Jika Anda ingin menambahkannya,
    // Anda bisa mengadaptasi kode CSRF dari file Customer.

    if ($action === 'add_akun') {
        // Sanitasi input
        $kode_akun = trim($_POST['kode_akun'] ?? '');
        $nama_akun = trim($_POST['nama_akun'] ?? '');
        // Pastikan saldo adalah float, default 0
        $saldo = floatval($_POST['saldo'] ?? 0); 
        
        if (empty($kode_akun)) $errors[] = "Kode Akun wajib diisi.";
        if (empty($nama_akun)) $errors[] = "Nama Akun wajib diisi.";

        if (empty($errors)) {
            // Gunakan prepared statement untuk keamanan
            $stmt = $koneksi->prepare("INSERT INTO akun (kode_akun, nama_akun, saldo) VALUES (?, ?, ?)");
            $stmt->bind_param("ssd", $kode_akun, $nama_akun, $saldo);
            
            if ($stmt->execute()) {
                $success = "✅ Akun '{$nama_akun}' berhasil ditambahkan.";
            } else {
                $errors[] = "Gagal menambahkan akun: " . $stmt->error;
            }
            $stmt->close();
        }
    }
    // Jika ada aksi edit/delete, letakkan logikanya di sini
}

// --- AMBIL DATA AKUN ---
// (Tidak ada filter seperti di master customer, hanya ambil semua data)
$sql = "SELECT kode_akun, nama_akun, saldo FROM akun ORDER BY kode_akun ASC";
$result = mysqli_query($koneksi, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Master Akun</title>
<style>
    /* Mengadopsi style dari Master Customer */
    body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f6f9; margin:0; padding:0; }
    /* Memperluas container agar terlihat seperti halaman utama */
    .container { width: calc(97% - 280px); margin:40px 20px; padding:30px; background:white; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); margin-left: 290px;} 
    h2 { color:#1e293b; margin-bottom:6px; }
    .sub { color:gray; margin-bottom:12px; }
    .header-action { display:flex; gap:12px; align-items:center; margin-bottom:18px; }
    
    /* Button Styles */
    .btn { padding:8px 14px; border:none; border-radius:8px; cursor:pointer; font-size:14px; font-weight:500; transition: background-color 0.2s; }
    .btn-primary { 
        background:#2563eb; 
        color:white; 
    }
    .btn-primary:hover {
        background:#1d4ed8;
    }
    .btn-ghost { background:transparent; border:1px solid #d1d5db; color:#374151; }
    .btn-ghost:hover {
        background:#f3f4f6;
    }

    /* Alert Styles */
    .alert { padding:8px 14px; border-radius:8px; font-size:13px; margin-bottom:20px; }
    .alert.success { background:#e6fffa; color:#047857; border:1px solid #99f6e4; }
    .alert.error { background:#fff0f0; color:#b91c1c; border:1px solid #fecaca; }

    /* Table Styles */
    table { width:100%; border-collapse:collapse; border-radius:10px; overflow:hidden; box-shadow:0 0 10px rgba(0,0,0,0.05); }
    thead { background:linear-gradient(90deg,#2563eb,#3b82f6); color:white; }
    th,td { padding:12px 14px; font-size:14px; text-align:left; vertical-align:top; }
    tbody tr:nth-child(even){ background:#f9fafb; }
    tbody tr:hover { background:#eff6ff; transition:.2s; }
    
    /* Action Buttons in Table */
    .actions { display:flex; gap:8px; }
    .small-btn { padding:6px 10px; border-radius:8px; font-size:13px; cursor:pointer; border:none; transition: background-color 0.2s; }
    .edit-btn { background:#06b6d4; color:white; } /* Cyan color */
    .edit-btn:hover { background:#0891b2; }
    .del-btn { background:#ef4444; color:white; } /* Red color */
    .del-btn:hover { background:#dc2626; }
    
    /* Modal Styles (Sesuai Master Customer) */
    .modal { position:fixed; inset:0; background:rgba(0,0,0,0.35); display:flex; align-items:center; justify-content:center; visibility:hidden; opacity:0; transition:.2s; z-index:1000; }
    .modal[aria-hidden="false"] { visibility:visible; opacity:1; }
    .modal-content { background:white; border-radius:12px; padding:20px 30px; width:450px; max-width:95%; box-shadow:0 8px 24px rgba(0,0,0,0.2); position:relative; }
    .modal-close { position:absolute; top:8px; right:10px; font-size:22px; border:none; background:transparent; cursor:pointer; color:#94a3b8; }
    .modal-close:hover { color:#475569; }
    
    /* Form Styles */
    .form-row { margin-bottom:12px; display:flex; flex-direction:column; }
    .form-row label { font-size:13px; color:#475569; margin-bottom:6px; font-weight:500; }
    .form-row input, .form-row textarea { 
        padding:10px; 
        border:1px solid #cbd5e1; 
        border-radius:8px; 
        font-size:14px; 
        background:white; /* Biar lebih clean */
    }
    .form-row input:focus, .form-row textarea:focus { 
        border-color:#2563eb; 
        box-shadow:0 0 0 2px rgba(37,99,235,0.12); 
        outline:none; 
    }
</style>
</head>
<body>
    <div class="container">
        <h2>💰 Master Akun</h2>
        <p class="sub">Daftar seluruh akun (Chart of Accounts) yang digunakan dalam pembukuan.</p>

        <div class="header-action">
            <button id="btnAddAkun" class="btn btn-primary">+ Tambah Akun</button>

            <!-- Menghapus form filter/cari karena tidak ada logic pencarian di file Akun original -->
        </div>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="alert error"><?= htmlspecialchars(implode(' | ', $errors)) ?></div>
        <?php endif; ?>

        <table>
            <thead>
                <tr>
                    <th>Kode Akun</th>
                    <th>Nama Akun</th>
                    <th style="text-align:right;">Saldo</th>
                    <th style="text-align: center;"> Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!$result || mysqli_num_rows($result) == 0) {
                    echo '<tr><td colspan="4" style="text-align:center; color:gray;">Belum ada data akun.</td></tr>';
                } else {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $kode = htmlspecialchars($row['kode_akun']);
                        $nama = htmlspecialchars($row['nama_akun']);
                        $saldo = number_format((float)$row['saldo'], 2, ',', '.'); // Format saldo
                        $raw_saldo = (float)$row['saldo'];
                        
                        // Gunakan kode_akun sebagai ID untuk aksi
                        echo "<tr>
                            <td>{$kode}</td>
                            <td>{$nama}</td>
                            <td style='text-align:right;'>Rp {$saldo}</td>
                            <td>
                                <div class='actions' style='justify-content: center;'>
                                    <!-- Tombol Edit dan Hapus (hanya placeholder visual) -->
                                    <button class='small-btn edit-btn' data-kode='{$kode}' data-nama='{$nama}' data-saldo='{$raw_saldo}'>Edit</button>
                                    <button class='small-btn del-btn' data-kode='{$kode}'>Hapus</button>
                                </div>
                            </td>
                        </tr>";
                    }
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- Modal Form (Menggantikan Popup lama) -->
    <div id="modalAkun" class="modal" aria-hidden="true">
        <div class="modal-content">
            <button class="modal-close" id="closeModalAkun">&times;</button>
            <h3 id="modalAkunTitle">Tambah Akun Baru</h3>
            <form method="POST" id="akunForm">
                <input type="hidden" name="action" id="formAkunAction" value="add_akun">
                <input type="hidden" name="old_kode_akun" id="old_kode_akun" value=""> 

                <div class="form-row">
                    <label>Kode Akun</label>
                    <input type="text" name="kode_akun" id="kode_akun" required>
                </div>
                <div class="form-row">
                    <label>Nama Akun</label>
                    <input type="text" name="nama_akun" id="nama_akun" required>
                </div>
                <div class="form-row">
                    <label>Saldo Awal</label>
                    <input type="number" step="0.01" name="saldo" id="saldo" value="0">
                </div>

                <div style="text-align:right; margin-top:20px;">
                    <button type="button" class="btn btn-ghost" id="cancelAkunBtn">Batal</button>
                    <button type="submit" class="btn btn-primary" id="submitAkunBtn">Simpan</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Modal handling (Diadaptasi dari Master Customer)
    const modal = document.getElementById('modalAkun');
    const openBtn = document.getElementById('btnAddAkun');
    const closeBtn = document.getElementById('closeModalAkun');
    const cancelBtn = document.getElementById('cancelAkunBtn');
    const modalTitle = document.getElementById('modalAkunTitle');
    const formAction = document.getElementById('formAkunAction');
    const kodeAkunInput = document.getElementById('kode_akun');
    const namaAkunInput = document.getElementById('nama_akun');
    const saldoInput = document.getElementById('saldo');
    const submitBtn = document.getElementById('submitAkunBtn');
    const akunForm = document.getElementById('akunForm');

    function openModal() {
        modal.setAttribute('aria-hidden', 'false');
    }
    
    function closeModal() {
        modal.setAttribute('aria-hidden', 'true');
        // reset form to default add
        modalTitle.textContent = 'Tambah Akun Baru';
        formAction.value = 'add_akun';
        akunForm.reset();
        submitBtn.textContent = 'Simpan';
    }

    // Event listeners for modal control
    openBtn.onclick = () => {
        formAction.value = 'add_akun';
        modalTitle.textContent = 'Tambah Akun Baru';
        akunForm.reset();
        submitBtn.textContent = 'Simpan';
        openModal();
    };
    closeBtn.onclick = closeModal;
    cancelBtn.onclick = closeModal;
    modal.onclick = e => { if (e.target === modal) closeModal(); };

    // Placeholder Edit buttons functionality (hanya mengisi form, tanpa logic PHP)
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Data diambil dari atribut data-* di tombol
            const kode = this.dataset.kode;
            const nama = this.dataset.nama;
            const saldo = this.dataset.saldo;

            formAction.value = 'edit_akun'; // Set aksi ke edit
            modalTitle.textContent = 'Edit Akun: ' + kode;
            
            // Isi form
            kodeAkunInput.value = kode;
            namaAkunInput.value = nama;
            saldoInput.value = saldo;
            submitBtn.textContent = 'Perbarui';

            openModal();
            
            // Catatan: Jika ingin Edit berfungsi, Anda harus membuat logic PHP untuk 'edit_akun'
            // dan menangkap input 'kode_akun' yang lama dan baru (jika kode akun bisa diganti).
        });
    });

    // Placeholder Delete buttons (menggunakan konfirmasi sederhana)
    document.querySelectorAll('.del-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const kode = this.dataset.kode;
            if (confirm('Yakin ingin menghapus Akun Kode ' + kode + '? Tindakan ini tidak dapat dibatalkan.')) {
                // Catatan: Jika ingin Hapus berfungsi, Anda harus membuat logic PHP untuk aksi delete.
                // Saat ini hanya menampilkan konfirmasi.
                // Anda bisa mengadaptasi metode fetch JSON dari Master Customer jika ingin menghapus via AJAX.
                // Contoh: window.location.href = 'master_akun.php?action=delete&kode=' + kode;
                alert('Fungsi Hapus (untuk kode ' + kode + ') belum diimplementasikan di sisi server.');
            }
        });
    });
</script>

</body>
</html>