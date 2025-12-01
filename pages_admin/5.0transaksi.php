<main class="main">
  <div class="header">
    <h2>Master Data</h2>
    <div style="display:flex;gap:12px;align-items:center">
      
      <?php
      $email = $_SESSION['email'];
      $nama = explode('@', $email)[0];
      ?>
      <div style="background:#fff;padding:8px 20px;border-radius:30px;box-shadow:0 2px 5px rgba(0,0,0,0.1);">
      👋 Hi, <b><?= $nama ?></b>
      </div>
    </div>
  </div>

  <section class="card">
    <p class="muted">Pilih jenis table yang ingin ditampilkan.</p>
    <div class="grid-4" style="margin-top:16px;gap:16px">
        <a href="index_admin.php?page=pemasukan" class="card report-card">
          <div class="icon">📈</div>
          <h4>Tabel Pemasukan</h4>
          <p class="muted small">Ringkasan pendapatan </p>
        </a>

        <a href="index_admin.php?page=tpengeluaran" class="card report-card">
          <div class="icon">📉</div>
          <h4>Tabel Pengeluaran</h4>
          <p class="muted small">Ringkasan Pengeluaran</p>
        </a>

        <a href="index_admin.php?page=piutang" class="card report-card">
          <div class="icon">📥</div>
          <h4>Tabel Piutang</h4>
          <p class="muted small">Ringkasan Piutang</p>
        </a>

        <a href="index_admin.php?page=hutang" class="card report-card">
          <div class="icon">📤</div>
          <h4>Tabel Hutang</h4>
          <p class="muted small">Ringkasan Hutang</p>
        </a>

      </div>
  </section>

</main>

<style>
  .grid-4 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
  }

  .report-card {
    text-align: center;
    padding: 20px;
    border-radius: 14px;
    transition: all 0.25s ease;
    cursor: pointer;
    background: var(--card);
    box-shadow: var(--shadow);
    text-decoration: none;
    color: inherit;
  }

  .report-card:hover {
    background: #f9fbff;
    transform: translateY(-4px);
    box-shadow: 0 6px 14px rgba(0,0,0,0.12);
  }

  .report-card .icon {
    font-size: 30px;
    margin-bottom: 12px;
  }

  .report-card h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
  }

  .report-card .small {
    font-size: 13px;
  }
</style>
