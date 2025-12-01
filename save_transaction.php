<?php
include 'koneksi.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

// === VALIDASI DASAR ===
$noTransaksi = $data['noTransaksi'] ?? '';
$idCustomer  = intval($data['idCustomer'] ?? 0);
$metode      = $data['metode'] ?? 'Tunai';
$total       = floatval($data['total'] ?? 0);
$jatuhTempo  = !empty($data['jatuhTempo']) ? $data['jatuhTempo'] : null;
$dp          = floatval($data['dp'] ?? 0);
$cart        = is_array($data['cart']) ? $data['cart'] : [];

if (empty($noTransaksi) || empty($cart) || !$idCustomer) {
    echo json_encode(['success'=>false, 'message'=>'Data tidak lengkap']);
    exit;
}

$status = ($metode === 'Tunai' || $total <= $dp) ? 'Lunas' : 'Belum Lunas';

try {
    $koneksi->begin_transaction();

    // === 1. SIMPAN HEADER TRANSAKSI ===
    $stmt = $koneksi->prepare("
      INSERT INTO transaksi 
        (no_transaksi, id_customer, metode_pembayaran, total_transaksi, uang_muka, jatuh_tempo, status) 
      VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param("sisddss", $noTransaksi, $idCustomer, $metode, $total, $dp, $jatuhTempo, $status);
    if (!$stmt->execute()) throw new Exception($stmt->error);
    $id_transaksi = $stmt->insert_id;
    $stmt->close();

    // === 2. SIMPAN DETAIL PRODUK ===
    $stmt2 = $koneksi->prepare("
      INSERT INTO transaksi_detail (id_transaksi, id_produk, nama_produk, qty, harga, subtotal) 
      VALUES (?, ?, ?, ?, ?, ?)
    ");
    foreach ($cart as $it) {
        $id_produk = intval($it['id'] ?? 0);
        $nama = $it['nama'] ?? '';
        $qty = intval($it['qty'] ?? 0);
        $harga = floatval($it['harga'] ?? 0);
        $subtotal = $harga * $qty;
        $stmt2->bind_param("iisiid", $id_transaksi, $id_produk, $nama, $qty, $harga, $subtotal);
        if (!$stmt2->execute()) throw new Exception($stmt2->error);
    }
    $stmt2->close();

    // === 3. SIMPAN JURNAL UMUM ===
    // Kode akun berdasarkan tabel "akun"
    $akunKas       = '1101';
    $akunPiutang   = '1201';
    $akunPenjualan = '4101';

    if ($metode === 'Tunai') {
        // Tunai penuh → Kas (Debit), Penjualan (Kredit)
        $stmt = $koneksi->prepare("INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal) VALUES (?, ?, 'Debit', ?)");
        $stmt->bind_param("ssd", $noTransaksi, $akunKas, $total);
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $stmt->close();

        $stmt = $koneksi->prepare("INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal) VALUES (?, ?, 'Kredit', ?)");
        $stmt->bind_param("ssd", $noTransaksi, $akunPenjualan, $total);
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $stmt->close();

    } else {
        // Kredit (non tunai)
        $sisa_piutang = $total - $dp;

        if ($sisa_piutang > 0) {
            $stmt = $koneksi->prepare("INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal) VALUES (?, ?, 'Debit', ?)");
            $stmt->bind_param("ssd", $noTransaksi, $akunPiutang, $sisa_piutang);
            if (!$stmt->execute()) throw new Exception($stmt->error);
            $stmt->close();
        }

        if ($dp > 0) {
            $stmt = $koneksi->prepare("INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal) VALUES (?, ?, 'Debit', ?)");
            $stmt->bind_param("ssd", $noTransaksi, $akunKas, $dp);
            if (!$stmt->execute()) throw new Exception($stmt->error);
            $stmt->close();
        }

        $stmt = $koneksi->prepare("INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal) VALUES (?, ?, 'Kredit', ?)");
        $stmt->bind_param("ssd", $noTransaksi, $akunPenjualan, $total);
        if (!$stmt->execute()) throw new Exception($stmt->error);
        $stmt->close();
    }

    // === 4. SIMPAN PIUTANG (JIKA METODE ≠ TUNAI) ===
if ($metode !== 'Tunai') {
    $tanggalBayar = date('Y-m-d');
    $sisa_piutang = $total - $dp;

    // DP hanya dicatat sebagai catatan, bukan pembayaran
    $keterangan = ($dp > 0) ? 'Pembayaran DP (bukan pembayaran piutang)' : 'Belum ada pembayaran';

    // jumlah_bayar harus 0 karena DP BUKAN bayar piutang
    $jumlah_bayar = 0;

    $stmt = $koneksi->prepare("
        INSERT INTO piutang (id_transaksi, tanggal_bayar, jumlah_bayar, sisa_piutang, keterangan)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param("isdds", $id_transaksi, $tanggalBayar, $jumlah_bayar, $sisa_piutang, $keterangan);

    if (!$stmt->execute()) throw new Exception($stmt->error);

    $stmt->close();
}


    // === 5. SELESAI ===
    $koneksi->commit();
    echo json_encode(['success'=>true]);

} catch (Exception $e) {
    $koneksi->rollback();
    echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
}
?>
