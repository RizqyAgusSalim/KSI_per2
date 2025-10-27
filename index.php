<?php
require_once 'config.php';
requireLogin();

// Statistik
$totalPelanggan = $pdo->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();
$totalProduk = $pdo->query("SELECT COUNT(*) FROM produk")->fetchColumn();
$totalTransaksiHariIni = $pdo->query("SELECT COUNT(*) FROM transaksi WHERE tanggal_transaksi = CURDATE()")->fetchColumn();
$omzetHariIni = $pdo->query("SELECT IFNULL(SUM(total_harga), 0) FROM transaksi WHERE tanggal_transaksi = CURDATE()")->fetchColumn();

// Transaksi 7 hari terakhir untuk grafik
$stmt = $pdo->query("
    SELECT DATE(tanggal_transaksi) as tanggal, SUM(total_harga) as total
    FROM transaksi
    WHERE tanggal_transaksi >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(tanggal_transaksi)
    ORDER BY tanggal
");
$grafikData = $stmt->fetchAll();

include 'include/header.php';
?>

<!-- ====== Navbar dengan Tombol Logout ====== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">📊 Dashboard Penjualan</a>
        <div class="d-flex ms-auto">
            <a href="logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Yakin ingin logout?')">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- ====== Statistik Cards ====== -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h5 class="card-title">Total Pelanggan</h5>
                <h2><?= $totalPelanggan ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h5 class="card-title">Total Produk</h5>
                <h2><?= $totalProduk ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h5 class="card-title">Transaksi Hari Ini</h5>
                <h2><?= $totalTransaksiHariIni ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h5 class="card-title">Omzet Hari Ini</h5>
                <h5><?= formatRupiah($omzetHariIni) ?></h5>
            </div>
        </div>
    </div>
</div>

<!-- ====== Grafik Penjualan dan Stok ====== -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5>Grafik Penjualan 7 Hari Terakhir</h5>
            </div>
            <div class="card-body">
                <canvas id="chartPenjualan" height="100"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5>Produk Stok Menipis</h5>
            </div>
            <div class="card-body">
                <?php
                $stokRendah = $pdo->query("SELECT nama_produk, stok FROM produk WHERE stok < 20 ORDER BY stok LIMIT 5")->fetchAll();
                if ($stokRendah):
                ?>
                <ul class="list-group">
                    <?php foreach ($stokRendah as $produk): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <?= htmlspecialchars($produk['nama_produk']) ?>
                        <span class="badge bg-danger"><?= $produk['stok'] ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted">Semua stok aman</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- ====== Chart Script ====== -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('chartPenjualan');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($grafikData, 'tanggal')) ?>,
        datasets: [{
            label: 'Omzet (Rp)',
            data: <?= json_encode(array_column($grafikData, 'total')) ?>,
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.2)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});
</script>

<?php include 'include/footer.php'; ?>
