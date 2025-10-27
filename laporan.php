<?php
require_once 'config.php';
requireLogin();

// Filter
$tanggal_dari = $_GET['dari'] ?? date('Y-m-01');
$tanggal_sampai = $_GET['sampai'] ?? date('Y-m-d');

// Query laporan
$stmt = $pdo->prepare("
    SELECT t.*, p.nama_pelanggan
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    WHERE t.tanggal_transaksi BETWEEN ? AND ?
    ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC
");
$stmt->execute([$tanggal_dari, $tanggal_sampai]);
$laporan = $stmt->fetchAll();

// Hitung total omzet
$total_omzet = array_sum(array_column($laporan, 'total_harga'));
$total_transaksi = count($laporan);

include 'include/header.php';
?>

<h2>Laporan Penjualan</h2>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="dari" class="form-control" value="<?= $tanggal_dari ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="sampai" class="form-control" value="<?= $tanggal_sampai ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary d-block w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-6">
        <div class="card bg-success text-white">
            <div class="card-body">
                <h6>Total Transaksi</h6>
                <h3><?= $total_transaksi ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <h6>Total Omzet</h6>
                <h3><?= formatRupiah($total_omzet) ?></h3>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h5>Data Transaksi</h5>
        <div>
            <a href="export_excel.php?dari=<?= $tanggal_dari ?>&sampai=<?= $tanggal_sampai ?>" class="btn btn-success">
                <i class="bi bi-file-excel"></i> Export Excel
            </a>
            <a href="export_pdf.php?dari=<?= $tanggal_dari ?>&sampai=<?= $tanggal_sampai ?>" class="btn btn-danger" target="_blank">
                <i class="bi bi-file-pdf"></i> Export PDF
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($laporan)): ?>
            <div class="alert alert-info">Tidak ada data transaksi pada periode ini.</div>
        <?php else: ?>
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Transaksi</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    <th>Total Harga</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($laporan as $l): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>#TRX<?= str_pad($l['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td><?= date('d/m/Y', strtotime($l['tanggal_transaksi'])) ?></td>
                    <td><?= $l['nama_pelanggan'] ?></td>
                    <td><?= formatRupiah($l['total_harga']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="lihatDetail(<?= $l['id_transaksi'] ?>)">
                            <i class="bi bi-eye"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-primary">
                    <th colspan="4" class="text-end">TOTAL</th>
                    <th colspan="2"><?= formatRupiah($total_omzet) ?></th>
                </tr>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="modalDetail">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailContent">
                <div class="text-center">
                    <div class="spinner-border" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function lihatDetail(id) {
    const modal = new bootstrap.Modal(document.getElementById('modalDetail'));
    modal.show();
    
    fetch('get_detail_transaksi.php?id=' + id)
        .then(response => response.text())
        .then(data => {
            document.getElementById('detailContent').innerHTML = data;
        });
}
</script>

<?php include 'include/footer.php'; ?>