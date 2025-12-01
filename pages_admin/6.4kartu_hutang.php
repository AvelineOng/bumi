<?php
// Koneksi Database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bumi";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

// Ambil supplier yang punya pembelian
$sql_supplier = "SELECT DISTINCT s.supplier_id, s.nama_supplier
                 FROM supplier s
                 JOIN pembelian p ON s.supplier_id = p.supplier_id
                 ORDER BY s.nama_supplier ASC";
$result_supplier = $conn->query($sql_supplier);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kartu Hutang Supplier</title>

<style>
    body {
        font-family: 'Segoe UI', Tahoma, sans-serif;
        background-color: #f4f6f9;
        margin: 0;
        padding: 0;
    }
    .content-area {
        margin-left: 290px;
        padding: 30px;
    }
    h1.main-title {
        text-align: left;
        color: #1e293b;
        margin-bottom: 40px;
        font-size: 32px;
        font-weight: 700;
        border-bottom: 3px solid #ffc107;
        padding-bottom: 10px;
        display: inline-block;
    }
    .supplier-card {
        background: #fff;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 40px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .supplier-title {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 20px;
        padding: 15px 20px;
        background: linear-gradient(90deg, #ffc107, #ff9800);
        border-radius: 10px;
        color: #333;
		box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 800px;
    }
    thead {
        background: linear-gradient(90deg, #1e40af, #2563eb);
        color: white;
    }
    th, td {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 14px;
    }
    tbody tr:nth-child(even) { background-color: #f9fafb; }
    .debit { color: #16a34a; font-weight: 600; }
    .kredit { color: #dc2626; font-weight: 600; }
    .saldo { color: #2563eb; font-weight: bold; background-color: #e3f2fd; }
    .footer-saldo td {
        background-color: #f0f0f0;
        font-weight: bold;
        font-size: 16px;
        border-top: 2px solid #333;
    }
</style>
</head>
<body>

<div class="content-area">
<h1 class="main-title">📦 Laporan Kartu Hutang Supplier</h1>

<?php
if ($result_supplier->num_rows > 0) {
    while ($sup = $result_supplier->fetch_assoc()) {

        $supplier_id = $sup['supplier_id'];
        $supplier_name = htmlspecialchars($sup['nama_supplier']);

        echo "<div class='supplier-card'>";
        echo "<div class='supplier-title'>🏭 Supplier: $supplier_name</div>";
        echo "<table>";
        echo "<thead><tr>
                <th>Tanggal</th>
                <th>No. Pembelian</th>
                <th>Keterangan</th>
                <th>Debit (Hutang)</th>
                <th>Kredit (Pembayaran)</th>
                <th>Saldo</th>
              </tr></thead>";
        echo "<tbody>";

        // ----- Ambil Pembelian Kredit (DEBIT) -----
        $sql_hutang = "
            SELECT h.tanggal_bayar AS tanggal, p.invoice AS nomor,
                'Hutang Awal' AS ket,
                h.sisa_hutang AS jumlah, 'KREDIT' AS tipe
            FROM hutang h
            JOIN pembelian p ON h.pembelian_id = p.pembelian_id
            WHERE p.supplier_id = $supplier_id
            AND h.jumlah_bayar = 0
        ";


        // ----- Ambil Pembayaran Hutang (KREDIT) -----
       $sql_bayar = "
            SELECT h.tanggal_bayar AS tanggal, p.invoice AS nomor,
                'Pembayaran Hutang' AS ket,
                h.jumlah_bayar AS jumlah, 'DEBIT' AS tipe
            FROM hutang h
            JOIN pembelian p ON h.pembelian_id = p.pembelian_id
            WHERE p.supplier_id = $supplier_id
            AND h.jumlah_bayar > 0
        ";


        $result_hutang = $conn->query($sql_hutang);
        $result_bayar = $conn->query($sql_bayar);

        $all_data = [];
        if ($result_hutang) while ($row = $result_hutang->fetch_assoc()) $all_data[] = $row;
        if ($result_bayar) while ($row = $result_bayar->fetch_assoc()) $all_data[] = $row;

        // SORT BY DATE
        usort($all_data, function($a, $b) {
            return strtotime($a['tanggal']) - strtotime($b['tanggal']);
        });

        $saldo = 0;

        if (!empty($all_data)) {
            foreach ($all_data as $row) {
                $debit = $row['tipe'] == 'DEBIT' ? $row['jumlah'] : 0;
                $kredit = $row['tipe'] == 'KREDIT' ? $row['jumlah'] : 0;

                $saldo -= $debit;
                $saldo += $kredit;

                echo "<tr>
                        <td>" . date('d-m-Y', strtotime($row['tanggal'])) . "</td>
                        <td>{$row['nomor']}</td>
                        <td>{$row['ket']}</td>
                        <td class='debit' style='text-align:right;'>" . ($debit ? number_format($debit,0,',','.') : '') . "</td>
                        <td class='kredit' style='text-align:right;'>" . ($kredit ? number_format($kredit,0,',','.') : '') . "</td>
                        <td class='saldo' style='text-align:right;'>Rp " . number_format($saldo,0,',','.') . "</td>
                      </tr>";
            }

            echo "<tr class='footer-saldo'>
                    <td colspan='5' style='text-align:right;'>SALDO HUTANG AKHIR</td>
                    <td style='text-align:right;'>Rp " . number_format($saldo,0,',','.') . "</td>
                  </tr>";

        } else {
            echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada data hutang supplier.</td></tr>";
        }

        echo "</tbody></table></div>";
    }

} else {
    echo "<p style='text-align:center;'>Tidak ada supplier dengan data pembelian.</p>";
}

$conn->close();
?>
</div>

</body>
</html>
