<?php
$koneksi = mysqli_connect("localhost", "root", "", "bumi");
// ubah "dbtes" sesuai nama database kamu

if (!$koneksi) {
  die("Koneksi gagal: " . mysqli_connect_error());
}

$conn = $koneksi;
?>
