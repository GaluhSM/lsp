<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require_once 'config/database.php';

$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']); 
}

$user_id = $_SESSION['user_id'];
$tasks = [];

try {
    $sql = "SELECT * FROM tasks WHERE user_id = :user_id";
    $params = [':user_id' => $user_id];

    $search_term = '';
    if (!empty($_GET['search'])) {
        $search_term = trim($_GET['search']);        
        $sql .= " AND (nama_tugas LIKE :search OR deskripsi LIKE :search)";
        $params[':search'] = "%" . $search_term . "%";
    }

    $sort_order = 'tanggal_dibuat DESC'; 
    if (!empty($_GET['sort'])) {
        switch ($_GET['sort']) {
            case 'priority':
                $sort_order = "FIELD(prioritas, 'Tinggi', 'Sedang', 'Kecil'), tanggal_jatuh_tempo ASC";
                break;
            case 'due_date':
                $sort_order = 'tanggal_jatuh_tempo ASC';
                break;
            case 'created_at':
            default:
                $sort_order = 'tanggal_dibuat DESC';
                break;
        }
    }
    $sql .= " ORDER BY $sort_order";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tasks = $stmt->fetchAll();

} catch (PDOException $e) {
    $db_error = "Gagal mengambil data tugas.";
}

$page_title = "Dashboard Tugas";
include 'includes/header.php';
?>

<div class="container">
    <div class="row mb-4 align-items-center">
        <div class="col-md-6">
            <h1 class="h3">Daftar Tugas Anda</h1>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="tasks/create.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Tugas Baru
            </a>
        </div>
    </div>

    <?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>
    
    <?php if (isset($db_error)): ?>
    <div class="alert alert-danger"><?php echo $db_error; ?></div>
    <?php else: ?>

    <div class="card mb-4">
        <div class="card-body">
            <form action="index.php" method="GET" class="row g-3 align-items-center">
                <div class="col-md-7">
                    <input type="text" name="search" class="form-control" placeholder="Cari berdasarkan nama atau deskripsi..." value="<?php echo htmlspecialchars($search_term); ?>">
                </div>
                <div class="col-md-3">
                    <select name="sort" class="form-select">
                        <option value="created_at" <?php if(isset($_GET['sort']) && $_GET['sort'] == 'created_at') echo 'selected';?>>Urutkan berdasarkan Tanggal Dibuat</option>
                        <option value="due_date" <?php if(isset($_GET['sort']) && $_GET['sort'] == 'due_date') echo 'selected';?>>Urutkan berdasarkan Jatuh Tempo</option>
                        <option value="priority" <?php if(isset($_GET['sort']) && $_GET['sort'] == 'priority') echo 'selected';?>>Urutkan berdasarkan Prioritas</option>
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button type="submit" class="btn btn-info">Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="list-group">
        <?php if (empty($tasks)): ?>
            <div class="list-group-item text-center">
                <p class="mb-1">Anda belum memiliki tugas.</p>
                <a href="tasks/create.php">Mulai buat tugas pertama Anda!</a>
            </div>
        <?php else: ?>
            <?php foreach ($tasks as $task): 
                
                $task_class = '';
                if ($task['status'] == 'Selesai') {
                    $task_class = 'text-decoration-line-through text-muted';
                } else {
                    $due_date = new DateTime($task['tanggal_jatuh_tempo']);
                    $today = new DateTime();
                    $interval = $today->diff($due_date);
                    $days_left = (int)$interval->format('%r%a');

                    if ($days_left < 0) {
                        $task_class = 'list-group-item-danger'; 
                    } elseif ($days_left <= 3) {
                        $task_class = 'list-group-item-warning'; 
                    }
                }
            ?>
            <div class="list-group-item list-group-item-action flex-column align-items-start <?php echo $task_class; ?>">
                <div class="d-flex w-100 justify-content-between">
                    <h5 class="mb-1 <?php if($task['status'] == 'Selesai') echo 'text-decoration-line-through'; ?>"><?php echo htmlspecialchars($task['nama_tugas']); ?></h5>
                    <small>Jatuh Tempo: <?php echo date('d M Y', strtotime($task['tanggal_jatuh_tempo'])); ?></small>
                </div>
                <p class="mb-1 <?php if($task['status'] == 'Selesai') echo 'text-decoration-line-through'; ?>"><?php echo nl2br(htmlspecialchars($task['deskripsi'])); ?></p>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <div>
                        <span class="badge bg-<?php echo ($task['prioritas'] == 'Tinggi') ? 'danger' : (($task['prioritas'] == 'Sedang') ? 'warning' : 'info'); ?>"><?php echo htmlspecialchars($task['prioritas']); ?></span>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($task['status']); ?></span>
                    </div>
                    <div>
                        <a href="tasks/edit.php?id=<?php echo $task['id']; ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form action="tasks/delete.php" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus tugas ini?');">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-trash"></i> Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?> </div>

<?php include 'includes/footer.php'; ?>