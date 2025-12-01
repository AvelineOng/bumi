<?php
include 'koneksi.php';

$success = "";
$errors = [];

// Jika role disimpan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $role = $_POST['role'];

    $q = "UPDATE users SET role='$role' WHERE id='$id'";
    if (mysqli_query($conn, $q)) {
        $success = "Role berhasil diperbarui.";
    } else {
        $errors[] = "Gagal update role.";
    }
}

// Ambil daftar user
$result = mysqli_query($conn, "SELECT * FROM users ORDER BY email ASC");

?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kelola Role User</title>

<style>
body { font-family:'Segoe UI'; background:#f4f6f9; margin:0; padding:0; }
.container { 
    width: calc(97% - 280px); 
    margin:40px 20px; 
    padding:30px; 
    background:white; 
    border-radius:12px; 
    box-shadow:0 4px 12px rgba(0,0,0,0.1); 
    margin-left:290px; 
}
h2 { color:#1e293b; }
.sub { color:gray; margin-bottom:12px; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
thead { background:linear-gradient(90deg,#2563eb,#3b82f6); color:white; }
th,td { padding:12px; }
tbody tr:nth-child(even){ background:#f9fafb; }

.small-btn { padding:6px 10px; border-radius:8px; font-size:13px; cursor:pointer; }
.edit-btn { background:#06b6d4; color:white; }

/* modal */
.modal { 
    position:fixed; 
    inset:0; 
    background:rgba(0,0,0,0.3); 
    display:flex; 
    justify-content:center; 
    align-items:center; 
    visibility:hidden; 
    opacity:0; 
    transition:.2s; 
}
.modal[aria-hidden="false"] { visibility:visible; opacity:1; }
.modal-content { background:white; padding:20px; border-radius:10px; width:350px; }
.btn { padding:8px 14px; background:#2563eb; color:white; border-radius:8px; border:none; }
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
      <h2>⚙️ Kelola Role User</h2>
            <a href="index_admin.php?page=laporan" class="back-btn">Kembali</a>
    </div>
    <p class="sub">Edit role berdasarkan email user.</p>

    <?php if ($success): ?>
        <div style="padding:10px; background:#e8ffe8; margin:10px 0;"><?= $success ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Email</th>
                <th>Role</th>
                <th style="text-align:center;">Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($u = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= $u['email'] ?></td>
                <td><?= $u['role'] ?></td>
                <td style="text-align:center;">
                    <button class="small-btn edit-btn"
                        data-id="<?= $u['id'] ?>"
                        data-email="<?= $u['email'] ?>"
                        data-role="<?= $u['role'] ?>"
                    >Edit Role</button>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- MODAL EDIT ROLE -->
<div class="modal" id="modalRole" aria-hidden="true">
    <div class="modal-content">
        <h3>Edit Role User</h3>

        <form method="POST">
            <input type="hidden" name="id" id="id">

            <label>Email</label><br>
            <input type="text" id="email" disabled style="width:100%; margin-bottom:10px;"><br>

            <label>Role</label><br>
            <input type="text" name="role" id="role" required style="width:100%; margin-bottom:10px;"><br>

            <button class="btn">Simpan</button>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById("modalRole");

document.querySelectorAll(".edit-btn").forEach(btn => {
    btn.onclick = () => {
        modal.setAttribute("aria-hidden", "false");

        document.getElementById("id").value = btn.dataset.id;
        document.getElementById("email").value = btn.dataset.email;
        document.getElementById("role").value = btn.dataset.role;
    };
});

modal.onclick = e => { if (e.target === modal) modal.setAttribute("aria-hidden", "true"); };
</script>

</body>
</html>
