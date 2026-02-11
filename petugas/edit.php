<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../index.php');
    exit();
}

// Ambil ID dari parameter
if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$id = sanitize($_GET['id']);
$message = '';
$message_type = '';

// Ambil data yang akan diedit
$query = "SELECT * FROM tb_petugas WHERE id_petugas = '$id'";
$result = mysqli_query($conn, $query);
$petugas = mysqli_fetch_assoc($result);

if (!$petugas) {
    header('Location: index.php');
    exit();
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $nama_petugas = sanitize($_POST['nama_petugas']);
    $level = sanitize($_POST['level']);
    
    // Cek apakah username sudah digunakan oleh orang lain
    $check_user = mysqli_query($conn, "SELECT * FROM tb_petugas WHERE username = '$username' AND id_petugas != '$id'");
    if (mysqli_num_rows($check_user) > 0) {
        $message = "Username sudah digunakan oleh petugas lain!";
        $message_type = "warning";
    } else {
        // Jika password diubah
        if (!empty($_POST['password'])) {
            $password = md5(sanitize($_POST['password']));
            $update_query = "UPDATE tb_petugas SET 
                            username = '$username', 
                            password = '$password', 
                            nama_petugas = '$nama_petugas', 
                            level = '$level' 
                            WHERE id_petugas = '$id'";
        } else {
            $update_query = "UPDATE tb_petugas SET 
                            username = '$username', 
                            nama_petugas = '$nama_petugas', 
                            level = '$level' 
                            WHERE id_petugas = '$id'";
        }
        
        if (mysqli_query($conn, $update_query)) {
            $message = "Data petugas berhasil diperbarui!";
            $message_type = "success";
            header("refresh:2;url=index.php");
        } else {
            $message = "Gagal memperbarui data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

$title = "Edit Data Petugas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Petugas</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Data Petugas</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </div>
                
                <?php if($message): ?>
                <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <div class="card">
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="id_petugas" class="form-label">ID Petugas</label>
                                    <input type="text" class="form-control" id="id_petugas" 
                                           value="<?= $petugas['id_petugas'] ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?= $petugas['username'] ?>" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password Baru</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password" name="password" 
                                               placeholder="Kosongkan jika tidak ingin mengubah">
                                        <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">Kosongkan jika tidak ingin mengubah password</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="confirm_password" class="form-label">Konfirmasi Password Baru</label>
                                    <input type="password" class="form-control" id="confirm_password">
                                    <div class="invalid-feedback" id="passwordError">
                                        Password tidak cocok!
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="nama_petugas" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_petugas" name="nama_petugas" 
                                           value="<?= $petugas['nama_petugas'] ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="level" class="form-label">Level</label>
                                    <select class="form-select" id="level" name="level" required>
                                        <option value="admin" <?= $petugas['level'] == 'admin' ? 'selected' : '' ?>>Administrator</option>
                                        <option value="petugas" <?= $petugas['level'] == 'petugas' ? 'selected' : '' ?>>Petugas</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Tanggal Dibuat</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d/m/Y H:i', strtotime($petugas['created_at'])) ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Terakhir Diupdate</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d/m/Y H:i', strtotime($petugas['updated_at'])) ?>" readonly>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary" id="submitBtn">Update Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    // Toggle password visibility
    document.getElementById('togglePassword').addEventListener('click', function() {
        const password = document.getElementById('password');
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
    });
    
    // Password confirmation validation (hanya jika password diisi)
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordError = document.getElementById('passwordError');
    const submitBtn = document.getElementById('submitBtn');
    
    function validatePassword() {
        if (password.value !== '' || confirmPassword.value !== '') {
            if (password.value !== confirmPassword.value) {
                confirmPassword.classList.add('is-invalid');
                submitBtn.disabled = true;
            } else {
                confirmPassword.classList.remove('is-invalid');
                submitBtn.disabled = false;
            }
        } else {
            confirmPassword.classList.remove('is-invalid');
            submitBtn.disabled = false;
        }
    }
    
    password.addEventListener('input', validatePassword);
    confirmPassword.addEventListener('input', validatePassword);
    </script>
</body>
</html>