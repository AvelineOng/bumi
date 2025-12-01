<main class="main" style="font-family:'Poppins',sans-serif;background:#f0f2f5;min-height:100vh;padding:30px;">
  <div class="header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;">
    <h2 style="font-weight:600;color:#222;">📊 Dashboard</h2>
    <?php
    $email = $_SESSION['email'];
    $nama = explode('@', $email)[0];
    ?>
    <div style="background:#fff;padding:8px 20px;border-radius:30px;box-shadow:0 2px 5px rgba(0,0,0,0.1);">
      👋 Hi, <b><?= ucfirst($nama) ?></b>
    </div>
  </div>

  <?php
  include 'koneksi.php';
  $total_customer = $conn->query("SELECT COUNT(*) AS total FROM customers")->fetch_assoc()['total'];
  $total_transaksi = $conn->query("SELECT COUNT(*) AS total FROM transaksi")->fetch_assoc()['total'];
  $total_hutang = $conn->query("SELECT COUNT(*) AS total FROM hutang")->fetch_assoc()['total'];

  // ===== Ambil Data Chart =====
  $chartData = ['labels' => [], 'data' => []];
  $sql = "
    SELECT 
      MONTH(tanggal_transaksi) AS bulan_num,
      DATE_FORMAT(tanggal_transaksi, '%M') AS bulan_nama,
      COUNT(*) AS jumlah
    FROM transaksi
    GROUP BY MONTH(tanggal_transaksi), DATE_FORMAT(tanggal_transaksi, '%M')
    ORDER BY bulan_num ASC
  ";
  $result = $conn->query($sql);
  while ($row = $result->fetch_assoc()) {
    $chartData['labels'][] = $row['bulan_nama'];
    $chartData['data'][] = $row['jumlah'];
  }
  ?>

  <!-- Kartu Statistik -->
  <section style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;">
    <div style="background:white;color:#333;padding:25px;border-radius:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);display:flex;align-items:center;gap:15px;">
      <div style="font-size:40px;color:#4e73df;">👥</div>
      <div>
        <h3 style="margin:0;font-weight:600;">Jumlah Customer</h3>
        <p style="font-size:26px;font-weight:bold;margin:5px 0 0;color:#4e73df;"><?= $total_customer ?></p>
      </div>
    </div>

    <div style="background:white;color:#333;padding:25px;border-radius:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);display:flex;align-items:center;gap:15px;">
      <div style="font-size:40px;color:#1cc88a;">💰</div>
      <div>
        <h3 style="margin:0;font-weight:600;">Jumlah Transaksi</h3>
        <p style="font-size:26px;font-weight:bold;margin:5px 0 0;color:#1cc88a;"><?= $total_transaksi ?></p>
      </div>
    </div>

    <div style="background:white;color:#333;padding:25px;border-radius:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);display:flex;align-items:center;gap:15px;">
      <div style="font-size:40px;color:#f6c23e;">📉</div>
      <div>
        <h3 style="margin:0;font-weight:600;">Jumlah Hutang</h3>
        <p style="font-size:26px;font-weight:bold;margin:5px 0 0;color:#e6b500;"><?= $total_hutang ?></p>
      </div>
    </div>
  </section>

  <!-- Grafik Transaksi -->
  <section style="margin-top:40px;background:#fff;padding:25px;border-radius:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);">
    <h3 style="margin-bottom:20px;color:#333;">📈 Grafik Jumlah Transaksi per Bulan</h3>
    <canvas id="chartTransaksi" style="width:100%;height:300px;"></canvas>
  </section>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script>
  const ctx = document.getElementById('chartTransaksi');
  const chart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($chartData['labels']) ?>,
      datasets: [{
        label: 'Jumlah Transaksi',
        data: <?= json_encode($chartData['data']) ?>,
        backgroundColor: [
          '#4e73df','#1cc88a','#36b9cc','#f6c23e','#e74a3b','#858796','#20c997','#fd7e14'
        ],
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      scales: { y: { beginAtZero: true } },
      plugins: {
        legend: { display: false },
        tooltip: {
          backgroundColor: '#333',
          titleColor: '#fff',
          bodyColor: '#fff'
        }
      }
    }
  });
  </script>
</main>
