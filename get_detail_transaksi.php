<?php
require_once 'config.php';
requireLogin();

$id = (int)$_GET['id'];

// Get transaction info
$stmt = $pdo->prepare("
    SELECT t.*, p.nama_pelanggan, p.email, p.no_hp, p.alamat
    FROM transaksi t
    JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
    WHERE t.id_transaksi = ?
");
$stmt->execute([$id]);
$transaksi = $stmt->fetch();

// Get detail items
$stmt = $pdo->prepare("
    SELECT dt.*, pr.nama_produk, pr.kode_produk
    FROM detail_transaksi dt
    JOIN produk pr ON dt.id_produk = pr.id_produk
    WHERE dt.id_transaksi = ?
");
$stmt->execute([$id]);
$details = $stmt->fetchAll();

if (!$transaksi) {
    echo "<p class='text-danger'>Transaksi tidak ditemukan!</p>";
    exit;
}
?>

<div class="row mb-3">
    <div class="col-md-6">
        <h6>Informasi Transaksi</h6>
        <table class="table table-sm">
            <tr>
                <td width="40%">ID Transaksi</td>
                <td><strong>#TRX<?= str_pad($transaksi['id_transaksi'], 5, '0', STR_PAD_LEFT) ?></strong></td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td><?= date('d F Y', strtotime($transaksi['tanggal_transaksi'])) ?></td>
            </tr>
        </table>
    </div>
    <div class="col-md-6">
        <h6>Informasi Pelanggan</h6>
        <table class="table table-sm">
            <tr>
                <td width="40%">Nama</td>
                <td><?= $transaksi['nama_pelanggan'] ?></td>
            </tr>
            <tr>
                <td>Email</td>
                <td><?= $transaksi['email'] ?></td>
            </tr>
            <tr>
                <td>No HP</td>
                <td><?= $transaksi['no_hp'] ?></td>
            </tr>
        </table>
    </div>
</div>

<h6>Detail Produk</h6>
<table class="table table-bordered">
    <thead class="table-light">
        <tr>
            <th>No</th>
            <th>Kode Produk</th>
            <th>Nama Produk</th>
            <th>Jumlah</th>
            <th>Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; foreach ($details as $d): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $d['kode_produk'] ?></td>
            <td><?= $d['nama_produk'] ?></td>
            <td><?= $d['jumlah'] ?></td>
            <td><?= formatRupiah($d['subtotal']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <th colspan="4" class="text-end">Total Harga:</th>
            <th><?= formatRupiah($transaksi['total_harga']) ?></th>
        </tr>
    </tbody>
</table>