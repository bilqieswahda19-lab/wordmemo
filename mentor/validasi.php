<?php
session_start();
require_once '../config/Database.php';

// Proteksi halaman: hanya role 'mentor' yang boleh mengakses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'mentor') {
    header("Location: ../auth/login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'] ?? 0;

// Ambil detail kosakata beserta nama pembelajarnya
$stmt = $db->prepare("SELECT k.*, u.nama_lengkap as nama_pembelajar 
                      FROM kosakata k 
                      JOIN users u ON k.user_id = u.id 
                      WHERE k.id = :id");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch();

if (!$data) {
    header("Location: ../index.php");
    exit;
}

// Proses simpan hasil evaluasi mentor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status_validasi = $_POST['status_validasi'];
    $catatan_mentor = trim($_POST['catatan_mentor']);

    $updateSql = "UPDATE kosakata 
                  SET status_validasi = :status_validasi, catatan_mentor = :catatan_mentor 
                  WHERE id = :id";
    $updateStmt = $db->prepare($updateSql);
    $updateStmt->execute([
        ':status_validasi' => $status_validasi,
        ':catatan_mentor' => $catatan_mentor,
        ':id' => $id
    ]);

    header("Location: ../index.php?msg=Evaluasi dan validasi kosakata berhasil disimpan!");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evaluasi & Validasi Kosakata - WordMemo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<div class="container mt-5 mb-5" style="max-width: 720px;">
    <div class="card card-success card-outline shadow-sm">
        <div class="card-header">
            <h3 class="card-title font-weight-bold text-success">
                <i class="fas fa-check-circle mr-1"></i> Evaluasi & Validasi Kosakata Pembelajar
            </h3>
        </div>
        <div class="card-body">
            <!-- Detail Kosakata yang Diajukan Pembelajar (Read-Only) -->
            <div class="bg-light p-3 rounded border mb-4">
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Nama Pembelajar:</div>
                    <div class="col-sm-8 font-weight-bold"><?= htmlspecialchars($data['nama_pembelajar']); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Bahasa & Kosakata:</div>
                    <div class="col-sm-8">
                        <span class="badge badge-info mr-1"><?= htmlspecialchars($data['bahasa']); ?></span>
                        <strong class="text-primary" style="font-size: 1.15em;"><?= htmlspecialchars($data['kata']); ?></strong>
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Arti / Terjemahan:</div>
                    <div class="col-sm-8"><?= htmlspecialchars($data['arti']); ?></div>
                </div>
                <div class="row mb-2">
                    <div class="col-sm-4 text-muted">Contoh Kalimat:</div>
                    <div class="col-sm-8 font-italic">"<?= htmlspecialchars($data['contoh_kalimat']); ?>"</div>
                </div>
                <div class="row">
                    <div class="col-sm-4 text-muted">Tingkat Kesulitan:</div>
                    <div class="col-sm-8">
                        <span class="badge badge-secondary"><?= $data['tingkat_kesulitan']; ?></span>
                        <small class="text-muted ml-2">(Jadwal Review: <?= date('d M Y', strtotime($data['jadwal_review'])); ?>)</small>
                    </div>
                </div>
            </div>

            <!-- Form Koreksi Mentor -->
            <form method="POST">
                <div class="form-group">
                    <label class="font-weight-bold">Status Validasi</label>
                    <select name="status_validasi" class="form-control" required>
                        <option value="Menunggu Koreksi" <?= $data['status_validasi'] === 'Menunggu Koreksi' ? 'selected' : ''; ?>>Menunggu Koreksi</option>
                        <option value="Valid" <?= $data['status_validasi'] === 'Valid' ? 'selected' : ''; ?>>Valid (Sudah Tepat)</option>
                        <option value="Perlu Revisi" <?= $data['status_validasi'] === 'Perlu Revisi' ? 'selected' : ''; ?>>Perlu Revisi</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="font-weight-bold">Catatan Koreksi / Masukan Mentor</label>
                    <textarea name="catatan_mentor" class="form-control" rows="4" placeholder="Tuliskan koreksi tata bahasa, ejaan, atau apresiasi penggunaan kalimat..." required><?= htmlspecialchars($data['catatan_mentor'] ?? ''); ?></textarea>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="../index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save mr-1"></i> Simpan Hasil Evaluasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>