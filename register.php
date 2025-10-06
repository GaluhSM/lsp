<?php
session_start();

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

require_once 'config/database.php';

$errors = []; 
$username = ''; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {    
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username)) {
        $errors[] = "Username tidak boleh kosong.";
    }

    if (empty($password)) {
        $errors[] = "Password tidak boleh kosong.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal harus 8 karakter.";
    }
    
    if (empty($errors)) {
        try {
            $sql_check = "SELECT id FROM users WHERE username = ?";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->execute([$username]);

            if ($stmt_check->rowCount() > 0) {
                $errors[] = "Username sudah digunakan, silakan pilih yang lain.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $sql_insert = "INSERT INTO users (username, password) VALUES (?, ?)";
                $stmt_insert = $pdo->prepare($sql_insert);
                                
                $stmt_insert->execute([$username, $hashed_password]);

                header("Location: login.php?status=registered");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Terjadi kesalahan pada database: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Task Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="text-center mb-4">Buat Akun Baru</h2>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?>
                                <p class="mb-0"><?php echo htmlspecialchars($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo htmlspecialchars($username); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Minimal 8 karakter.</div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Register</button>
                        </div>
                    </form>
                    <hr>
                    <p class="text-center mb-0">Sudah punya akun? <a href="login.php">Login di sini</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>