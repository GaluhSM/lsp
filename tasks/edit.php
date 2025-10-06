<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

require_once '../config/database.php';

$errors = [];
$task_id = null;
$task = null;

if (isset($_GET['id'])) {
    $task_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    try {
        $sql_select = "SELECT * FROM tasks WHERE id = :task_id AND user_id = :user_id";
        $stmt_select = $pdo->prepare($sql_select);
        $stmt_select->execute([':task_id' => $task_id, ':user_id' => $user_id]);
        $task = $stmt_select->fetch();

        if (!$task) {
            $_SESSION['error_message'] = "Tugas tidak ditemukan atau Anda tidak memiliki izin untuk mengeditnya.";
            header('Location: ../index.php');
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Terjadi kesalahan pada database.";
        header('Location: ../index.php');
        exit();
    }
} else {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_tugas = trim($_POST['nama_tugas']);
    $deskripsi = trim($_POST['deskripsi']);
    $prioritas = $_POST['prioritas'];
    $status = $_POST['status'];
    $tanggal_jatuh_tempo = $_POST['tanggal_jatuh_tempo'];
    
    $posted_task_id = $_POST['task_id']; 
    $user_id = $_SESSION['user_id'];

    if (empty($nama_tugas)) $errors[] = "Nama tugas wajib diisi.";
    if (!in_array($prioritas, ['Kecil', 'Sedang', 'Tinggi'])) $errors[] = "Prioritas tidak valid.";
    if (!in_array($status, ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'])) $errors[] = "Status tidak valid.";
    if (empty($tanggal_jatuh_tempo)) $errors[] = "Tanggal jatuh tempo wajib diisi.";

    if (empty($errors)) {
        try {            
            $sql_update = "UPDATE tasks SET 
                            nama_tugas = :nama_tugas, 
                            deskripsi = :deskripsi, 
                            prioritas = :prioritas, 
                            status = :status, 
                            tanggal_jatuh_tempo = :tanggal_jatuh_tempo
                          WHERE id = :task_id AND user_id = :user_id";
            $stmt_update = $pdo->prepare($sql_update);
            $stmt_update->execute([
                ':nama_tugas' => $nama_tugas,
                ':deskripsi' => $deskripsi,
                ':prioritas' => $prioritas,
                ':status' => $status,
                ':tanggal_jatuh_tempo' => $tanggal_jatuh_tempo,
                ':task_id' => $posted_task_id, 
                ':user_id' => $user_id
            ]);
            $_SESSION['success_message'] = "Tugas berhasil diperbarui!";
            header('Location: ../index.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = "Gagal memperbarui tugas: " . $e->getMessage();
        }
    } else {
        $task['nama_tugas'] = $nama_tugas;
        $task['deskripsi'] = $deskripsi;
        $task['prioritas'] = $prioritas;
        $task['status'] = $status;
        $task['tanggal_jatuh_tempo'] = $tanggal_jatuh_tempo;
    }
}

$page_title = "Edit Tugas";
include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h3>Edit Tugas: <?php echo htmlspecialchars($task['nama_tugas']); ?></h3>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="edit.php?id=<?php echo htmlspecialchars($task_id); ?>" method="POST">
                    <input type="hidden" name="task_id" value="<?php echo htmlspecialchars($task['id']); ?>">

                    <div class="mb-3">
                        <label for="nama_tugas" class="form-label">Nama Tugas</label>
                        <input type="text" class="form-control" id="nama_tugas" name="nama_tugas" value="<?php echo htmlspecialchars($task['nama_tugas']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label">Deskripsi (Opsional)</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo htmlspecialchars($task['deskripsi']); ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="prioritas" class="form-label">Prioritas</label>
                            <select class="form-select" id="prioritas" name="prioritas" required>
                                <option value="Kecil" <?php if ($task['prioritas'] == 'Kecil') echo 'selected'; ?>>Kecil</option>
                                <option value="Sedang" <?php if ($task['prioritas'] == 'Sedang') echo 'selected'; ?>>Sedang</option>
                                <option value="Tinggi" <?php if ($task['prioritas'] == 'Tinggi') echo 'selected'; ?>>Tinggi</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Belum Dikerjakan" <?php if ($task['status'] == 'Belum Dikerjakan') echo 'selected'; ?>>Belum Dikerjakan</option>
                                <option value="Sedang Dikerjakan" <?php if ($task['status'] == 'Sedang Dikerjakan') echo 'selected'; ?>>Sedang Dikerjakan</option>
                                <option value="Selesai" <?php if ($task['status'] == 'Selesai') echo 'selected'; ?>>Selesai</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_jatuh_tempo" class="form-label">Tanggal Jatuh Tempo</label>
                        <input type="date" class="form-control" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" value="<?php echo htmlspecialchars($task['tanggal_jatuh_tempo']); ?>" required>
                    </div>
                    <div class="d-flex justify-content-end">
                        <a href="../index.php" class="btn btn-secondary me-2">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>