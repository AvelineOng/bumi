<?php
session_start();

// Pastikan sudah login
if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

// Pastikan role-nya admin
if ($_SESSION['role'] !== 'admin') {
    // Jika yang login bukan admin, paksa ke halaman kasir
    header("Location: index_kasir.php");
    exit;
}

// Ambil parameter page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Mock data (bisa dipindah ke config.php nanti)
$metrics = [
    'total_aset' => 18750000,
    'total_liabilitas' => 1250000,
    'total_modal' => 17500000,
    'laba_rugi' => 1625000,
];
$notifikasi = [
    '1 transaksi belum dikonfirmasi',
    'Pajak PPN bulan ini jatuh tempo dalam 7 hari',
];
$invoices = [
    ['no'=>'INV-001','customer'=>'Toko A','tanggal'=>'2025-09-10','total'=>2500000,'status'=>'Lunas'],
    ['no'=>'INV-002','customer'=>'Toko B','tanggal'=>'2025-09-12','total'=>1800000,'status'=>'Belum Bayar'],
];
$chart_data = [1200000,1800000,1500000,2000000,1700000,2200000];

// Fungsi format Rupiah
function rupiah($n){ return 'Rp '.number_format($n,0,',','.'); }

// Peta routing halaman
$routes = [

  'dashboard' => 'pages_admin/1.0dashboard.php',

  'daftar_produk' => 'pages_admin/2.0daftar_produk.php',

  'pengeluaran' => 'pages_admin/3.0pengeluaran.php',
  'catat_pembelian' => 'pages_admin/3.1catat_pembelian.php',
  'catat_hutang' => 'pages_admin/3.2catat_hutang.php',
  'catat_biaya' => 'pages_admin/3.3catat_biaya.php',

  'master'    => 'pages_admin/4.0master.php',
  'customer'=> 'pages_admin/4.1customer.php',
  'supplier'=> 'pages_admin/4.2suplier.php',
  'akun'=> 'pages_admin/4.3akun.php',
  
  'transaksi' => 'pages_admin/5.0transaksi.php',
  'pemasukan' => 'pages_admin/5.1pemasukan.php',
  'detail_pemasukan' => 'pages_admin/5.1.1detail_pem.php',
  'detail_pengeluaran' => 'pages_admin/5.2.1detail_pen.php',
  'tpengeluaran' => 'pages_admin/5.2pengeluaran.php',
  'piutang'  => 'pages_admin/5.3piutang.php',
  'hutang'   => 'pages_admin/5.4hutang.php',

  'laporan'   => 'pages_admin/6.0laporan.php',
  'jurnal'    => 'pages_admin/6.1jurnalumum.php',
  'bb'=> 'pages_admin/6.2bukubesar.php',
  'kp'=> 'pages_admin/6.3kartu_piutang.php',
  'kh'=> 'pages_admin/6.4kartu_hutang.php',

  'pengaturan'=> 'pages_admin/7.0pengaturan.php',
  'ku' => 'pages_admin/7.1kelola_user.php',
  'kr' => 'pages_admin/7.2kelola_role.php',
  
];

// Layout utama
include 'partials_admin/header.php';
include 'partials_admin/sidebar.php';

// Load konten halaman
if(isset($routes[$page])){
    include $routes[$page];
} else {
    echo "<main class='main'><h2>404 - Halaman tidak ditemukan</h2></main>";
}

include 'partials_admin/footer.php';
