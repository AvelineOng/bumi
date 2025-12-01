<?php
include 'koneksi.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$email = $_SESSION['email'] ?? '';
$nama_user = explode('@', $email)[0];

// ==== TAMBAH PRODUK ====
if (isset($_POST['simpan_produk'])) {
    $nama_produk = $_POST['nama_produk'];
    $kategori = $_POST['kategori_produk'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    $gambar = null;
    if (!empty($_FILES['gambar']['tmp_name'])) {
        $gambar = addslashes(file_get_contents($_FILES['gambar']['tmp_name']));
    }

    $sql = "INSERT INTO produk (nama_produk, kategori_produk, harga, stok, gambar) 
            VALUES ('$nama_produk', '$kategori', '$harga', '$stok', '$gambar')";
    mysqli_query($koneksi, $sql);
    echo "<script>window.location.href='index_admin.php?page=daftar_produk';</script>";
    exit;
}

// ==== UPDATE PRODUK ====
if (isset($_POST['update_produk'])) {
    $id = $_POST['id_produk'];
    $nama = $_POST['nama_produk'];
    $kategori = $_POST['kategori_produk'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    if (!empty($_FILES['gambar']['tmp_name'])) {
        $gambar = addslashes(file_get_contents($_FILES['gambar']['tmp_name']));
        $query = "UPDATE produk SET nama_produk='$nama', kategori_produk='$kategori', harga='$harga', stok='$stok', gambar='$gambar' WHERE id_produk='$id'";
    } else {
        $query = "UPDATE produk SET nama_produk='$nama', kategori_produk='$kategori', harga='$harga', stok='$stok' WHERE id_produk='$id'";
    }

    mysqli_query($koneksi, $query);
    echo "<script>window.location.href='index_admin.php?page=daftar_produk';</script>";
    exit;
}

// ==== HAPUS PRODUK ====
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $delete = mysqli_query($koneksi, "DELETE FROM produk WHERE id_produk='$id'");
    if ($delete) {
        echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <script>
        Swal.fire({
            title: 'Berhasil!',
            text: 'Produk berhasil dihapus dari database.',
            icon: 'success',
            confirmButtonText: 'OK'
        }).then(()=>{ window.location.href='index_admin.php?page=daftar_produk'; });
        </script>";
        exit;
    } else {
        echo '<script>alert("Gagal menghapus produk: ' . mysqli_error($koneksi) . '");</script>';
    }
}

// ==== AMBIL DATA PRODUK ====
$result = mysqli_query($koneksi, "SELECT * FROM produk ORDER BY id_produk DESC");
?>

<!-- ========================= HTML FULL STRUCTURE ========================= -->

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Produk</title>

    <!-- libraries -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* ====== CSS KAMU TADI ====== */
        .produk-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-top: 20px; }
        .item-card { background: #fff; border-radius: 14px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); padding: 16px; text-align: center; transition: .2s; }
        .item-card:hover { transform: translateY(-4px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .produk-img { width: 100%; height: 160px; object-fit: cover; border-radius: 10px; }

        .btn, .btn-secondary, .btn-delete {
            border: none; padding: 8px 14px; border-radius: 8px;
            cursor: pointer; font-weight: bold; transition: .2s;
        }
        .btn { background: #007bff; color: white; }
        .btn:hover { background: #005dc5; }
        .btn-secondary { background: #e5e7eb; color: black; }
        .btn-secondary:hover { background: #d1d5db; }
        .btn-delete { background: #ef4444; color: white; }
        .btn-delete:hover { background: #dc2626; }

        .btn-group { display: flex; justify-content: center; gap: 8px; margin-top: 10px; }

        /* Modal */
        .modal { position: fixed; inset: 0; display: none; justify-content: center; align-items: center; background: rgba(0,0,0,0.5); z-index: 999; }
        .modal-content { width: 480px; padding: 20px; background: white; border-radius: 12px; }
        .input { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 6px; margin-top: 4px; }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 14px; }
    </style>

</head>
<body>

<main class="main">
    <div class="header">
        <h2>Manajemen Produk</h2>
        <div style="background:#fff;padding:8px 20px;border-radius:30px;box-shadow:0 2px 5px rgba(0,0,0,0.1);">
            👋 Hi, <b><?= $nama_user ?></b>
        </div>
    </div>

    <section class="card">
        <h3 style="display:flex;justify-content:space-between;align-items:center;">
            Daftar Produk
            <button class="btn" onclick="showAddModal()">+ Tambah Produk</button>
        </h3>

        <div class="produk-grid">
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="item-card">
                <img src="data:image/jpeg;base64,<?= base64_encode($row['gambar']) ?>" class="produk-img">
                <h4><?= htmlspecialchars($row['nama_produk']) ?></h4>
                <p><?= htmlspecialchars($row['kategori_produk']) ?></p>
                <p>Stok: <?= $row['stok'] ?></p>
                <p class="harga">Rp<?= number_format($row['harga'], 0, ',', '.') ?></p>

                <div class="btn-group">
                    <button class="btn-secondary"
                        onclick="editProduk(<?= $row['id_produk'] ?>,'<?= addslashes($row['nama_produk']) ?>','<?= addslashes($row['kategori_produk']) ?>',<?= $row['harga'] ?>,<?= $row['stok'] ?>)">
                        ✏️ Edit
                    </button>
                    <button class="btn-delete" onclick="hapusProduk(<?= $row['id_produk'] ?>)">🗑 Hapus</button>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </section>
</main>

<!-- ========== MODAL ========== -->
<div class="modal" id="productModal">
    <div class="modal-content">
        <h3 id="modalTitle">Tambah Produk</h3>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="id_produk" id="id_produk">

            <label>Nama Produk</label>
            <input type="text" name="nama_produk" id="nama_produk" class="input" required>

            <label>Kategori</label>
            <input type="text" name="kategori_produk" id="kategori_produk" class="input" required>

            <label>Harga</label>
            <input type="number" name="harga" id="harga" class="input" required>

            <label>Stok</label>
            <input type="number" name="stok" id="stok" class="input" required>

            <label>Gambar Produk</label>
            <input type="file" name="gambar" class="input" accept="image/*">

            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal()">Batal</button>
                <button type="submit" id="submitBtn" name="simpan_produk" class="btn">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('modalTitle').innerText = "Tambah Produk";
    document.getElementById('submitBtn').name = "simpan_produk";
    document.getElementById('productModal').style.display = 'flex';
}

function editProduk(id, nama, kategori, harga, stok) {
    document.getElementById('modalTitle').innerText = "Edit Produk";
    document.getElementById('submitBtn').name = "update_produk";

    document.getElementById('id_produk').value = id;
    document.getElementById('nama_produk').value = nama;
    document.getElementById('kategori_produk').value = kategori;
    document.getElementById('harga').value = harga;
    document.getElementById('stok').value = stok;

    document.getElementById('productModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('productModal').style.display = 'none';
}

function hapusProduk(id) {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: "Data produk akan dihapus dari database!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Ya, hapus',
        cancelButtonText: 'Batal'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = "index_admin.php?page=daftar_produk&hapus=" + id;
        }
    });
}
</script>

</body>
</html>
