<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembelajar') {
    header("Location: ../auth/login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'] ?? 0;
$stmt = $db->prepare("SELECT * FROM kosakata WHERE id = :id AND user_id = :user_id");
$stmt->execute([':id' => $id, ':user_id' => $_SESSION['user_id']]);
$data = $stmt->fetch();

if (!$data) {
    header("Location: ../index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Jika direvisi oleh pembelajar, status validasi kembali ke 'Menunggu Koreksi'
    $sql = "UPDATE kosakata SET 
            bahasa = :bahasa, kata = :kata, arti = :arti, contoh_kalimat = :contoh_kalimat,
            jadwal_review = :jadwal_review, tingkat_kesulitan = :tingkat_kesulitan,
            status_pengulangan = :status_pengulangan, status_validasi = 'Menunggu Koreksi'
            WHERE id = :id AND user_id = :user_id";

    $updateStmt = $db->prepare($sql);
    $updateStmt->execute([
        ':bahasa' => trim($_POST['bahasa']),
        ':kata' => trim($_POST['kata']),
        ':arti' => trim($_POST['arti']),
        ':contoh_kalimat' => trim($_POST['contoh_kalimat']),
        ':jadwal_review' => $_POST['jadwal_review'],
        ':tingkat_kesulitan' => $_POST['tingkat_kesulitan'],
        ':status_pengulangan' => $_POST['status_pengulangan'],
        ':id' => $id,
        ':user_id' => $_SESSION['user_id']
    ]);

    header("Location: ../index.php?msg=Kosakata berhasil diperbarui!");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Kosakata - WordMemo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<div class="container mt-5 mb-5" style="max-width: 700px;">
    <div class="card card-warning">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-edit mr-1"></i> Edit Kosakata</h3>
        </div>
        <form method="POST">
            <div class="card-body">
                <?php if ($data['catatan_mentor']): ?>
                    <div class="alert alert-info">
                        <strong>Catatan Mentor sebelumnya:</strong> <?= htmlspecialchars($data['catatan_mentor']); ?>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Bahasa Asing</label>
                        <input type="text" name="bahasa" class="form-control" value="<?= htmlspecialchars($data['bahasa']); ?>" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Kosakata</label>
                        <input type="text" name="kata" class="form-control" value="<?= htmlspecialchars($data['kata']); ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Arti / Terjemahan</label>
                    <input type="text" name="arti" class="form-control" value="<?= htmlspecialchars($data['arti']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Contoh Kalimat</label>
                    <textarea name="contoh_kalimat" class="form-control" rows="3" required><?= htmlspecialchars($data['contoh_kalimat']); ?></textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Jadwal Review</label>
                        <input type="date" name="jadwal_review" class="form-control" value="<?= $data['jadwal_review']; ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Tingkat Kesulitan</label>
                        <select name="tingkat_kesulitan" class="form-control">
                            <option value="Rendah" <?= $data['tingkat_kesulitan'] === 'Rendah' ? 'selected' : ''; ?>>Rendah</option>
                            <option value="Sedang" <?= $data['tingkat_kesulitan'] === 'Sedang' ? 'selected' : ''; ?>>Sedang</option>
                            <option value="Tinggi" <?= $data['tingkat_kesulitan'] === 'Tinggi' ? 'selected' : ''; ?>>Tinggi</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Status Pengulangan</label>
                        <select name="status_pengulangan" class="form-control">
                            <option value="Belum Diulang" <?= $data['status_pengulangan'] === 'Belum Diulang' ? 'selected' : ''; ?>>Belum Diulang</option>
                            <option value="Sudah Diulang" <?= $data['status_pengulangan'] === 'Sudah Diulang' ? 'selected' : ''; ?>>Sudah Diulang</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="../index.php" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>