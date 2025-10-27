<?php
require_once 'config.php';
requireLogin();

$success = $error = '';

// CREATE
if (isset($_POST['tambah'])) {
    verifyCSRFToken($_POST['csrf_token']);
    
    $kode = clean($_POST['kode_produk']);
    $nama = clean($_POST['nama_produk']);
    $kategori = clean($_POST['kategori']);
    $harga = (float)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    
    if ($harga <= 0) {
        $error = 'Harga harus lebih dari 0!';
    } elseif ($stok < 0) {
        $error = 'Stok tidak boleh negatif!';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO produk (kode_produk, nama_produk, kategori, harga, stok) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$kode, $nama, $kategori, $harga, $stok]);
            $success = 'Produk berhasil ditambahkan!';
        } catch (PDOException $e) {
            $error = 'Kode produk sudah terdaftar!';
        }
    }
}

// UPDATE
if (isset($_POST['update'])) {
    verifyCSRFToken($_POST['csrf_token']);
    
    $id = (int)$_POST['id_produk'];
    $kode = clean($_POST['kode_produk']);
    $nama = clean($_POST['nama_produk']);
    $kategori = clean($_POST['kategori']);
    $harga = (float)$_POST['harga'];
    $stok = (int)$_POST['stok'];
    
    if ($harga <= 0) {
        $error = 'Harga harus lebih dari 0!';
    } elseif ($stok < 0) {
        $error = 'Stok tidak boleh negatif!';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE produk SET kode_produk = ?, nama_produk = ?, kategori = ?, harga = ?, stok = ? WHERE id_produk = ?");
            $stmt->execute([$kode, $nama, $kategori, $harga, $stok, $id]);
            $success = 'Produk berhasil diupdate!';
        } catch (PDOException $e) {
            $error = 'Kode produk sudah digunakan produk lain!';
        }
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM produk WHERE id_produk = ?");
        $stmt->execute([$id]);
        $success = 'Produk berhasil dihapus!';
    } catch (PDOException $e) {
        $error = 'Tidak dapat menghapus produk yang terkait dengan transaksi!';
    }
}

// READ
$stmt = $pdo->query("SELECT * FROM produk ORDER BY id_produk DESC");
$produk = $stmt->fetchAll();

include 'include/header.php';
?>

<h2>Data Produk</h2>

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

<div class="card mb-3">
    <div class="card-header">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
            <i class="bi bi-plus-circle"></i> Tambah Produk
        </button>
    </div>
    <div class="card-body">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($produk as $p): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($p['kode_produk']) ?></td>
                    <td><?= htmlspecialchars($p['nama_produk']) ?></td>
                    <td><?= htmlspecialchars($p['kategori']) ?></td>
                    <td><?= formatRupiah($p['harga']) ?></td>
                    <td>
                        <span class="badge <?= $p['stok'] < 20 ? 'bg-danger' : 'bg-success' ?>">
                            <?= $p['stok'] ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-sm btn-warning" onclick='editProduk(<?= json_encode($p, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?delete=<?= $p['id_produk'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
                            <i class="bi bi-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="mb-3">
                        <label class="form-label">Kode Produk</label>
                        <input type="text" name="kode_produk" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga</label>
                        <input type="number" name="harga" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="id_produk" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">Kode Produk</label>
                        <input type="text" name="kode_produk" id="edit_kode" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Produk</label>
                        <input type="text" name="nama_produk" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" id="edit_kategori" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Harga</label>
                        <input type="number" name="harga" id="edit_harga" class="form-control" step="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Stok</label>
                        <input type="number" name="stok" id="edit_stok" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="update" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editProduk(data) {
    document.getElementById('edit_id').value = data.id_produk;
    document.getElementById('edit_kode').value = data.kode_produk;
    document.getElementById('edit_nama').value = data.nama_produk;
    document.getElementById('edit_kategori').value = data.kategori;
    document.getElementById('edit_harga').value = data.harga;
    document.getElementById('edit_stok').value = data.stok;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php include 'include/footer.php'; ?>
