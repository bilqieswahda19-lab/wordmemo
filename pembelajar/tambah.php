<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembelajar') {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();

    $sql = "INSERT INTO kosakata (user_id, bahasa, kata, arti, contoh_kalimat, jadwal_review, tingkat_kesulitan, status_pengulangan) 
            VALUES (:user_id, :bahasa, :kata, :arti, :contoh_kalimat, :jadwal_review, :tingkat_kesulitan, :status_pengulangan)";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':bahasa' => trim($_POST['bahasa']),
        ':kata' => trim($_POST['kata']),
        ':arti' => trim($_POST['arti']),
        ':contoh_kalimat' => trim($_POST['contoh_kalimat']),
        ':jadwal_review' => $_POST['jadwal_review'],
        ':tingkat_kesulitan' => $_POST['tingkat_kesulitan'],
        ':status_pengulangan' => $_POST['status_pengulangan']
    ]);

    header("Location: ../index.php?msg=Kosakata baru berhasil ditambahkan!");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Kosakata - WordMemo</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<div class="container mt-5 mb-5" style="max-width: 700px;">
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-plus-circle mr-1"></i> Catat Kosakata Baru</h3>
        </div>
        <form method="POST">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Bahasa Asing</label>
                        <input type="text" name="bahasa" class="form-control" placeholder="Contoh: Inggris, Spanyol, Jepang" required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Kosakata Baru</label>
                        <input type="text" name="kata" class="form-control" placeholder="Masukkan kata/frasa" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Arti / Terjemahan</label>
                    <input type="text" name="arti" class="form-control" placeholder="Masukkan arti dalam Bahasa Indonesia" required>
                </div>
                <div class="form-group">
                    <label>Contoh Kalimat</label>
                    <textarea name="contoh_kalimat" class="form-control" rows="3" placeholder="Buat contoh kalimat menggunakan kata tersebut..." required></textarea>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Jadwal Review</label>
                        <input type="date" name="jadwal_review" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Tingkat Kesulitan</label>
                        <select name="tingkat_kesulitan" class="form-control">
                            <option value="Rendah">Rendah</option>
                            <option value="Sedang" selected>Sedang</option>
                            <option value="Tinggi">Tinggi</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Status Pengulangan</label>
                        <select name="status_pengulangan" class="form-control">
                            <option value="Belum Diulang" selected>Belum Diulang</option>
                            <option value="Sudah Diulang">Sudah Diulang</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between">
                <a href="../index.php" class="btn btn-secondary">Kembali</a>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Kosakata</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>