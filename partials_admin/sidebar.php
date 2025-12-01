<aside class="sidebar">
  <div class="logo-wrap">
      <img src="assets/logo.png" class="logo">
  </div>
  <div class="brand">Goldy Petshop</div>
  <div class="small">Sistem Informasi Akuntansi</div>
  <nav class="nav">
    <a href="?page=dashboard" class="<?= $page=='dashboard'?'active':'' ?>">Dashboard</a>

    <a href="?page=daftar_produk" class="<?= $page=='daftar_produk'?'active':'' ?>">Daftar Produk</a>

    <a href="?page=pengeluaran" class="<?= 
    ($page=='pengeluaran' || in_array($page, ['catat_pembelian', 'catat_hutang', 'catat_biaya'])) ? 'active' : '' 
    ?>">Pencatatan Pembelian</a>

    <a href="?page=master" class="<?= 
    ($page=='master' || in_array($page, ['customer', 'supplier', 'akun'])) ? 'active' : '' 
    ?>">Master Data</a>

    <a href="?page=transaksi" class="<?= 
    ($page=='transaksi' || in_array($page, ['pemasukan', 'tpengeluaran', 'piutang', 'hutang', 'detail_pemasukan', 'detail_pengeluaran'])) ? 'active' : '' 
    ?>">Tabel Transaksi</a>

    <a href="?page=laporan" class="<?= 
    ($page=='laporan' || in_array($page, ['jurnal', 'bb', 'kp', 'kh'])) ? 'active' : '' 
    ?>">Laporan</a>

    <a href="?page=pengaturan" class="<?= 
    ($page=='pengaturan' || in_array($page, ['pengaturan', 'ku', 'kr'])) ? 'active' : '' 
    ?>">Pengaturan</a>

  </nav>
</aside>
