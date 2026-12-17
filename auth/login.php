<?php
session_start();
require_once '../config/Database.php';


if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        $database = new Database();
        $db = $database->getConnection();

        $query = "SELECT id, nama_lengkap, username, password, role FROM users WHERE username = :username LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();

        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Simpan data user ke session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header("Location: ../index.php");
            exit;
        } else {
            $error = "Username atau password salah!";
        }
    } else {
        $error = "Harap isi username dan password.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WordMemo</title>
    <!-- Bootstrap 5 & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #6f8ce2 0%, #303e68 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.2);
            max-width: 420px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="card login-card p-4">
        <div class="card-body">
            <div class="text-center mb-4">
                <i class="fas fa-book-open fa-3x text-primary mb-2"></i>
                <h3 class="fw-bold text-dark">WordMemo</h3>
                <p class="text-muted small">Sistem Dokumentasi & Evaluasi Kosakata Bahasa Asing</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 small">
                    <i class="fas fa-exclamation-circle me-1"></i> <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" name="username" id="username" class="form-control" placeholder="Masukkan username" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                    <i class="fas fa-sign-in-alt me-1"></i> Masuk ke Sistem
                </button>
            </form>

            <hr class="my-4">
            <div class="text-center">
                <p class="text-muted small mb-2">Akun Uji Coba (Klik untuk isi otomatis):</p>
                <button type="button" class="btn btn-outline-primary btn-sm me-1" onclick="fillDemo('pembelajar')">
                    <i class="fas fa-user-graduate me-1"></i> Pembelajar
                </button>
                <button type="button" class="btn btn-outline-success btn-sm" onclick="fillDemo('mentor')">
                    <i class="fas fa-chalkboard-teacher me-1"></i> Mentor
                </button>
            </div>
        </div>
    </div>

    <script>
        function fillDemo(role) {
            document.getElementById('username').value = role;
            document.getElementById('password').value = 'password';
        }
    </script>
</body>
</html>