<?php
// cek status session, jika belum ada, mulai session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Pastikan file koneksi.php ada dan berhasil di-include
if (!file_exists('koneksi.php')) {
    http_response_code(500);
    die("Error: File koneksi.php tidak ditemukan.");
}
include 'koneksi.php'; // Asumsi file koneksi database Anda

// Pastikan koneksi database berhasil
if ($koneksi->connect_error) {
    // Jika AJAX, kirim JSON error
    if (isset($_POST['action']) && $_POST['action'] === 'ajax_add_customer') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Koneksi database gagal: ' . $koneksi->connect_error]);
        exit;
    } else {
        // Jika tampilan halaman, tampilkan error
        die("Koneksi database gagal: " . $koneksi->connect_error);
    }
}

// === CSRF Token untuk AJAX Modal Customer ===
if (!isset($_SESSION['csrf_token_customer'])) {
    $_SESSION['csrf_token_customer'] = bin2hex(random_bytes(16));
}
$csrf_token = $_SESSION['csrf_token_customer'];


// === 1. Handle AJAX ADD CUSTOMER (Save New Customer) ===
if (isset($_POST['action']) && $_POST['action'] === 'ajax_add_customer') {
    header('Content-Type: application/json');

    // Validasi CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token_customer']) {
        echo json_encode(['success' => false, 'message' => 'Token invalid. Coba refresh halaman.']);
        // Tidak perlu di-refresh, tapi buat token baru untuk percobaan berikutnya
        $_SESSION['csrf_token_customer'] = bin2hex(random_bytes(16));
        exit;
    }

    $name = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    // Catatan memiliki ID 'new_customer_notes', tapi form field-nya 'notes'. Ini sudah benar.
    $notes = trim($_POST['notes'] ?? ''); 

    if ($name === '') {
        echo json_encode(['success' => false, 'message' => 'Nama customer wajib diisi.']);
        exit;
    }
    
    // Gunakan Prepared Statement untuk keamanan
    $stmt = $koneksi->prepare("INSERT INTO customers (name, address, phone, email, notes) VALUES (?, ?, ?, ?, ?)");
    if ($stmt === false) {
        // Prepare statement gagal (misalnya nama kolom salah)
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
            'name' => htmlspecialchars($name) // Pastikan name di-escape sebelum dikirim ke JS
        ]);
    } else {
        // Gagal eksekusi (misalnya duplikat key)
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan data customer: ' . $stmt->error]);
    }
    $stmt->close();
    exit; // Wajib exit agar tidak merender HTML di bawah
}
// === END Handle AJAX ADD CUSTOMER ===


// Ambil daftar customer untuk dropdown
$query_customer = "SELECT id_customer, name FROM customers ORDER BY name ASC";
$result_customer = mysqli_query($koneksi, $query_customer);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Pembayaran</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
         @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700&family=Roboto+Mono:wght@400;500&display=swap');
    
         :root {
             --primary: #2563eb;
             --secondary: #10b981;
             --light: #f9fafb;
             --dark: #1e293b;
             --accent: #e0f2fe;
             --radius: 14px;
             --shadow: 0 8px 18px rgba(0, 0, 0, 0.08);
         }
    
         body {
             margin: 0;
             padding: 0;
             background: linear-gradient(135deg, #e0f2fe, #ecfdf5);
             font-family: 'Montserrat', sans-serif;
             color: var(--dark);
         }
    
         .main {
             max-width: 1300px;
             margin: 50px auto;
             padding: 20px;
         }
    
         .header {
             display: flex;
             justify-content: space-between;
             align-items: center;
             margin-bottom: 28px;
             padding-bottom: 10px;
             border-bottom: 3px solid rgba(37, 99, 235, 0.15);
         }
    
         .header h2 {
             font-weight: 700;
             color: var(--primary);
             letter-spacing: 0.5px;
         }
    
         .btn-back {
             text-decoration: none;
             color: var(--primary);
             font-weight: 600;
             transition: 0.3s;
             padding: 8px 16px;
             border: 1.5px solid var(--primary);
             border-radius: 10px;
         }
    
         .btn-back:hover {
             color: white;
             background: var(--primary);
         }
    
         .card {
             background: white;
             border-radius: var(--radius);
             padding: 35px 45px;
             box-shadow: var(--shadow);
             border-top: 6px solid var(--primary);
             position: relative;
             overflow: hidden;
             animation: fadeInUp 0.6s ease;
         }
    
         label {
             display: block;
             margin-top: 14px;
             font-weight: 600;
             color: #334155;
             font-size: 0.95rem;
         }
    
         .input-group {
             margin-bottom: 15px;
         }
         
         .input-with-button {
             display: flex;
             gap: 10px;
             align-items: flex-end;
         }
    
         .input {
             width: 100%;
             padding: 10px 14px;
             margin-top: 5px;
             border: 1.4px solid #d1d5db;
             border-radius: 10px;
             font-family: 'Montserrat', sans-serif;
             font-size: 14px;
             background: #f9fafb;
             transition: all 0.25s;
             box-sizing: border-box; 
         }
         
         .input-select {
             flex-grow: 1;
             height: 42px; 
             appearance: none; 
         }
    
         .input:focus {
             background: white;
             border-color: var(--primary);
             box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
             outline: none;
         }
    
         #noTransaksi {
             font-weight: 600;
             color: var(--primary);
             background: #f0f9ff;
             text-transform: uppercase;
         }
    
         h3 {
             margin-top: 30px;
             color: var(--dark);
             font-weight: 700;
             border-bottom: 2px solid var(--accent);
             display: inline-block;
             padding-bottom: 6px;
         }
    
         /* --- TABLE STYLES (Provided by user) --- */
         .table-container {
             overflow-x: auto;
             margin-top: 15px;
             border-radius: 10px;
         }
         .styled-table {
             width: 100%;
             border-collapse: collapse;
             background: #ffffff;
             border-radius: 10px;
             overflow: hidden;
             font-size: 14px;
             box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
         }
         .styled-table thead {
             background: linear-gradient(135deg, var(--primary), var(--secondary));
             color: white;
         }
         .styled-table th, .styled-table td {
             padding: 12px 16px;
             text-align: center;
         }
         .styled-table tbody tr:nth-child(even) {
             background-color: #f9fafb;
         }
         .styled-table tfoot td {
             background: #f0f9ff;
             font-weight: 700;
         }
         /* --- END TABLE STYLES --- */
    
         #totalBayar {
             background-color: #f0f9ff;
             font-weight: 700;
             color: #2563eb;
             text-align: right;
         }
    
         .btn {
             background: linear-gradient(135deg, var(--primary), var(--secondary));
             color: white;
             padding: 12px 20px;
             border: none;
             border-radius: 10px;
             font-weight: 600;
             cursor: pointer;
             margin-top: 20px;
             box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
             transition: all 0.25s ease;
         }
    
         .btn:hover {
             transform: translateY(-2px);
             box-shadow: 0 6px 14px rgba(37, 99, 235, 0.4);
         }
         
         /* === STYLE TOMBOL ADD CUSTOMER === */
         .btn-customer-add {
             background: var(--primary);
             color: white;
             padding: 0 14px;
             border: none;
             border-radius: 10px;
             font-weight: 600;
             cursor: pointer;
             box-shadow: 0 4px 8px rgba(37, 99, 235, 0.2);
             transition: all 0.2s ease;
             line-height: 40px; 
             height: 42px; 
             margin-bottom: 0;
             flex-shrink: 0; 
         }
         .btn-customer-add:hover {
             background: var(--secondary);
             transform: translateY(-1px);
         }
    
         /* === STYLE MODAL CUSTOMER BARU === */
         .customer-modal { 
             position: fixed; 
             inset: 0; 
             background: rgba(0,0,0,0.5); 
             display: flex; 
             align-items: center; 
             justify-content: center; 
             visibility: hidden; 
             opacity: 0; 
             transition: opacity .3s, visibility .3s; 
             z-index: 2000; 
         }
         .customer-modal[aria-hidden="false"] { 
             visibility: visible; 
             opacity: 1; 
         }
         .modal-content-customer { 
             background: white; 
             border-radius: 14px; 
             padding: 30px; 
             width: 450px; 
             max-width: 90%; 
             box-shadow: 0 8px 30px rgba(0,0,0,0.3); 
             position: relative; 
             transform: scale(0.95);
             transition: transform 0.3s ease-out;
         }
         .customer-modal[aria-hidden="false"] .modal-content-customer {
             transform: scale(1);
         }
         .modal-close-customer { 
             position: absolute; 
             top: 10px; 
             right: 15px; 
             font-size: 28px; 
             border: none; 
             background: transparent; 
             cursor: pointer; 
             color: #475569;
         }
         .form-row-customer { 
             margin-bottom: 15px; 
         }
         .form-row-customer label { 
             font-size: 13px; 
             color: #334155; 
             font-weight: 600; 
             margin-bottom: 5px; 
             display: block; 
             margin-top: 0;
         }
         .form-row-customer input, .form-row-customer textarea { 
             width: 100%; 
             padding: 10px; 
             border: 1.5px solid #d1d5db; 
             border-radius: 10px; 
             font-size: 14px; 
             background: #f9fafb; 
             box-sizing: border-box; 
         }
         .btn-modal-cancel {
             background: #f1f5f9;
             color: #475569;
             padding: 10px 20px;
             border: none;
             border-radius: 10px;
             font-weight: 600;
             cursor: pointer;
             margin-right: 10px;
             transition: all 0.2s;
         }
         .btn-modal-cancel:hover {
              background: #e2e8f0;
         }
         .btn-modal-save {
             background: linear-gradient(135deg, var(--primary), var(--secondary));
             color: white;
             padding: 10px 20px;
             border: none;
             border-radius: 10px;
             font-weight: 600;
             cursor: pointer;
             box-shadow: 0 4px 12px rgba(37,99,235,0.3);
             transition: all 0.2s;
         }
         .btn-modal-save:hover {
             transform: translateY(-1px);
         }
    
         /* Responsiveness for mobile */
         @media (max-width: 768px) {
             .main {
                 margin: 20px auto;
                 padding: 10px;
             }
             .card {
                 padding: 20px;
             }
             .header h2 {
                 font-size: 1.4rem;
             }
         }
         
         @keyframes fadeInUp {
             from { opacity: 0; transform: translateY(15px); }
             to { opacity: 1; transform: translateY(0); }
         }
    
         .form-row-customer input::placeholder,
         .form-row-customer input, .form-row-customer textarea { 
            width: 100%; 
            padding: 10px; 
            border: 1.5px solid #d1d5db; 
            border-radius: 10px; 
            font-size: 14px; 
            background: #f9fafb; 
            box-sizing: border-box;
            /* --- TAMBAHKAN BARIS INI --- */
            font-family: 'Montserrat', sans-serif; 
            /* ----------------------------- */
        }
    </style>
</head>

<body>
    <main class="main">
        <div class="header">
            <h2>Checkout Pembayaran</h2>
            <div class="header-right">
                <a href="index_kasir.php?page=keranjang" class="btn-back">⬅️ Kembali</a>
            </div>
        </div>

        <section class="card">
            <div class="input-group">
                <label>No Transaksi</label>
                <input type="text" id="noTransaksi" class="input" readonly><br>
            </div>

            <div class="input-group">
                <label>Nama Pelanggan</label>
                <div class="input-with-button">
                    <select id="namaPelanggan" class="input input-select">
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php while ($c = mysqli_fetch_assoc($result_customer)): ?>
                            <option value="<?= $c['id_customer'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                    <button type="button" id="btnNewCustomer" class="btn-customer-add" title="Tambah Customer Baru">+</button>
                </div>
            </div>

            <div class="input-group">
                <label>Metode Pembayaran</label>
                <select id="metode" class="input" onchange="togglePiutangFields()">
                    <option value="Tunai">Tunai</option>
                    <option value="Piutang">Piutang</option>
                </select>
            </div>

            <div id="piutangFields" style="display:none;">
                <div class="input-group">
                    <label>Tanggal Jatuh Tempo</label>
                    <input type="date" id="jatuhTempo" class="input">
                </div>
                <div class="input-group">
                    <label>DP (Uang Muka)</label>
                    <input type="text" id="dp" class="input" placeholder="Rp0" oninput="formatRupiah(this)">
                </div>
            </div>

            <h3>🛒 Daftar Barang</h3>
            <div id="cartTableContainer"></div>

            <div class="input-group">
                <label>Total Bayar</label>
                <input type="text" id="totalBayar" class="input" readonly>
            </div>

            <div style="text-align:right;">
                <button onclick="submitPayment()" class="btn">💾 Simpan Transaksi</button>
            </div>
        </section>
    </main>

    <div id="customerModal" class="customer-modal" aria-hidden="true">
        <div class="modal-content-customer animate__animated animate__fadeInDown">
            <button class="modal-close-customer" id="closeCustomerModal">&times;</button>
            <h3>Tambah Customer Baru 👤</h3>
            <form id="customerFormModal">
                <input type="hidden" name="action" value="ajax_add_customer">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

                <div class="form-row-customer">
                    <label>Nama *</label>
                    <input type="text" name="name" id="new_customer_name" required>
                </div>
                <div class="form-row-customer">
                    <label>Telepon</label>
                    <input type="text" name="phone" id="new_customer_phone">
                </div>
                <div class="form-row-customer">
                    <label>Alamat</label>
                    <textarea name="address" id="new_customer_address" rows="2"></textarea>
                </div>
                <div class="form-row-customer">
                    <label>Catatan</label>
                    <textarea name="notes" id="new_customer_notes" rows="2"></textarea>
                </div>

                <div style="text-align:right; margin-top:20px;">
                    <button type="button" class="btn-modal-cancel" id="cancelCustomerBtn">Batal</button>
                    <button type="submit" class="btn-modal-save" id="saveNewCustomer">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        // ==== 2. Logic Tambah Customer via Modal/AJAX ====
        const customerModal = document.getElementById('customerModal');
        const btnNewCustomer = document.getElementById('btnNewCustomer');
        const closeCustomerModal = document.getElementById('closeCustomerModal');
        const cancelCustomerBtn = document.getElementById('cancelCustomerBtn');
        const customerFormModal = $('#customerFormModal');

        function openCustomerModal() {
            customerModal.setAttribute('aria-hidden', 'false');
            $('#new_customer_name').focus();
        }
        function closeCustomerModalFn() {
            customerModal.setAttribute('aria-hidden', 'true');
            customerFormModal[0].reset(); 
        }

        btnNewCustomer.onclick = openCustomerModal;
        closeCustomerModal.onclick = closeCustomerModalFn;
        cancelCustomerBtn.onclick = closeCustomerModalFn;
        customerModal.onclick = e => { if (e.target === customerModal) closeCustomerModalFn(); };

        // Handle Submit Form Customer Baru via AJAX
        customerFormModal.on('submit', function(e) {
            e.preventDefault();
            const formData = customerFormModal.serialize();

            // Disable tombol saat loading
            $('#saveNewCustomer').prop('disabled', true).text('Menyimpan...');

            $.ajax({
                url: 'save_customer_ajax.php', // Post ke halaman ini sendiri
                method: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            title: 'Customer Berhasil Ditambahkan!',
                            html: response.message,
                            icon: 'success',
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 3000
                        });

                        closeCustomerModalFn();
                        
                        // 1. Tambahkan customer baru ke dropdown Pelanggan
                        const newOption = new Option(response.name, response.id_customer, true, true);
                        $('#namaPelanggan').append(newOption).val(response.id_customer).trigger('change');
                        
                        // **PENTING**: Update CSRF token di input hidden form modal untuk request selanjutnya
                        $('input[name="csrf_token"]').val('<?= $csrf_token ?>'); 
                        
                    } else {
                        Swal.fire('Gagal!', response.message, 'error');
                        // Jika gagal karena token, form token akan di-update oleh PHP
                        if(response.message.includes('Token invalid')) {
                            // Cuma bisa update token jika respons dari PHP membawa token baru
                            // Dalam kode PHP, token baru tidak disertakan dalam respons error, jadi perlu refresh halaman jika ini terjadi.
                            // Atau, buat request AJAX terpisah untuk mendapatkan token baru.
                            setTimeout(() => location.reload(), 1500);
                        }
                    }
                },
                error: function(xhr, status, error) {
                    let errorMessage = 'Terjadi kesalahan saat menyimpan data. ';
                    if (xhr.status === 404) {
                        errorMessage += 'File server (save_customer_ajax.php) tidak ditemukan.';
                    } else if (xhr.responseText) {
                        try {
                            // Coba parse respons jika ada
                            const jsonResponse = JSON.parse(xhr.responseText);
                            errorMessage += jsonResponse.message || 'Respons server tidak valid.';
                        } catch (e) {
                            errorMessage += status + ': ' + error;
                        }
                    }
                    Swal.fire('Error!', errorMessage, 'error');
                },
                complete: function() {
                    $('#saveNewCustomer').prop('disabled', false).text('Simpan');
                }
            });
        });


        // ==== 3. Logic Pembayaran (Original Logic) ====
        // Membuat Nomor Transaksi Otomatis
        function generateNoTransaksi() {
            const t = new Date();
            const d = t.toISOString().slice(0, 10).replace(/-/g, '');
            const r = Math.floor(Math.random() * 900 + 100);
            return `INV${d}${r}`;
        }
        document.getElementById('noTransaksi').value = generateNoTransaksi();

        // Ambil Data Keranjang dari localStorage
        let cart = JSON.parse(localStorage.getItem('cart') || '[]');

        // Render tabel barang
        function renderCartTable() {
            const container = document.getElementById('cartTableContainer');
            let total = cart.reduce((sum, i) => sum + (i.harga * i.qty), 0);

            if (cart.length === 0) {
                container.innerHTML = "<p style='color:#6b7280; text-align:center; padding: 15px; background: #fffbeb; border-radius: 8px;'>Keranjang kosong 😢</p>";
                document.getElementById('totalBayar').value = 'Rp0';
                return;
            }

            let html = `
                <div class="table-container">
                    <table class="styled-table">
                        <thead>
                            <tr>
                                <th>Nama Produk</th>
                                <th>Harga</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
            `;

            cart.forEach(item => {
                let subtotal = item.harga * item.qty;
                html += `
                    <tr>
                        <td align="left">${item.nama}</td>
                        <td align="right">Rp${item.harga.toLocaleString('id-ID')}</td>
                        <td>${item.qty}</td>
                        <td align="right">Rp${subtotal.toLocaleString('id-ID')}</td>
                    </tr>
                `;
            });

            html += `
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" align="right">Total</td>
                                <td align="right"><strong>Rp${total.toLocaleString('id-ID')}</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            `;

            container.innerHTML = html;
            document.getElementById('totalBayar').value = 'Rp' + total.toLocaleString('id-ID');
        }

        renderCartTable();

        // Toggle Input Piutang
        window.togglePiutangFields = function() {
            document.getElementById('piutangFields').style.display =
                document.getElementById('metode').value === 'Piutang' ? 'block' : 'none';
        }

        // Format Input DP
        window.formatRupiah = function(el) {
            let val = el.value.replace(/[^\d]/g, '');
            if (!val) {
                el.value = '';
                return;
            }
            el.value = 'Rp' + parseInt(val).toLocaleString('id-ID');
        }

        // Kirim Data ke Server
        async function submitPayment() {
            const dpInput = document.getElementById('dp');
            const jatuhTempoInput = document.getElementById('jatuhTempo');
            const metode = document.getElementById('metode').value;
            
            const dpValue = dpInput.value.replace(/[^\d]/g, '') || 0;
            const totalAmount = cart.reduce((sum, i) => sum + (i.harga * i.qty), 0);

            const payload = {
                noTransaksi: document.getElementById('noTransaksi').value,
                idCustomer: document.getElementById('namaPelanggan').value,
                metode: metode,
                jatuhTempo: metode === 'Piutang' ? (jatuhTempoInput.value || null) : null,
                dp: parseInt(dpValue),
                total: totalAmount,
                cart: cart
            };

            if (cart.length === 0) return Swal.fire('Error', 'Keranjang kosong!', 'warning');
            if (!payload.idCustomer) return Swal.fire('Error', 'Pilih pelanggan terlebih dahulu!', 'warning');
            
            // Validasi Piutang
            if (metode === 'Piutang') {
                if (!payload.jatuhTempo) {
                    return Swal.fire('Error', 'Tanggal Jatuh Tempo wajib diisi untuk pembayaran Piutang.', 'warning');
                }
                if (payload.dp > totalAmount) {
                     return Swal.fire('Error', 'Uang muka (DP) tidak boleh melebihi Total Bayar.', 'warning');
                }
            }


            const res = await fetch('save_transaction.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            
            if (res.status === 200) {
                const data = await res.json();

                if (data.success) {
                    Swal.fire({
                        title: 'Transaksi Berhasil!',
                        html: `Data telah disimpan. No. ${payload.noTransaksi}<br>Metode: <b>${metode}</b>`,
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        confirmButtonText: 'Oke',
                        timer: 2500,
                        timerProgressBar: true,
                        showClass: { popup: 'animate__animated animate__fadeInDown' },
                        hideClass: { popup: 'animate__animated animate__fadeOutUp' }
                    }).then(() => {
                        localStorage.removeItem('cart');
                        window.location.href = 'index_kasir.php?page=kasir';
                    });
                } else {
                    Swal.fire({
                        title: 'Gagal Menyimpan!',
                        text: data.message || 'Terjadi kesalahan tak dikenal ❌',
                        icon: 'error',
                        confirmButtonColor: '#dc2626',
                        confirmButtonText: 'Coba Lagi'
                    });
                }
            } else {
                 Swal.fire({
                     title: 'Error Koneksi!',
                     text: 'Gagal menghubungi server save_transaction.php. Status: ' + res.status,
                     icon: 'error',
                     confirmButtonColor: '#dc2626',
                 });
            }
        }
    </script>
</body>
</html>