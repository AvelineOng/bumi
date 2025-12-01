<?php
session_start(); // untuk menyimpan sesi login

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bumi";

// Buat koneksi
$conn = mysqli_connect($servername, $username, $password, $dbname);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    // Ambil data user berdasarkan email
    $sql = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        if ($password == $user['password']) {

            // 🔥 Hapus session lama sebelum buat baru
            session_unset();
            session_destroy();
            session_start(); // mulai ulang session baru

            // Simpan data baru ke session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Arahkan ke halaman sesuai role
            if ($user['role'] == 'admin') {
                header("Location: index_admin.php");
            } elseif ($user['role'] == 'kasir') {
                header("Location: index_kasir.php");
            } else {
                $error = "Role tidak dikenali!";
            }
            exit;

        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Email tidak ditemukan!";
    }
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login SIA</title>
  <style>
    body {
      font-family: "Segoe UI", Arial, sans-serif;
      background-color: #f2f4f8;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
    }
    .login-container {
      background-color: #fff;
      padding: 40px 35px;
      border-radius: 15px;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      width: 380px;
    }
    h2 {
      text-align: center;
      margin-bottom: 25px;
      color: #333;
    }
    input[type="email"], input[type="password"] {
      width: 100%;
      padding: 12px;
      margin: 10px 0 18px 0;
      border-radius: 8px;
      border: 1px solid #ccc;
      box-sizing: border-box;
      transition: 0.2s;
    }
    input[type="email"]:focus, input[type="password"]:focus {
      border-color: #4CAF50;
      box-shadow: 0 0 5px rgba(76, 175, 80, 0.3);
      outline: none;
    }
    input[type="submit"] {
      width: 100%;
      background-color: #0a0f94ff;
      color: white;
      font-weight: bold;
      padding: 12px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: background-color 0.2s;
    }
    input[type="submit"]:hover {
      background-color: #45a049;
    }
    .error {
      color: red;
      text-align: center;
      font-size: 13px;
      margin-bottom: 10px;
    }
  </style>
</head>
<body>

  <div class="login-container">
    <form action="" method="POST">
      <h2>Login</h2>
      <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>
      <input type="email" name="email" placeholder="Masukkan Email" required>
      <input type="password" name="password" placeholder="Masukkan Password" required>
      <input type="submit" value="Masuk">
    </form>
  </div>

</body>
</html>
