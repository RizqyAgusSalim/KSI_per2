<?php
require_once 'config.php';
requireLogin();

// Get all transactions
$stmt = $pdo->query("
    SELECT t.*, p.nama_pelanggan 
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    ORDER BY t.tanggal_transaksi DESC, t.id_transaksi DESC
");
$transaksi = $stmt->fetchAll();

include 'includes/header.php';
?>

<h2>Riwayat Transaksi</h2>

<div class="card">
    <div class="card-body">
        <a href="transaksi.php" class="btn btn-primary mb-3">
            <i class="bi bi-plus-circle"></i> Transaksi Baru
        </a>
        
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
                <?php $no = 1; foreach ($transaksi as $t): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>#TRX<?= str_pad($t['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></td>
                    <td><?= date('d/m/Y', strtotime($t['tanggal_transaksi'])) ?></td>
                    <td><?= $t['nama_pelanggan'] ?></td>
                    <td><?= formatRupiah($t['total_harga']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-info" onclick="lihatDetail(<?= $t['id_transaksi'] ?>)">
                            <i class="bi bi-eye"></i> Detail
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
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