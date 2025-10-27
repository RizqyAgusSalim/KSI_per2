<?php
require_once 'config.php';
requireLogin();

$success = $error = '';

// CREATE
if (isset($_POST['tambah'])) {
    verifyCSRFToken($_POST['csrf_token']);
    
    $nama = clean($_POST['nama_pelanggan']);
    $email = clean($_POST['email']);
    $no_hp = clean($_POST['no_hp']);
    $alamat = clean($_POST['alamat']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO pelanggan (nama_pelanggan, email, no_hp, alamat) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nama, $email, $no_hp, $alamat]);
            $success = 'Pelanggan berhasil ditambahkan!';
        } catch (PDOException $e) {
            $error = 'Email sudah terdaftar!';
        }
    }
}

// UPDATE
if (isset($_POST['update'])) {
    verifyCSRFToken($_POST['csrf_token']);
    
    $id = (int)$_POST['id_pelanggan'];
    $nama = clean($_POST['nama_pelanggan']);
    $email = clean($_POST['email']);
    $no_hp = clean($_POST['no_hp']);
    $alamat = clean($_POST['alamat']);
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid!';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE pelanggan SET nama_pelanggan = ?, email = ?, no_hp = ?, alamat = ? WHERE id_pelanggan = ?");
            $stmt->execute([$nama, $email, $no_hp, $alamat, $id]);
            $success = 'Pelanggan berhasil diupdate!';
        } catch (PDOException $e) {
            $error = 'Email sudah digunakan pelanggan lain!';
        }
    }
}

// DELETE
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?");
        $stmt->execute([$id]);
        $success = 'Pelanggan berhasil dihapus!';
    } catch (PDOException $e) {
        $error = 'Tidak dapat menghapus pelanggan yang memiliki transaksi!';
    }
}

// READ
$stmt = $pdo->query("SELECT * FROM pelanggan ORDER BY id_pelanggan DESC");
$pelanggan = $stmt->fetchAll();

include 'include/header.php';
?>

<h2>Data Pelanggan</h2>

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
            <i class="bi bi-plus-circle"></i> Tambah Pelanggan
        </button>
    </div>
    <div class="card-body">
        <table class="table table-striped table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No HP</th>
                    <th>Alamat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($pelanggan as $p): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($p['nama_pelanggan']) ?></td>
                    <td><?= htmlspecialchars($p['email']) ?></td>
                    <td><?= htmlspecialchars($p['no_hp']) ?></td>
                    <td><?= htmlspecialchars($p['alamat']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning" onclick='editPelanggan(<?= json_encode($p) ?>)'>
                            <i class="bi bi-pencil"></i>
                        </button>
                        <a href="?delete=<?= $p['id_pelanggan'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus?')">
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
                    <h5 class="modal-title">Tambah Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No HP</label>
                        <input type="text" name="no_hp" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="3"></textarea>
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
                    <h5 class="modal-title">Edit Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                    <input type="hidden" name="id_pelanggan" id="edit_id">
                    <div class="mb-3">
                        <label class="form-label">Nama Pelanggan</label>
                        <input type="text" name="nama_pelanggan" id="edit_nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No HP</label>
                        <input type="text" name="no_hp" id="edit_hp" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="edit_alamat" class="form-control" rows="3"></textarea>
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
function editPelanggan(data) {
    document.getElementById('edit_id').value = data.id_pelanggan;
    document.getElementById('edit_nama').value = data.nama_pelanggan;
    document.getElementById('edit_email').value = data.email;
    document.getElementById('edit_hp').value = data.no_hp;
    document.getElementById('edit_alamat').value = data.alamat;
    new bootstrap.Modal(document.getElementById('modalEdit')).show();
}
</script>

<?php include 'include/footer.php'; ?>
