<?php
// ... Kode Koneksi Database (Tidak Berubah) ...
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bumi";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) { die("Koneksi gagal: " . $conn->connect_error); }

$sql_customers = "SELECT DISTINCT c.id_customer, c.name
                  FROM customers c
                  JOIN transaksi t ON c.id_customer = t.id_customer
                  ORDER BY c.name ASC";
$result_customers = $conn->query($sql_customers);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Piutang</title>
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 0; /* Hapus padding body jika ada sidebar */
        }
        
        /* Container yang mensimulasikan area konten utama di sebelah sidebar */
        .content-area {
            /* Sesuaikan margin-left sesuai lebar sidebar Anda */
            margin-left: 290px; /* Contoh: Asumsi sidebar 260px + sedikit padding */
            padding: 30px;
        }

        /* Revisi styling untuk H1 */
        h1.main-title {
            text-align: left; /* Ganti dari center menjadi left */
            color: #1e293b;
            margin-bottom: 40px;
            font-size: 32px;
            font-weight: 700;
            border-bottom: 3px solid #ffc107;
            padding-bottom: 10px;
            display: inline-block;
        }

        .main-content {
            max-width: 100%; /* Gunakan lebar penuh dari content-area */
            margin: 0;
        }

        .customer-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 40px; 
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            width: 100%; 
            box-sizing: border-box; 
        }

        .customer-title {
            /* ... (CSS untuk Customer Title tetap sama) ... */
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 20px;
            padding: 15px 20px;
            background: linear-gradient(90deg, #ffc107, #ff9800);
            border-radius: 10px;
            color: #333;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        /* ... (CSS untuk Table, th, td, debit, kredit, saldo, footer-saldo tetap sama) ... */
        table {
            width: 100%;
            border-collapse: collapse;
            overflow: hidden;
            min-width: 800px;
        }

        thead {
            background: linear-gradient(90deg, #1e40af, #2563eb);
            color: white;
        }

        th {
            padding: 14px 12px;
            font-weight: 600;
            text-align: left;
            font-size: 14px;
            position: sticky;
            top: 0;
            z-index: 2;
        }
        
        td {
            padding: 12px 12px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
            text-align: left;
        }

        tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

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
    <h1 class="main-title">🧾 Laporan Kartu Piutang Customer</h1>
    ---

    <div class="main-content">
    <?php
    if ($result_customers->num_rows > 0) {
        while ($cust = $result_customers->fetch_assoc()) {
            $customer_id = $cust['id_customer'];
            $customer_name = htmlspecialchars($cust['name']);
            
            echo "<div class='customer-card'>";
            echo "<div class='customer-title'>👤 Customer: $customer_name</div>";
            echo "<table>";
            echo "<thead><tr>
                    <th>Tanggal</th>
                    <th>No. Transaksi</th>
                    <th>Keterangan</th>
                    <th>Debit (Piutang)</th>
                    <th>Kredit (Pembayaran)</th>
                    <th>Saldo</th>
                  </tr></thead>";
            echo "<tbody>";

            // --- Logika Pengambilan dan Pengurutan Data Transaksi/Pembayaran (Tetap Sama) ---
            
            // Query Piutang (DEBIT)
            $sql_piutang = "
                SELECT DATE(t.tanggal_transaksi) AS tanggal, t.no_transaksi, 'Penjualan Kredit' AS keterangan,
                       (t.total_transaksi - t.uang_muka) AS jumlah, 'DEBIT' AS tipe, t.id_transaksi
                FROM transaksi t
                WHERE t.id_customer = $customer_id AND (t.total_transaksi - t.uang_muka) > 0
            ";

            // Query Pembayaran Piutang (KREDIT)
            $sql_pembayaran = "
                SELECT DATE(p.tanggal_bayar) AS tanggal, t.no_transaksi, 'Pembayaran' AS keterangan,
                    p.jumlah_bayar AS jumlah, 'KREDIT' AS tipe, t.id_transaksi
                FROM piutang p
                JOIN transaksi t ON p.id_transaksi = t.id_transaksi
                WHERE t.id_customer = $customer_id
                AND p.jumlah_bayar > 0
            ";

            
            $result_piutang = $conn->query($sql_piutang);
            $result_pembayaran = $conn->query($sql_pembayaran);

            $all_data = [];
            if ($result_piutang) { while ($row = $result_piutang->fetch_assoc()) { $all_data[] = $row; } }
            if ($result_pembayaran) { while ($row = $result_pembayaran->fetch_assoc()) { $all_data[] = $row; } }

            // Sorting berdasarkan tanggal
            usort($all_data, function($a, $b) {
                $date_compare = strtotime($a['tanggal']) - strtotime($b['tanggal']);
                if ($date_compare !== 0) { return $date_compare; }
                if ($a['tipe'] == 'DEBIT' && $b['tipe'] == 'KREDIT') { return -1; } 
                elseif ($a['tipe'] == 'KREDIT' && $b['tipe'] == 'DEBIT') { return 1; }
                else { return 0; }
            });
            
            $saldo = 0;
            $total_saldo_akhir = 0;

            // --- Tampilan Data dan Hitung Saldo Berjalan ---
            if (!empty($all_data)) {
                foreach ($all_data as $row) {
                    $debit_amount = 0; $kredit_amount = 0;
                    
                    if ($row['tipe'] == 'DEBIT') {
                        $debit_amount = $row['jumlah'];
                        $saldo += $debit_amount;
                    } else {
                        $kredit_amount = $row['jumlah'];
                        $saldo -= $kredit_amount;
                    }
                    
                    $tanggal_formatted = date('d-m-Y', strtotime($row['tanggal']));
                    
                    echo "<tr>";
                    echo "<td>$tanggal_formatted</td>";
                    echo "<td>" . htmlspecialchars($row['no_transaksi']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['keterangan']) . "</td>";
                    echo "<td style='text-align:right;' class='debit'>" . ($debit_amount > 0 ? number_format($debit_amount, 0, ',', '.') : '') . "</td>";
                    echo "<td style='text-align:right;' class='kredit'>" . ($kredit_amount > 0 ? number_format($kredit_amount, 0, ',', '.') : '') . "</td>";
                    echo "<td style='text-align:right;' class='saldo'>Rp " . number_format($saldo, 0, ',', '.') . "</td>";
                    echo "</tr>";
                }
                $total_saldo_akhir = $saldo;

                // Footer Saldo Akhir
                echo "<tr class='footer-saldo'>";
                echo "<td colspan='5' style='text-align:right;'>**SALDO AKHIR PIUTANG**</td>";
                echo "<td style='text-align:right; color:" . ($total_saldo_akhir < 0 ? '#dc2626' : '#2563eb') . ";'>**Rp " . number_format($total_saldo_akhir, 0, ',', '.') . "**</td>";
                echo "</tr>";
                
            } else {
                echo "<tr><td colspan='6' style='text-align:center;'>Tidak ada riwayat piutang untuk customer ini.</td></tr>";
            }
            
            echo "</tbody></table></div>"; // Tutup customer-card
        }
    } else {
        echo "<p style='text-align:center;'>Tidak ada data customer yang memiliki riwayat transaksi.</p>";
    }

    $conn->close();
    ?>
    </div>
</div>
</body>
</html>