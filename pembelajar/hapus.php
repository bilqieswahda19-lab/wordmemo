<?php
session_start();
require_once '../config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pembelajar') {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_GET['id'] ?? 0;

if ($id) {
    $database = new Database();
    $db = $database->getConnection();

    $stmt = $db->prepare("DELETE FROM kosakata WHERE id = :id AND user_id = :user_id");
    $stmt->execute([
        ':id' => $id,
        ':user_id' => $_SESSION['user_id']
    ]);
}

header("Location: ../index.php?msg=Kosakata berhasil dihapus!");
exit;
?>