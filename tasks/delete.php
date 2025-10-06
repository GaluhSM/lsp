<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit();
}

require_once '../config/database.php';

$task_id = $_POST['task_id'];
$user_id = $_SESSION['user_id'];

if (empty($task_id)) {
    header('Location: ../index.php');
    exit();
}

try {
    $sql = "DELETE FROM tasks WHERE id = :task_id AND user_id = :user_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':task_id' => $task_id,
        ':user_id' => $user_id
    ]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success_message'] = "Tugas berhasil dihapus.";
    } else {

        $_SESSION['error_message'] = "Gagal menghapus tugas atau tugas tidak ditemukan.";
    }
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Terjadi kesalahan pada database.";
}

header('Location: ../index.php');
exit();
