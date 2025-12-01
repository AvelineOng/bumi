<?php
// save_customer_ajax.php

// Cek status session, jika belum ada, mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Pastikan file koneksi.php ada dan berhasil di-include
if (!file_exists('koneksi.php')) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: File koneksi.php tidak ditemukan di server.']);
    exit;
}
include 'koneksi.php'; // Asumsi file koneksi database Anda

// Pastikan koneksi database berhasil
if ($koneksi->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $koneksi->connect_error]);
    exit;
}

// === Pastikan ini adalah permintaan AJAX yang benar ===
if (!isset($_POST['action']) || $_POST['action'] !== 'ajax_add_customer') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);
    exit;
}

// Validasi CSRF Token
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token_customer']) || $_POST['csrf_token'] !== $_SESSION['csrf_token_customer']) {
    // Generate token baru sebelum keluar untuk percobaan berikutnya
    $_SESSION['csrf_token_customer'] = bin2hex(random_bytes(16));
    echo json_encode(['success' => false, 'message' => 'Token invalid. Coba refresh halaman.']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$address = trim($_POST['address'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if ($name === '') {
    echo json_encode(['success' => false, 'message' => 'Nama customer wajib diisi.']);
    exit;
}

// Gunakan Prepared Statement untuk keamanan
$stmt = $koneksi->prepare("INSERT INTO customers (name, address, phone, email, notes) VALUES (?, ?, ?, ?, ?)");
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Prepare statement gagal: ' . $koneksi->error]);
    exit;
}

$stmt->bind_param("sssss", $name, $address, $phone, $email, $notes);

if ($stmt->execute()) {
    $new_id = $koneksi->insert_id;
    
    // Refresh token setelah berhasil (keamanan)
    $_SESSION['csrf_token_customer'] = bin2hex(random_bytes(16)); 

    echo json_encode([
        'success' => true, 
        'message' => "Customer **$name** berhasil ditambahkan!", 
        'id_customer' => $new_id, 
        'name' => htmlspecialchars($name),
        // Kirim token baru agar form modal bisa langsung diisi token baru
        'new_csrf_token' => $_SESSION['csrf_token_customer'] 
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data customer: ' . $stmt->error]);
}
$stmt->close();
exit;
?>