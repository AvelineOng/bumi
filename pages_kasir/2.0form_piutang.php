<?php
include 'koneksi.php';

// Ambil daftar transaksi yang masih punya sisa piutang
$query_transaksi = "
  SELECT 
    t.id_transaksi, 
    t.no_transaksi, 
    t.id_customer, 
    c.name AS nama_customer,
    (
      (t.total_transaksi - t.uang_muka) 
      - IFNULL((SELECT SUM(jumlah_bayar) FROM piutang p WHERE p.id_transaksi = t.id_transaksi),0)
    ) AS sisa_piutang
  FROM transaksi t
  LEFT JOIN customers c ON t.id_customer = c.id_customer
  HAVING sisa_piutang > 0
  ORDER BY t.id_transaksi DESC
";

$result_transaksi = mysqli_query($koneksi, $query_transaksi);

// === Proses simpan data ke tabel piutang ===
if (isset($_POST['simpan'])) {

    $id_transaksi = mysqli_real_escape_string($koneksi, $_POST['id_transaksi']);
    $tanggal_bayar = mysqli_real_escape_string($koneksi, $_POST['tanggal_bayar']);
    $jumlah_bayar = (float) $_POST['jumlah_bayar'];
    $keterangan = mysqli_real_escape_string($koneksi, $_POST['keterangan']);

    // Ambil total_transaksi, uang_muka, dan total bayar sebelumnya
    $q = "
        SELECT 
            t.total_transaksi,
            t.uang_muka,
            IFNULL(SUM(p.jumlah_bayar), 0) AS total_bayar_sebelumnya
        FROM transaksi t
        LEFT JOIN piutang p ON t.id_transaksi = p.id_transaksi
        WHERE t.id_transaksi = '$id_transaksi'
        GROUP BY t.id_transaksi
    ";

    $res = mysqli_query($koneksi, $q);
    if (!$res || mysqli_num_rows($res) == 0) {
        echo "<script>alert('Transaksi tidak ditemukan.'); window.history.back();</script>";
        exit;
    }

    $row = mysqli_fetch_assoc($res);

    $total_transaksi = (float) $row['total_transaksi'];
    $uang_muka = (float) $row['uang_muka'];
    $total_bayar_sebelumnya = (float) $row['total_bayar_sebelumnya'];

    // Hitung sisa sebelum pembayaran (BENAR)
    $prev_sisa = ($total_transaksi - $uang_muka) - $total_bayar_sebelumnya;
    if ($prev_sisa < 0) $prev_sisa = 0;

    // Validasi
    if ($jumlah_bayar <= 0) {
        echo "<script>alert('Jumlah bayar harus lebih dari 0'); window.history.back();</script>";
        exit;
    }

    if ($jumlah_bayar > $prev_sisa) {
        echo "<script>alert('Jumlah bayar melebihi sisa piutang (Rp " . number_format($prev_sisa,0,',','.') . ").'); window.history.back();</script>";
        exit;
    }

    // Hitung sisa setelah pembayaran
    $new_sisa = $prev_sisa - $jumlah_bayar;

    mysqli_begin_transaction($koneksi);

    // Simpan ke tabel piutang
    $query_insert = "
        INSERT INTO piutang (id_transaksi, tanggal_bayar, jumlah_bayar, sisa_piutang, keterangan)
        VALUES ('$id_transaksi', '$tanggal_bayar', '$jumlah_bayar', '$new_sisa', '$keterangan')
    ";

    if (!mysqli_query($koneksi, $query_insert)) {
        mysqli_rollback($koneksi);
        echo "<script>alert('Gagal menyimpan piutang: " . mysqli_error($koneksi) . "'); window.history.back();</script>";
        exit;
    }

    // === Jurnal umum ===
    $q_no = mysqli_query($koneksi, "SELECT no_transaksi FROM transaksi WHERE id_transaksi = '$id_transaksi'");
    $no_row = mysqli_fetch_assoc($q_no);
    $noTransaksi = $no_row['no_transaksi'] ?? '';

    if ($noTransaksi) {
        $akunKas = '1101';
        $akunPiutang = '1201';

        // Kas (Debit)
        $stmt = $koneksi->prepare("
            INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal)
            VALUES (?, ?, 'Debit', ?)
        ");
        $stmt->bind_param("ssd", $noTransaksi, $akunKas, $jumlah_bayar);
        $stmt->execute();
        $stmt->close();

        // Piutang (Kredit)
        $stmt = $koneksi->prepare("
            INSERT INTO jurnal_umum (no_transaksi, kode_akun, posisi, nominal)
            VALUES (?, ?, 'Kredit', ?)
        ");
        $stmt->bind_param("ssd", $noTransaksi, $akunPiutang, $jumlah_bayar);
        $stmt->execute();
        $stmt->close();
    }

    // Update status transaksi bila lunas
    if ($new_sisa <= 0) {
        $q_update = "UPDATE transaksi SET status = 'lunas' WHERE id_transaksi = '$id_transaksi'";
        if (!mysqli_query($koneksi, $q_update)) {
            mysqli_rollback($koneksi);
            echo "<script>alert('Gagal update status transaksi'); window.history.back();</script>";
            exit;
        }
    }

    mysqli_commit($koneksi);

    echo "
    <script>
    Swal.fire({
        title: 'Berhasil 🎉',
        html: 'Pembayaran piutang berhasil disimpan.<br><b>Sisa sekarang: Rp " . number_format($new_sisa,0,',','.') . "</b>',
        icon: 'success',
        showConfirmButton: false,
        timer: 2500,
        timerProgressBar: true,
        willClose: () => {
            window.location.href = 'index_kasir.php?page=kasir';
        }
    });
    </script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Tambah Piutang</title>

  <!-- Tambah Select2 agar dropdown bisa dicari -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <!-- Select2 -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <style>
      /* === STYLE HALAMAN TAMBAH PIUTANG === */
      :root {
        --primary: #2563eb;
        --secondary: #0ea5e9;
        --accent: #ecf8ff;
        --bg: #f8fafc;
        --shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
        --radius: 14px;
      }

      body {
        margin: 0;
        padding: 0;
        font-family: 'Montserrat', sans-serif;
        background: linear-gradient(135deg, #e0f2fe, #ecfdf5);
        color: #1e293b;
      }

      form {
        font-family: 'Montserrat', sans-serif;
      }

      /* Gunakan Montserrat di semua elemen form */
      body, input, select, textarea, button, .select2-container, .select2-selection__rendered, .select2-results__option {
        font-family: 'Montserrat', sans-serif !important;
      }

      /* Biar placeholder-nya juga pakai Montserrat */
      ::placeholder {
        font-family: 'Montserrat', sans-serif !important;
      }

      /* Teks di dalam Select2 dropdown */
      .select2-container--default .select2-results__option {
        font-family: 'Montserrat', sans-serif !important;
      }

      /* Teks yang muncul di pilihan terpilih */
      .select2-selection__rendered {
        font-family: 'Montserrat', sans-serif !important;
        font-size: 14px;
      }

      /* Pastikan input dan select seragam */
      input, select, textarea {
        font-family: 'Montserrat', sans-serif !important;
      }


      /* Container utama */
      .container {
        max-width: 1200px;
        margin: 60px auto;
        background: white;
        border-radius: var(--radius);
        padding: 40px 50px;
        box-shadow: var(--shadow);
        animation: fadeIn 0.6s ease;
        border-top: 6px solid var(--primary);
        position: relative;
        overflow: hidden;
      }
      .container::before {
        content: "";
        position: absolute;
        top: -40px;
        right: -40px;
        width: 150px;
        height: 150px;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        opacity: 0.1;
        border-radius: 50%;
      }

      /* Header */
      .header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 2px solid rgba(37,99,235,0.15);
        padding-bottom: 10px;
        margin-bottom: 25px;
      }
      .header h2 {
        margin: 0;
        font-weight: 700;
        color: var(--primary);
        font-size: 1.6rem;
      }
      .back-btn {
        text-decoration: none;
        font-weight: 600;
        color: var(--primary);
        border: 1.8px solid var(--primary);
        padding: 8px 16px;
        border-radius: 10px;
        transition: 0.3s;
      }
      .back-btn:hover {
        background: var(--primary);
        color: white;
      }

      /* Label & Input */
      form label {
        display: block;
        font-weight: 600;
        margin-top: 16px;
        color: #334155;
      }
      form input, form select, form textarea {
        width: 100%;
        padding: 10px 14px;
        border-radius: 10px;
        border: 1.5px solid #d1d5db;
        font-size: 14px;
        background: #f9fafb;
        transition: all 0.25s ease;
        box-sizing: border-box;
      }
      form input:focus, form select:focus, form textarea:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(37,99,235,0.15);
        background: white;
      }

      /* Tombol simpan */
      button {
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        color: white;
        padding: 12px 24px;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        margin-top: 25px;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        transition: all 0.25s ease;
        display: inline-block;
      }
      button:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(37,99,235,0.4);
      }

      /* Select2 agar konsisten */
      .select2-container--default .select2-selection--single {
        height: 42px !important;
        border-radius: 10px !important;
        border: 1.5px solid #d1d5db !important;
        background: #f9fafb !important;
      }
      .select2-selection__rendered {
        line-height: 40px !important;
        font-family: 'Montserrat', sans-serif !important;
      }
      .select2-selection__arrow {
        top: 8px !important;
      }

      /* Animasi */
      @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
      }

      /* Responsif */
      @media (max-width: 700px) {
        .container {
          padding: 25px;
        }
        .header h2 {
          font-size: 1.3rem;
        }
      }
      </style>
</head>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<body>
  <div class="container">
    <div class="header">
      <h2>➕ Tambah Data Piutang</h2>
      <a href="index_kasir.php?page=kasir" class="back-btn">Kembali</a>
    </div>

    <form action="" method="POST">
      <!-- Dropdown Transaksi -->
      <label for="id_transaksi">Transaksi</label>
      <select name="id_transaksi" id="id_transaksi" required>
        <option value="">-- Pilih Transaksi --</option>
        <?php while ($row = mysqli_fetch_assoc($result_transaksi)) { ?>
          <option 
            value="<?= $row['id_transaksi'] ?>" 
            data-customer="<?= $row['id_customer'] ?>"
          >
            <?= $row['no_transaksi'] ?> - <?= $row['nama_customer'] ?>
          </option>
        <?php } ?>
      </select>

      <!-- Dropdown Customer -->
      <label for="id_customer">Customer</label>
      <select name="id_customer" id="id_customer" disabled>
        <option value="">-- Pilih Customer --</option>
        <?php
          $customers = mysqli_query($koneksi, "SELECT * FROM customers ORDER BY name ASC");
          while ($cust = mysqli_fetch_assoc($customers)) {
            echo "<option value='{$cust['id_customer']}'>{$cust['name']}</option>";
          }
        ?>
      </select>

      <!-- Tanggal bayar -->
      <label for="tanggal_bayar">Tanggal Bayar</label>
      <input type="date" name="tanggal_bayar" required>

      <!-- Jumlah bayar -->
      <label for="jumlah_bayar">Jumlah Bayar</label>
      <input type="text" name="jumlah_bayar_display" id="jumlah_bayar_display" placeholder="Masukkan jumlah pembayaran" required>
      <input type="hidden" name="jumlah_bayar" id="jumlah_bayar">

      <!-- Sisa piutang otomatis -->
      <label for="sisa_piutang">Sisa Piutang</label>
      <input type="text" name="sisa_piutang" id="sisa_piutang" readonly placeholder="Sisa piutang akan muncul otomatis">
     
      <!-- Keterangan -->
      <label for="keterangan">Keterangan</label>
      <textarea name="keterangan" rows="3" placeholder="Contoh: Pembayaran DP, Cicilan ke-2, dll"></textarea>

      <button type="submit" name="simpan">Simpan</button>
    </form>
  </div>

  <script>
    // Inisialisasi Select2 agar bisa search
    $('#id_transaksi, #id_customer').select2();

    // Saat transaksi dipilih → set customer otomatis & ambil sisa piutang
    $('#id_transaksi').on('change', function() {
      let selected = $(this).find(':selected');
      let idCustomer = selected.data('customer');
      $('#id_customer').val(idCustomer).trigger('change');

      // Ambil sisa piutang via AJAX
      let idTransaksi = $(this).val();
      if (idTransaksi) {
        $.ajax({
          url: 'get_sisa_piutang.php',
          method: 'GET',
          data: { id_transaksi: idTransaksi },
          dataType: 'json',
          success: function(res) {
            // Format sisa piutang jadi Rupiah
            const sisaFormatted = formatRupiah(res.sisa_piutang.toString(), 'Rp ');
            $('#sisa_piutang').val(sisaFormatted);
          }
        });
      }
    });

    // Fungsi format angka ke format Rupiah
    function formatRupiah(angka, prefix){
        let number_string = angka.replace(/[^,\d]/g, '').toString(),
            split = number_string.split(','),
            sisa  = split[0].length % 3,
            rupiah  = split[0].substr(0, sisa),
            ribuan  = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
            let separator = sisa ? '.' : '';
            rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] != undefined ? rupiah + ',' + split[1] : rupiah;
        return prefix == undefined ? rupiah : (rupiah ? 'Rp ' + rupiah : '');
    }

      const bayarDisplay = document.getElementById('jumlah_bayar_display');
      const bayarHidden = document.getElementById('jumlah_bayar');
      const sisaPiutangInput = document.getElementById('sisa_piutang');

      // Format Rupiah
      function formatRupiah(angka, prefix) {
        let number_string = angka.replace(/[^,\d]/g, '').toString(),
            split = number_string.split(','),
            sisa = split[0].length % 3,
            rupiah = split[0].substr(0, sisa),
            ribuan = split[0].substr(sisa).match(/\d{3}/gi);

        if (ribuan) {
          let separator = sisa ? '.' : '';
          rupiah += separator + ribuan.join('.');
        }

        rupiah = split[1] !== undefined ? rupiah + ',' + split[1] : rupiah;
        return prefix === undefined ? rupiah : (rupiah ? 'Rp ' + rupiah : '');
      }

      // Event ketika mengetik jumlah bayar
      bayarDisplay.addEventListener('keyup', function() {
        this.value = formatRupiah(this.value, 'Rp ');
        bayarHidden.value = this.value.replace(/[^0-9]/g, '');

        let sisa = sisaPiutangInput.value.replace(/[^0-9]/g, '') || 0;
        let bayar = bayarHidden.value || 0;

        // Jika melebihi sisa piutang
        if (parseInt(bayar) > parseInt(sisa)) {
          Swal.fire({
            icon: 'warning',
            title: 'Oops...',
            text: 'Jumlah bayar tidak boleh melebihi sisa piutang!',
            confirmButtonColor: '#3085d6',
            confirmButtonText: 'Oke, paham 👍'
          });

          // Kembalikan ke nilai maksimum
          bayarHidden.value = sisa;
          this.value = formatRupiah(sisa, 'Rp ');
        }
      });
  </script>

</body>
</html>
