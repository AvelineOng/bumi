<?php
include 'koneksi.php';

$id_transaksi = $_GET['id_transaksi'] ?? 0;

// Query ambil data + total bayar sebelumnya
$query = "
  SELECT 
    t.total_transaksi,
    t.uang_muka,
    IFNULL((SELECT SUM(jumlah_bayar) 
            FROM piutang 
            WHERE id_transaksi = t.id_transaksi), 0) AS total_bayar
  FROM transaksi t
  WHERE t.id_transaksi = '$id_transaksi'
  LIMIT 1
";

$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

if ($data) {
    // SISA PIUTANG YANG BENAR
    $sisa = ($data['total_transaksi'] - $data['uang_muka']) - $data['total_bayar'];
    if ($sisa < 0) $sisa = 0;

    echo json_encode(['sisa_piutang' => $sisa]);
} else {
    echo json_encode(['sisa_piutang' => 0]);
}
?>
