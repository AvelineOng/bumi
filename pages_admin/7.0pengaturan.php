<main class="main">
  <div class="header">
    <h2>Pengaturan</h2>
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
    <h3>Konfigurasi Sistem</h3>
    <p class="muted">Atur user, hak akses, periode akuntansi, dan backup data.</p>
    
    <div class="grid-4" style="margin-top:16px;gap:16px">
      <a href="index_admin.php?page=ku" class="card mini-card">
        <div class="icon">👤</div>
        <h4>Kelola User</h4>
        <p class="muted small">Tambah & edit user</p>
      </a>

      <a href="index_admin.php?page=kr" class="card mini-card">
        <div class="icon">🔐</div>
        <h4>Hak Akses</h4>
        <p class="muted small">Atur role & permissions</p>
      </a>

    </div>
  </section>
</main>

<style>
  .grid-4 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 16px;
  }

  .mini-card {
    text-align: center;
    padding: 20px;
    border-radius: 12px;
    transition: all 0.2s ease-in-out;
    cursor: pointer;
    background: var(--card);
    box-shadow: var(--shadow);
    text-decoration: none;
    color: inherit;
  }

  .mini-card:hover {
    background: #f0f7ff;
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  }

  .mini-card .icon {
    font-size: 28px;
    margin-bottom: 10px;
  }

  .mini-card h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
  }

  .mini-card .small {
    font-size: 13px;
  }
</style>
