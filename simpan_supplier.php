<?php
include 'koneksi.php';

$nama   = $_POST['nama_supplier'] ?? '';
$alamat = $_POST['alamat'] ?? '';
$telepon = $_POST['telepon'] ?? '';

if ($nama == '') {
    echo "ERROR: Nama supplier kosong";
    exit;
}

$query = "INSERT INTO supplier (nama_supplier, alamat, telepon)
          VALUES ('$nama', '$alamat', '$telepon')";

if (mysqli_query($koneksi, $query)) {
    echo "OK";
} else {
    echo "ERROR: " . mysqli_error($koneksi);
}
?>
