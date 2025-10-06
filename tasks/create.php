<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

require_once '../config/database.php';

$errors = [];

$nama_tugas = $deskripsi = $prioritas = $status = $tanggal_jatuh_tempo = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_tugas = trim($_POST['nama_tugas']);
    $deskripsi = trim($_POST['deskripsi']);
    $prioritas = $_POST['prioritas'];
    $status = $_POST['status'];
    $tanggal_jatuh_tempo = $_POST['tanggal_jatuh_tempo'];
    $user_id = $_SESSION['user_id'];

    if (empty($nama_tugas)) {
        $errors[] = "Nama tugas wajib diisi.";
    }
    if (!in_array($prioritas, ['Kecil', 'Sedang', 'Tinggi'])) {
        $errors[] = "Prioritas tidak valid.";
    }
    if (!in_array($status, ['Belum Dikerjakan', 'Sedang Dikerjakan', 'Selesai'])) {
        $errors[] = "Status tidak valid.";
    }
    if (empty($tanggal_jatuh_tempo)) {
        $errors[] = "Tanggal jatuh tempo wajib diisi.";
    }


    if (empty($errors)) {
        try {
            $sql = "INSERT INTO tasks (user_id, nama_tugas, deskripsi, prioritas, status, tanggal_jatuh_tempo) 
VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $user_id,
                $nama_tugas,
                $deskripsi,
                $prioritas,
                $status,
                $tanggal_jatuh_tempo
            ]);

            $_SESSION['success_message'] = "Tugas baru berhasil ditambahkan!";

            header('Location: ../index.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = "Gagal menyimpan tugas: " . $e->getMessage();
        }
    }
}

$page_title = "Tambah Tugas Baru";

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h3>Form Tambah Tugas</h3>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <?php foreach ($errors as $error): ?>
                            <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="create.php" method="POST">
                    <div class="mb-3">
                        <label for="nama_tugas" class="form-label">Nama Tugas</label>
                        <input type="text" class="form-control" id="nama_tugas" name="nama_tugas" value="<?php echo htmlspecialchars($nama_tugas); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="deskripsi" class="form-label">Deskripsi (Opsional)</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo htmlspecialchars($deskripsi); ?></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="prioritas" class="form-label">Prioritas</label>
                            <select class="form-select" id="prioritas" name="prioritas" required>
                                <option value="Kecil" <?php if ($prioritas == 'Kecil') echo 'selected'; ?>>Kecil</option>
                                <option value="Sedang" <?php if ($prioritas == 'Sedang') echo 'selected'; ?>>Sedang</option>
                                <option value="Tinggi" <?php if ($prioritas == 'Tinggi') echo 'selected'; ?>>Tinggi</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="Belum Dikerjakan" <?php if ($status == 'Belum Dikerjakan') echo 'selected'; ?>>Belum Dikerjakan</option>
                                <option value="Sedang Dikerjakan" <?php if ($status == 'Sedang Dikerjakan') echo 'selected'; ?>>Sedang Dikerjakan</option>
                                <option value="Selesai" <?php if ($status == 'Selesai') echo 'selected'; ?>>Selesai</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="tanggal_jatuh_tempo" class="form-label">Tanggal Jatuh Tempo</label>
                        <input type="date" class="form-control" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" value="<?php echo htmlspecialchars($tanggal_jatuh_tempo); ?>" required>
                    </div>
                    <div class="d-flex justify-content-end">
                        <a href="../index.php" class="btn btn-secondary me-2">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan Tugas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>