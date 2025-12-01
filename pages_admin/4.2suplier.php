<?php
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token'];

// Handle actions: add, edit, delete
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Check CSRF for actions that modify data
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Token invalid. Coba lagi.";
    } else {
        if ($action === 'add_supplier') {
            $name = trim($_POST['name'] ?? ''); // nama_supplier
            $address = trim($_POST['address'] ?? ''); // alamat
            $phone = trim($_POST['phone'] ?? ''); // telepon
            
            if ($name === '') $errors[] = "Nama Supplier wajib diisi.";

            if (empty($errors)) {
                // INSERT query untuk tabel supplier (nama_supplier, alamat, telepon)
                $stmt = $koneksi->prepare("INSERT INTO supplier (nama_supplier, alamat, telepon) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $name, $address, $phone);
                
                if ($stmt->execute()) {
                    $success = "✅ Supplier berhasil ditambahkan.";
                    // refresh token
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
                    $csrf_token = $_SESSION['csrf_token'];
                } else {
                    $errors[] = "Gagal menyimpan data: " . $stmt->error;
                }
                $stmt->close();
            }
        } elseif ($action === 'edit_supplier') {
            $id = intval($_POST['id_supplier'] ?? 0); // supplier_id
            $name = trim($_POST['name'] ?? ''); // nama_supplier
            $address = trim($_POST['address'] ?? ''); // alamat
            $phone = trim($_POST['phone'] ?? ''); // telepon

            if ($id <= 0) $errors[] = "ID supplier tidak valid.";
            if ($name === '') $errors[] = "Nama Supplier wajib diisi.";

            if (empty($errors)) {
                // UPDATE query untuk tabel supplier
                $stmt = $koneksi->prepare("UPDATE supplier SET nama_supplier = ?, alamat = ?, telepon = ? WHERE supplier_id = ?");
                $stmt->bind_param("sssi", $name, $address, $phone, $id);
                
                if ($stmt->execute()) {
                    $success = "✅ Data supplier berhasil diperbarui.";
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
                    $csrf_token = $_SESSION['csrf_token'];
                } else {
                    $errors[] = "Gagal update data: " . $stmt->error;
                }
                $stmt->close();
            }
        } elseif ($action === 'delete_supplier') {
            // Delete via POST (fallback for form delete)
            $id = intval($_POST['id_supplier'] ?? 0);
            if ($id <= 0) $errors[] = "ID supplier tidak valid.";
            if (empty($errors)) {
                $stmt = $koneksi->prepare("DELETE FROM supplier WHERE supplier_id = ?");
                $stmt->bind_param("i", $id);
                if ($stmt->execute()) {
                    $success = "✅ Supplier berhasil dihapus.";
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
                    $csrf_token = $_SESSION['csrf_token'];
                } else {
                    $errors[] = "Gagal menghapus data: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// Jika DELETE dikirim via fetch JSON (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_CONTENT_TYPE']) && strpos($_SERVER['HTTP_CONTENT_TYPE'], 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'msg' => 'Invalid JSON']);
        exit;
    }
    $action = $input['action'] ?? '';
    if ($action === 'delete_supplier') {
        $token = $input['csrf_token'] ?? '';
        if ($token !== $_SESSION['csrf_token']) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'Token tidak valid']);
            exit;
        }
        $id = intval($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'ID tidak valid']);
            exit;
        }
        $stmt = $koneksi->prepare("DELETE FROM supplier WHERE supplier_id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            // update token to avoid double-delete
            $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
            echo json_encode(['ok' => true, 'msg' => 'Supplier dihapus']);
        } else {
            echo json_encode(['ok' => false, 'msg' => 'Gagal menghapus: '.$stmt->error]);
        }
        $stmt->close();
        exit;
    }
}

// Ambil list supplier (support filter via GET ?q=)
$q = trim($_GET['q'] ?? '');
$current_page = htmlspecialchars($_GET['page'] ?? 'master'); 

$params = [];
// SELECT query untuk tabel supplier (hanya kolom yang relevan)
$sql = "SELECT supplier_id, nama_supplier, alamat, telepon, created_at FROM supplier";
if ($q !== '') {
    // Cari berdasarkan nama_supplier
    $sql .= " WHERE LOWER(nama_supplier) LIKE ?";
    $params[] = '%' . strtolower($q) . '%';
} 

$sql .= " ORDER BY supplier_id DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($koneksi, $sql);
    $types = "s"; // Hanya ada satu parameter string
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($koneksi, $sql);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Master Supplier</title>
<style>
    body { font-family: 'Segoe UI', Tahoma, sans-serif; background-color: #f4f6f9; margin:0; padding:0; }
    .container { width: calc(97% - 280px); margin:40px 20px; padding:30px; background:white; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); margin-left: 290px;}
    h2 { color:#1e293b; margin-bottom:6px; }
    .sub { color:gray; margin-bottom:12px; }
    .header-action { display:flex; gap:12px; align-items:center; margin-bottom:18px; }
    .btn { padding:8px 14px; border:none; border-radius:8px; cursor:pointer; font-size:14px; font-weight:500; }
    .btn-primary { background:#2563eb; color:white; }
    .btn-ghost { background:transparent; border:1px solid #d1d5db; color:#374151; }
    .filter-input { padding:8px 10px; border-radius:8px; border:1px solid #cbd5e1; }
    .alert { padding:8px 14px; border-radius:8px; font-size:13px; margin-top:10px; }
    .alert.success { background:#e6fffa; color:#047857; border:1px solid #99f6e4; }
    .alert.error { background:#fff0f0; color:#b91c1c; border:1px solid #fecaca; }

    table { width:100%; border-collapse:collapse; border-radius:10px; overflow:hidden; box-shadow:0 0 10px rgba(0,0,0,0.05); }
    thead { background:linear-gradient(90deg,#2563eb,#3b82f6); color:white; }
    th,td { padding:12px 14px; font-size:14px; text-align:left; vertical-align:top; }
    tbody tr:nth-child(even){ background:#f9fafb; }
    tbody tr:hover { background:#eff6ff; transition:.2s; }
    .actions { display:flex; gap:8px; }
    .small-btn { padding:6px 10px; border-radius:8px; font-size:13px; cursor:pointer; }
    .edit-btn { background:#06b6d4; color:white; border:none; }
    .del-btn { background:#ef4444; color:white; border:none; }

    /* modal */
    .modal { position:fixed; inset:0; background:rgba(0,0,0,0.35); display:flex; align-items:center; justify-content:center; visibility:hidden; opacity:0; transition:.2s; z-index:1000; }
    .modal[aria-hidden="false"] { visibility:visible; opacity:1; }
    .modal-content { background:white; border-radius:12px; padding:20px; width:520px; max-width:95%; box-shadow:0 8px 24px rgba(0,0,0,0.2); position:relative; }
    .modal-close { position:absolute; top:8px; right:10px; font-size:22px; border:none; background:transparent; cursor:pointer; }
    .form-row { margin-bottom:12px; display:flex; flex-direction:column; }
    .form-row label { font-size:13px; color:#475569; margin-bottom:6px; }
    .form-row input, .form-row textarea { padding:10px; border:1px solid #cbd5e1; border-radius:8px; font-size:14px; background:#f9fafb; font-family: inherit; }
    .form-row input:focus, .form-row textarea:focus { border-color:#2563eb; background:white; box-shadow:0 0 0 3px rgba(37,99,235,0.12); outline:none; }
</style>

</head>
<body>
    <div class="container">
        <h2>🚚 Master Supplier</h2>
        <p class="sub">Daftar seluruh supplier (pemasok) yang terdaftar dalam sistem.</p>

        <div class="header-action">
            <button id="btnAddSupplier" class="btn btn-primary">+ Tambah Supplier</button>

            <form id="filterForm" method="GET" style="display:flex; gap:8px; align-items:center; margin-left:auto;">
                <input type="hidden" name="page" value="<?= htmlspecialchars($current_page) ?>"> 
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari nama supplier..." class="filter-input">
                <button type="submit" class="btn btn-ghost">🔍 Cari</button>
                <button type="button" id="btnReset" class="btn btn-ghost">Reset</button>
            </form>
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
                    <th>No</th>
                    <th>Nama Supplier</th>
                    <th>Alamat</th>
                    <th>Telepon</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!$result || mysqli_num_rows($result) == 0) {
                    echo '<tr><td colspan="6" style="text-align:center; color:gray;">' . ($q ? 'Tidak ada supplier yang cocok dengan kata kunci "' . htmlspecialchars($q) . '".' : 'Belum ada data supplier.') . '</td></tr>';
                } else {
                    $no = 1;
                    while ($c = mysqli_fetch_assoc($result)) {
                        $id = (int)$c['supplier_id'];
                        $name = htmlspecialchars($c['nama_supplier']);
                        $address = nl2br(htmlspecialchars($c['alamat']));
                        $phone = htmlspecialchars($c['telepon']);
                        $created = htmlspecialchars($c['created_at'] ?? '-'); // Handle created_at just in case
                        
                        // Data attributes untuk Edit (perhatikan penggunaan 'name', 'address', 'phone' untuk JS)
                        echo "<tr>
                            <td>{$no}</td>
                            <td>{$name}</td>
                            <td>{$address}</td>
                            <td>{$phone}</td>
                            <td>{$created}</td>
                            <td>
                                <div class='actions'>
                                    <button class='small-btn edit-btn' data-id='{$id}' data-name=\"" . htmlspecialchars($c['nama_supplier'], ENT_QUOTES) . "\" data-address=\"" . htmlspecialchars($c['alamat'], ENT_QUOTES) . "\" data-phone=\"" . htmlspecialchars($c['telepon'], ENT_QUOTES) . "\">Edit</button>
                                    <button class='small-btn del-btn' data-id='{$id}'>Hapus</button>
                                </div>
                            </td>
                        </tr>";
                        $no++;
                    }
                }
                ?>
            </tbody>
        </table>
    </div>

    <div id="modal" class="modal" aria-hidden="true">
        <div class="modal-content">
            <button class="modal-close" id="closeModal">&times;</button>
            <h3 id="modalTitle">Tambah Supplier Baru</h3>
            <form method="POST" id="supplierForm">
                <input type="hidden" name="action" id="formAction" value="add_supplier">
                <input type="hidden" name="id_supplier" id="id_supplier" value="">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="form-row">
                    <label>Nama Supplier</label>
                    <input type="text" name="name" id="name" required>
                </div>
                <div class="form-row">
                    <label>Alamat</label>
                    <textarea name="address" id="address" rows="3"></textarea>
                </div>
                <div class="form-row">
                    <label>Telepon</label>
                    <input type="text" name="phone" id="phone">
                </div>
                <!-- Menghapus field Email dan Catatan sesuai struktur tabel Supplier -->

                <div style="text-align:right; margin-top:14px;">
                    <button type="button" class="btn btn-ghost" id="cancelBtn">Batal</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Simpan</button>
                </div>
            </form>
        </div>
    </div>

<script>
    // Modal handling
    const modal = document.getElementById('modal');
    const openBtn = document.getElementById('btnAddSupplier');
    const closeBtn = document.getElementById('closeModal');
    const cancelBtn = document.getElementById('cancelBtn');
    const modalTitle = document.getElementById('modalTitle');
    const formAction = document.getElementById('formAction');
    const idSupplierInput = document.getElementById('id_supplier');
    const supplierForm = document.getElementById('supplierForm');

    function openModal() {
        modal.setAttribute('aria-hidden', 'false');
    }
    function closeModal() {
        modal.setAttribute('aria-hidden', 'true');
        // reset form to default add
        modalTitle.textContent = 'Tambah Supplier Baru';
        formAction.value = 'add_supplier';
        idSupplierInput.value = '';
        supplierForm.reset();
    }

    openBtn.onclick = () => {
        formAction.value = 'add_supplier';
        modalTitle.textContent = 'Tambah Supplier Baru';
        idSupplierInput.value = '';
        supplierForm.reset();
        openModal();
    };
    closeBtn.onclick = closeModal;
    cancelBtn.onclick = closeModal;
    modal.onclick = e => { if (e.target === modal) closeModal(); };

    // Edit buttons
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name || '';
            const address = this.dataset.address || '';
            const phone = this.dataset.phone || '';

            formAction.value = 'edit_supplier';
            idSupplierInput.value = id;
            modalTitle.textContent = 'Edit Supplier';
            document.getElementById('name').value = name;
            document.getElementById('address').value = address;
            document.getElementById('phone').value = phone;

            openModal();
        });
    });

    // Delete buttons (AJAX) - Menggunakan confirm karena di Canvas tidak bisa menggunakan custom modal pengganti
    document.querySelectorAll('.del-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            if (!confirm('Yakin ingin menghapus supplier ini? Tindakan ini tidak dapat dibatalkan.')) return;
            
            const payload = {
                action: 'delete_supplier',
                id: parseInt(id, 10),
                csrf_token: '<?= htmlspecialchars($csrf_token) ?>'
            };
            
            fetch(location.href, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(r => r.json())
            .then(res => {
                if (res.ok) {
                    // reload page supaya daftar terupdate
                    location.href = location.pathname + location.search;
                } else {
                    // Menggunakan alert sebagai pengganti alert()
                    console.error('Gagal menghapus:', res.msg || 'error');
                    alert('Gagal menghapus: ' + (res.msg || 'error'));
                }
            })
            .catch(err => {
                 console.error('Terjadi kesalahan:', err);
                 alert('Terjadi kesalahan: ' + err);
            });
        });
    });

    // Perbaikan Logika Tombol Reset
    document.getElementById('btnReset').addEventListener('click', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const pageParam = urlParams.get('page'); 

        let newUrl = window.location.pathname;
        
        // Mempertahankan parameter 'page' saat mereset filter 'q'
        if (pageParam) {
            newUrl += '?page=' + encodeURIComponent(pageParam);
        }
        
        window.location.href = newUrl;
    });
</script>
</body>
</html>