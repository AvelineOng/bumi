<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bumi";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

if (!isset($_GET['id'])) {
    die("ID pembelian tidak ditemukan.");
}

$pembelian_id = $_GET['id'];

$sql = "SELECT * FROM detail_pembelian WHERE pembelian_id = $pembelian_id";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Detail Pembelian</title>
    <style>
        table {
            width: 70%;
            border-collapse: collapse;
        }
        table, th, td {
            border: 1px solid black;
            padding: 8px;
        }
        th {
            background: #ffe08a;
        }
    </style>
</head>
<body>

<h3>Detail Pembelian ID: <?php echo $pembelian_id; ?></h3>

<table>
    <tr>
        <th>Detail ID</th>
        <th>Kategori</th>
        <th>Nama Barang</th>
        <th>Jumlah</th>
        <th>Harga</th>
        <th>Subtotal</th>
    </tr>

    <?php 
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            echo "<tr>
                <td>".$row['detail_id']."</td>
                <td>".$row['kategori']."</td>
                <td>".$row['nama_barang']."</td>
                <td>".$row['jumlah']."</td>
                <td>".number_format($row['harga'], 0, ',', '.')."</td>
                <td>".number_format($row['subtotal'], 0, ',', '.')."</td>
            </tr>";
        }
    } else {
        echo "<tr><td colspan='6'>Tidak ada detail untuk pembelian ini.</td></tr>";
    }
    ?>
</table>

</body>
</html>
