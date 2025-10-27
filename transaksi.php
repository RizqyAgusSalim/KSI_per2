<?php
require_once 'config.php';
requireLogin();

$success = $error = '';

// Proses Transaksi
if (isset($_POST['proses'])) {
    verifyCSRFToken($_POST['csrf_token']);
    
    $id_pelanggan = (int)$_POST['id_pelanggan'];
    $tanggal = $_POST['tanggal_transaksi'];
    $produk_ids = $_POST['id_produk'];
    $jumlahs = $_POST['jumlah'];
    $total_harga = 0;
    
    try {
        $pdo->beginTransaction();
        
        // Validasi dan hitung total
        $details = [];
        foreach ($produk_ids as $key => $id_produk) {
            if (empty($id_produk)) continue;
            
            $jumlah = (int)$jumlahs[$key];
            if ($jumlah <= 0) {
                throw new Exception("Jumlah harus lebih dari 0!");
            }
            
            // Cek stok dan harga
            $stmt = $pdo->prepare("SELECT harga, stok FROM produk WHERE id_produk = ?");
            $stmt->execute([$id_produk]);
            $produk = $stmt->fetch();
            
            if (!$produk) {
                throw new Exception("Produk tidak ditemukan!");
            }
            
            if ($produk['stok'] < $jumlah) {
                throw new Exception("Stok tidak mencukupi!");
            }
            
            $subtotal = $produk['harga'] * $jumlah;
            $total_harga += $subtotal;
            
            $details[] = [
                'id_produk' => $id_produk,
                'jumlah' => $jumlah,
                'subtotal' => $subtotal
            ];
        }
        
        if (empty($details)) {
            throw new Exception("Minimal 1 produk harus dipilih!");
        }
        
        // Insert transaksi
        $stmt = $pdo->prepare("INSERT INTO transaksi (tanggal_transaksi, id_pelanggan, total_harga) VALUES (?, ?, ?)");
        $stmt->execute([$tanggal, $id_pelanggan, $total_harga]);
        $id_transaksi = $pdo->lastInsertId();
        
        // Insert detail dan update stok
        foreach ($details as $detail) {
            $stmt = $pdo->prepare("INSERT INTO detail_transaksi (id_transaksi, id_produk, jumlah, subtotal) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_transaksi, $detail['id_produk'], $detail['jumlah'], $detail['subtotal']]);
            
            // Update stok
            $stmt = $pdo->prepare("UPDATE produk SET stok = stok - ? WHERE id_produk = ?");
            $stmt->execute([$detail['jumlah'], $detail['id_produk']]);
        }
        
        $pdo->commit();
        $success = "Transaksi berhasil disimpan! Total: " . formatRupiah($total_harga);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Data untuk form
$pelanggan = $pdo->query("SELECT * FROM pelanggan ORDER BY nama_pelanggan")->fetchAll();
$produk = $pdo->query("SELECT * FROM produk WHERE stok > 0 ORDER BY nama_produk")->fetchAll();

include 'include/header.php';
?>

<h2>Transaksi Penjualan</h2>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show">
    <?= $success ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show">
    <?= $error ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="POST" id="formTransaksi">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Tanggal Transaksi</label>
                    <input type="date" name="tanggal_transaksi" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Pelanggan</label>
                    <select name="id_pelanggan" class="form-select" required>
                        <option value="">-- Pilih Pelanggan --</option>
                        <?php foreach ($pelanggan as $p): ?>
                        <option value="<?= $p['id_pelanggan'] ?>"><?= $p['nama_pelanggan'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <h5 class="mb-3">Detail Produk</h5>
            
            <div id="itemContainer">
                <div class="row mb-2 item-row">
                    <div class="col-md-5">
                        <select name="id_produk[]" class="form-select produk-select" required>
                            <option value="">-- Pilih Produk --</option>
                            <?php foreach ($produk as $p): ?>
                            <option value="<?= $p['id_produk'] ?>" 
                                    data-harga="<?= $p['harga'] ?>" 
                                    data-stok="<?= $p['stok'] ?>">
                                <?= $p['nama_produk'] ?> (Stok: <?= $p['stok'] ?>) - <?= formatRupiah($p['harga']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="number" name="jumlah[]" class="form-control jumlah-input" placeholder="Jumlah" min="1" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control subtotal-display" placeholder="Subtotal" readonly>
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-remove" disabled>
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="button" class="btn btn-success mb-3" id="btnTambahItem">
                <i class="bi bi-plus-circle"></i> Tambah Item
            </button>

            <div class="row">
                <div class="col-md-6 offset-md-6">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h4>Total: <span id="totalHarga">Rp 0</span></h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" name="proses" class="btn btn-primary btn-lg">
                    <i class="bi bi-save"></i> Proses Transaksi
                </button>
                <a href="riwayat_transaksi.php" class="btn btn-secondary btn-lg">
                    <i class="bi bi-clock-history"></i> Lihat Riwayat
                </a>
            </div>
        </form>
    </div>
</div>

<script>
let itemCount = 1;

// Tambah item baru
document.getElementById('btnTambahItem').addEventListener('click', function() {
    const container = document.getElementById('itemContainer');
    const newRow = container.querySelector('.item-row').cloneNode(true);
    
    // Reset values
    newRow.querySelectorAll('input, select').forEach(input => {
        input.value = '';
    });
    newRow.querySelector('.btn-remove').disabled = false;
    
    container.appendChild(newRow);
    itemCount++;
    attachEventListeners();
});

// Hapus item
function attachEventListeners() {
    document.querySelectorAll('.btn-remove').forEach(btn => {
        btn.onclick = function() {
            if (document.querySelectorAll('.item-row').length > 1) {
                this.closest('.item-row').remove();
                hitungTotal();
            }
        };
    });
    
    // Hitung subtotal saat produk atau jumlah berubah
    document.querySelectorAll('.produk-select, .jumlah-input').forEach(input => {
        input.addEventListener('change', function() {
            const row = this.closest('.item-row');
            const select = row.querySelector('.produk-select');
            const jumlahInput = row.querySelector('.jumlah-input');
            const subtotalDisplay = row.querySelector('.subtotal-display');
            
            if (select.value && jumlahInput.value) {
                const option = select.options[select.selectedIndex];
                const harga = parseFloat(option.dataset.harga);
                const stok = parseInt(option.dataset.stok);
                const jumlah = parseInt(jumlahInput.value);
                
                if (jumlah > stok) {
                    alert('Stok tidak mencukupi! Stok tersedia: ' + stok);
                    jumlahInput.value = stok;
                    return;
                }
                
                const subtotal = harga * jumlah;
                subtotalDisplay.value = 'Rp ' + subtotal.toLocaleString('id-ID');
            }
            
            hitungTotal();
        });
    });
}

function hitungTotal() {
    let total = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const select = row.querySelector('.produk-select');
        const jumlahInput = row.querySelector('.jumlah-input');
        
        if (select.value && jumlahInput.value) {
            const option = select.options[select.selectedIndex];
            const harga = parseFloat(option.dataset.harga);
            const jumlah = parseInt(jumlahInput.value);
            total += harga * jumlah;
        }
    });
    
    document.getElementById('totalHarga').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

attachEventListeners();
</script>

<?php include 'include/footer.php'; ?>