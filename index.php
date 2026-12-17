<?php
session_start();
require_once 'config/Database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$nama_lengkap = $_SESSION['nama_lengkap'];

// Fitur Pencarian & Filter
$keyword = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_validasi = isset($_GET['validasi']) ? $_GET['validasi'] : '';

// Query Statistik Dashboard
if ($role === 'pembelajar') {
    $statStmt = $db->prepare("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status_validasi = 'Valid' THEN 1 ELSE 0 END) as valid,
        SUM(CASE WHEN status_validasi = 'Menunggu Koreksi' THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN status_pengulangan = 'Belum Diulang' THEN 1 ELSE 0 END) as belum_diulang
        FROM kosakata WHERE user_id = :user_id");
    $statStmt->execute([':user_id' => $user_id]);
} else {
    // Mentor melihat seluruh data kosakata pembelajar
    $statStmt = $db->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status_validasi = 'Valid' THEN 1 ELSE 0 END) as valid,
        SUM(CASE WHEN status_validasi = 'Menunggu Koreksi' THEN 1 ELSE 0 END) as menunggu,
        SUM(CASE WHEN status_pengulangan = 'Belum Diulang' THEN 1 ELSE 0 END) as belum_diulang
        FROM kosakata");
}
$stats = $statStmt->fetch();

// --- LOGIKA PENCAPAIAN & LEVEL (GAMIFICATION) ---
$total_kata = (int)($stats['total'] ?? 0);
$total_valid = (int)($stats['valid'] ?? 0);
$total_menunggu = (int)($stats['menunggu'] ?? 0);
$total_sudah_diulang = $total_kata - (int)($stats['belum_diulang'] ?? 0);

// Hitung persentase penguasaan (kata valid / total kata)
$persen_valid = $total_kata > 0 ? round(($total_valid / $total_kata) * 100) : 0;

// Tentukan Level / Rank berdasarkan jumlah kata Valid
if ($total_valid >= 15) {
    $level_nama = "Polyglot Master";
    $level_ikon = "fas fa-crown";
    $level_warna = "linear-gradient(135deg, #f59e0b, #d97706)"; // Emas
    $target_berikut = 30;
    $pesan_level = "Luar biasa! Kamu sudah menguasai banyak kosakata tervalidasi.";
} elseif ($total_valid >= 5) {
    $level_nama = "Vocabulary Explorer";
    $level_ikon = "fas fa-medal";
    $level_warna = "linear-gradient(135deg, #6366f1, #4f46e5)"; // Indigo
    $target_berikut = 15;
    $pesan_level = "Hebat! Sedikit lagi menuju level Polyglot Master.";
} else {
    $level_nama = "Beginner Learner";
    $level_ikon = "fas fa-seedling";
    $level_warna = "linear-gradient(135deg, #10b981, #059669)"; // Emerald
    $target_berikut = 5;
    $pesan_level = "Awal yang bagus! Kumpulkan 5 kata Valid untuk naik level.";
}

// Daftar Achievement (Syarat otomatis true/false)
$achievements = [
    [
        'judul' => 'First Step',
        'deskripsi' => 'Catat minimal 1 kosakata pertama',
        'ikon' => 'fas fa-flag',
        'tercapai' => $total_kata >= 1
    ],
    [
        'judul' => 'Verified Word',
        'deskripsi' => 'Minimal 1 kata dinyatakan Valid oleh Mentor',
        'ikon' => 'fas fa-check-circle',
        'tercapai' => $total_valid >= 1
    ],
    [
        'judul' => 'Active Reviewer',
        'deskripsi' => 'Ulangi (review) minimal 3 kosakata',
        'ikon' => 'fas fa-sync-alt',
        'tercapai' => $total_sudah_diulang >= 3
    ],
    [
        'judul' => 'Word Collector',
        'deskripsi' => 'Kumpulkan minimal 10 kosakata',
        'ikon' => 'fas fa-layer-group',
        'tercapai' => $total_kata >= 10
    ]
];
// Query Daftar Kosakata
$sql = "SELECT k.*, u.nama_lengkap as nama_pembelajar 
        FROM kosakata k 
        JOIN users u ON k.user_id = u.id 
        WHERE 1=1";
$params = [];

if ($role === 'pembelajar') {
    $sql .= " AND k.user_id = :user_id";
    $params[':user_id'] = $user_id;
}

if (!empty($keyword)) {
    $sql .= " AND (k.kata LIKE :keyword OR k.arti LIKE :keyword OR k.bahasa LIKE :keyword)";
    $params[':keyword'] = "%$keyword%";
}

if (!empty($filter_validasi)) {
    $sql .= " AND k.status_validasi = :validasi";
    $params[':validasi'] = $filter_validasi;
}

$sql .= " ORDER BY k.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$daftar_kosakata = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - WordMemo</title>
    <!-- AdminLTE & FontAwesome CDN -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <span class="nav-link font-weight-bold text-primary">WordMemo — Kolaborasi Mentor & Pembelajar</span>
            </li>
        </ul>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item">
                <span class="nav-link">
                    <span class="badge badge-<?= $role === 'mentor' ? 'success' : 'primary'; ?> mr-2">
                        <?= strtoupper($role); ?>
                    </span>
                    <strong><?= htmlspecialchars($nama_lengkap); ?></strong>
                </span>
            </li>
            <li class="nav-item">
                <a href="auth/logout.php" class="btn btn-outline-danger btn-sm mt-1" onclick="return confirm('Yakin ingin keluar?')">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="index.php" class="brand-link text-center">
            <i class="fas fa-book-open mr-2"></i>
            <span class="brand-text font-weight-bold">WordMemo</span>
        </a>
        <div class="sidebar">
            <nav class="mt-3">
                <ul class="nav nav-pills nav-sidebar flex-column">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link active">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard Kosakata</p>
                        </a>
                    </li>
                    <?php if ($role === 'pembelajar'): ?>
                    <li class="nav-item">
                        <a href="pembelajar/tambah.php" class="nav-link">
                            <i class="nav-icon fas fa-plus-circle"></i>
                            <p>Catat Kosakata Baru</p>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Dashboard Pembelajaran</h1>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                <!-- Notifikasi Sukses -->
                <?php if (isset($_GET['msg'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-1"></i> <?= htmlspecialchars($_GET['msg']); ?>
                        <button type="button" class="close" data-dismiss="alert">×</button>
                    </div>
                <?php endif; ?>

                <!-- Kartu Statistik (Info Boxes) -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3><?= $stats['total'] ?? 0; ?></h3>
                                <p>Total Kosakata</p>
                            </div>
                            <div class="icon"><i class="fas fa-book"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3><?= $stats['valid'] ?? 0; ?></h3>
                                <p>Sudah Valid (Mentor)</p>
                            </div>
                            <div class="icon"><i class="fas fa-check-double"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3><?= $stats['menunggu'] ?? 0; ?></h3>
                                <p>Menunggu Koreksi</p>
                            </div>
                            <div class="icon"><i class="fas fa-clock"></i></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3><?= $stats['belum_diulang'] ?? 0; ?></h3>
                                <p>Perlu Diulang (Review)</p>
                            </div>
                            <div class="icon"><i class="fas fa-redo"></i></div>
                        </div>
                    </div>
                </div>
<!-- Panel Pencapaian & Gamification -->
<div class="row mb-4">
    <!-- Kartu Level & Progress Bar -->
    <div class="col-lg-5 mb-3 mb-lg-0">
        <div class="card h-100" style="overflow: hidden;">
            <div class="card-body d-flex flex-column justify-content-between p-4" style="background: <?= $level_warna; ?>; color: #fff; border-radius: 14px;">
                <div class="d-flex align-items-center mb-3">
                    <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); border-radius: 14px;">
                        <i class="<?= $level_ikon; ?> fa-2x"></i>
                    </div>
                    <div>
                        <small style="opacity: 0.85; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600;">
                            <?= $role === 'mentor' ? 'Status Kolaborasi Kelas' : 'Level Saat Ini'; ?>
                        </small>
                        <h4 class="font-weight-bold mb-0"><?= $level_nama; ?></h4>
                    </div>
                </div>
                <p class="mb-3" style="font-size: 0.9rem; opacity: 0.92;"><?= $pesan_level; ?></p>
                <div>
                    <div class="d-flex justify-content-between mb-1" style="font-size: 0.85rem;">
                        <span>Progress Penguasaan (Valid)</span>
                        <strong><?= $total_valid; ?> / <?= $total_kata; ?> kata (<?= $persen_valid; ?>%)</strong>
                    </div>
                    <div class="progress" style="height: 10px; background: rgba(255,255,255,0.25); border-radius: 99px;">
                        <div class="progress-bar bg-white" role="progressbar" style="width: <?= $persen_valid; ?>%; border-radius: 99px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kartu Daftar Badges / Achievement -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white border-0 pt-3 pb-0">
                <h3 class="card-title font-weight-bold" style="color: #1e293b;">
                    <i class="fas fa-trophy mr-2" style="color: #f59e0b;"></i> Pencapaian (Achievements)
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($achievements as $ach): ?>
                        <div class="col-sm-6 mb-3">
                            <div class="d-flex align-items-center p-2" style="border-radius: 10px; border: 1px solid <?= $ach['tercapai'] ? '#c7d2fe' : '#e2e8f0'; ?>; background: <?= $ach['tercapai'] ? '#eef2ff' : '#f8fafc'; ?>; opacity: <?= $ach['tercapai'] ? '1' : '0.65'; ?>;">
                                <div class="mr-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 10px; background: <?= $ach['tercapai'] ? '#4f46e5' : '#cbd5e1'; ?>; color: #fff;">
                                    <i class="<?= $ach['tercapai'] ? $ach['ikon'] : 'fas fa-lock'; ?>"></i>
                                </div>
                                <div>
                                    <div class="font-weight-bold" style="font-size: 0.9rem; color: #1e293b;">
                                        <?= $ach['judul']; ?>
                                        <?php if ($ach['tercapai']): ?>
                                            <span class="badge badge-success ml-1" style="font-size: 0.65rem;">Unlocked</span>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted d-block" style="line-height: 1.2;"><?= $ach['deskripsi']; ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>
                <!-- Card Tabel Kosakata -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold mt-1">
                            <i class="fas fa-list mr-1"></i> Daftar Kosakata & Evaluasi
                        </h3>
                        <div class="card-tools">
                            <?php if ($role === 'pembelajar'): ?>
                                <a href="pembelajar/tambah.php" class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus"></i> Tambah Kosakata
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Form Pencarian & Filter -->
                        <form method="GET" class="row mb-3">
                            <div class="col-md-5 mb-2">
                                <input type="text" name="search" class="form-control" placeholder="Cari kata, arti, atau bahasa..." value="<?= htmlspecialchars($keyword); ?>">
                            </div>
                            <div class="col-md-4 mb-2">
                                <select name="validasi" class="form-control">
                                    <option value="">-- Semua Status Validasi --</option>
                                    <option value="Menunggu Koreksi" <?= $filter_validasi === 'Menunggu Koreksi' ? 'selected' : ''; ?>>Menunggu Koreksi</option>
                                    <option value="Valid" <?= $filter_validasi === 'Valid' ? 'selected' : ''; ?>>Valid</option>
                                    <option value="Perlu Revisi" <?= $filter_validasi === 'Perlu Revisi' ? 'selected' : ''; ?>>Perlu Revisi</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-2">
                                <button type="submit" class="btn btn-secondary"><i class="fas fa-search"></i> Filter</button>
                                <a href="index.php" class="btn btn-light border">Reset</a>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>No</th>
                                        <?php if ($role === 'mentor'): ?>
                                            <th>Pembelajar</th>
                                        <?php endif; ?>
                                        <th>Bahasa & Kata</th>
                                        <th>Arti & Contoh Kalimat</th>
                                        <th>Jadwal Review & Kesulitan</th>
                                        <th>Status Validasi & Catatan Mentor</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($daftar_kosakata) > 0): ?>
                                        <?php $no = 1; foreach ($daftar_kosakata as $row): ?>
                                            <tr>
                                                <td><?= $no++; ?></td>
                                                <?php if ($role === 'mentor'): ?>
                                                    <td><strong><?= htmlspecialchars($row['nama_pembelajar']); ?></strong></td>
                                                <?php endif; ?>
                                                <td>
                                                    <span class="badge badge-info mb-1"><?= htmlspecialchars($row['bahasa']); ?></span><br>
                                                    <strong class="text-primary" style="font-size: 1.1em;"><?= htmlspecialchars($row['kata']); ?></strong>
                                                </td>
                                                <td>
                                                    <strong>Arti:</strong> <?= htmlspecialchars($row['arti']); ?><br>
                                                    <small class="text-muted"><em>"<?= htmlspecialchars($row['contoh_kalimat']); ?>"</em></small>
                                                </td>
                                                <td>
                                                    <small><i class="far fa-calendar-alt"></i> <?= date('d M Y', strtotime($row['jadwal_review'])); ?></small><br>
                                                    <?php
                                                        $badgeKesulitan = 'secondary';
                                                        if ($row['tingkat_kesulitan'] === 'Tinggi') $badgeKesulitan = 'danger';
                                                        elseif ($row['tingkat_kesulitan'] === 'Sedang') $badgeKesulitan = 'warning';
                                                        elseif ($row['tingkat_kesulitan'] === 'Rendah') $badgeKesulitan = 'success';
                                                    ?>
                                                    <span class="badge badge-<?= $badgeKesulitan; ?>"><?= $row['tingkat_kesulitan']; ?></span>
                                                    <span class="badge badge-<?= $row['status_pengulangan'] === 'Sudah Diulang' ? 'success' : 'light border'; ?>">
                                                        <?= $row['status_pengulangan']; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php
                                                        $badgeVal = 'warning';
                                                        if ($row['status_validasi'] === 'Valid') $badgeVal = 'success';
                                                        elseif ($row['status_validasi'] === 'Perlu Revisi') $badgeVal = 'danger';
                                                    ?>
                                                    <span class="badge badge-<?= $badgeVal; ?> mb-1"><?= $row['status_validasi']; ?></span><br>
                                                    <small class="text-dark">
                                                        <?= $row['catatan_mentor'] ? '<i class="fas fa-comment-dots text-primary"></i> ' . htmlspecialchars($row['catatan_mentor']) : '<span class="text-muted">Belum ada catatan</span>'; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <?php if ($role === 'pembelajar'): ?>
                                                        <a href="pembelajar/edit.php?id=<?= $row['id']; ?>" class="btn btn-warning btn-xs mb-1" title="Edit">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                        <a href="pembelajar/hapus.php?id=<?= $row['id']; ?>" class="btn btn-danger btn-xs mb-1" onclick="return confirm('Hapus kosakata ini?')" title="Hapus">
                                                            <i class="fas fa-trash"></i> Hapus
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="mentor/validasi.php?id=<?= $row['id']; ?>" class="btn btn-success btn-sm">
                                                            <i class="fas fa-check-circle"></i> Koreksi / Validasi
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">Belum ada data kosakata yang ditemukan.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <footer class="main-footer text-sm">
        <strong>Copyright © 2026 WordMemo.</strong> Sistem Informasi Pembelajaran Kosakata Bahasa Asing.
    </footer>
</div>

<!-- AdminLTE JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>