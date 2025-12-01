<?php
session_start();

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] !== 'kasir') {
    // Jika bukan kasir, kembalikan ke halaman admin
    header("Location: index_admin.php");
    exit;
}

// Ambil parameter page
$page = isset($_GET['page']) ? $_GET['page'] : 'kasir';

// Peta routing halaman
$routes = [
  'kasir'   => 'pages_kasir/1.0kasir.php',
  'keranjang'  => 'pages_kasir/1.1keranjang.php',
  'checkout'  => 'pages_kasir/1.2checkout.php',

  'form_piutang'  => 'pages_kasir/2.0form_piutang.php',
];



// Load konten halaman
if(isset($routes[$page])){
    include $routes[$page];
} else {
    echo "<main class='main'><h2>404 - Halaman tidak ditemukan</h2></main>";
}


