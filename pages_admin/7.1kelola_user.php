<?php
include 'koneksi.php';

$success = "";
$errors = [];

// Handle Add / Edit / Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];

        $q = "INSERT INTO users (email, password, role) VALUES ('$email','$password','$role')";
        if (mysqli_query($conn, $q)) $success = "User berhasil ditambahkan.";
        else $errors[] = "Gagal menambah user.";
    }
    else if ($action === 'edit_user') {
        $id = $_POST['id'];
        $email = $_POST['email'];
        $password = $_POST['password'];
        $role = $_POST['role'];

        $q = "UPDATE users SET email='$email', password='$password', role='$role' WHERE id='$id'";
        if (mysqli_query($conn, $q)) $success = "User berhasil diedit.";
        else $errors[] = "Gagal mengedit user.";
    }
    else if ($action === 'delete_user') {
        $id = $_POST['id'];
        mysqli_query($conn, "DELETE FROM users WHERE id='$id'");
        $success = "User dihapus.";
    }
}

// Ambil data users
$result = mysqli_query($conn, "SELECT * FROM users");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kelola User</title>

<style>
/* (STYLE SAMA PERSIS SEPERTI PUNYAMU DI MASTER AKUN) */
body { font-family:'Segoe UI'; background:#f4f6f9; margin:0; padding:0; }
.container { width: calc(97% - 280px); margin:40px 20px; padding:30px; background:white; border-radius:12px; box-shadow:0 4px 12px rgba(0,0,0,0.1); margin-left:290px; }
h2 { color:#1e293b; }
.sub { color:gray; margin-bottom:12px; }
.btn { padding:8px 14px; border:none; border-radius:8px; cursor:pointer; font-size:14px; }
.btn-primary { background:#2563eb; color:white; }
.btn-primary:hover { background:#1d4ed8; }
.small-btn { padding:6px 10px; border-radius:8px; font-size:13px; cursor:pointer; }
.edit-btn { background:#06b6d4; color:white; }
.del-btn { background:#ef4444; color:white; }
table { width:100%; border-collapse:collapse; margin-top:20px; }
thead { background:linear-gradient(90deg,#2563eb,#3b82f6); color:white; }
th,td { padding:12px; }
tbody tr:nth-child(even){ background:#f9fafb; }

.modal { position:fixed; inset:0; background:rgba(0,0,0,0.3); display:flex; justify-content:center; align-items:center; visibility:hidden; opacity:0; transition:.2s; }
.modal[aria-hidden="false"] { visibility:visible; opacity:1; }
.modal-content { background:white; padding:20px; border-radius:10px; width:400px; }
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
      <h2>👤 Kelola User</h2>
            <a href="index_admin.php?page=pengaturan" class="back-btn">Kembali</a>
    </div>
    <p class="sub">Manajemen akun user sistem.</p>

    <button class="btn btn-primary" id="btnAddUser">+ Tambah User</button>

    <?php if($success): ?>
        <div style="padding:10px; background:#e7ffe7; margin:10px 0;"><?= $success ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Email</th>
                <th>Password</th>
                <th>Role</th>
                <th style="text-align:center">Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($u = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?= $u['email'] ?></td>
                <td><?= $u['password'] ?></td>
                <td><?= $u['role'] ?></td>
                <td style="text-align:center;">
                    <button class="small-btn edit-btn"
                        data-id="<?= $u['id'] ?>"
                        data-email="<?= $u['email'] ?>"
                        data-password="<?= $u['password'] ?>"
                        data-role="<?= $u['role'] ?>"
                    >Edit</button>

                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="action" value="delete_user">
                        <button class="small-btn del-btn" onclick="return confirm('Hapus user?')">Hapus</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- MODAL -->
<div class="modal" id="modalUser" aria-hidden="true">
    <div class="modal-content">
        <h3 id="modalTitle">Tambah User</h3>

        <form method="POST" id="userForm">
            <input type="hidden" name="action" id="action" value="add_user">
            <input type="hidden" name="id" id="id">

            <label>Email</label>
            <input type="email" name="email" id="email" required><br><br>

            <label>Password</label>
            <input type="text" name="password" id="password" required><br><br>

            <label>Role</label>
            <input type="text" name="role" id="role" required><br><br>

            <button class="btn btn-primary" type="submit">Simpan</button>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById("modalUser");
document.getElementById("btnAddUser").onclick = () => {
    modal.setAttribute("aria-hidden","false");
    document.getElementById("modalTitle").innerText = "Tambah User";
    document.getElementById("action").value = "add_user";
    document.getElementById("email").value = "";
    document.getElementById("password").value = "";
    document.getElementById("role").value = "";
};

document.querySelectorAll(".edit-btn").forEach(btn => {
    btn.onclick = () => {
        modal.setAttribute("aria-hidden","false");
        document.getElementById("modalTitle").innerText = "Edit User";
        document.getElementById("action").value = "edit_user";

        document.getElementById("id").value = btn.dataset.id;
        document.getElementById("email").value = btn.dataset.email;
        document.getElementById("password").value = btn.dataset.password;
        document.getElementById("role").value = btn.dataset.role;
    };
});

modal.onclick = e => { if (e.target === modal) modal.setAttribute("aria-hidden","true"); };
</script>

</body>
</html>
