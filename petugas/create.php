<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_petugas = sanitize($_POST['id_petugas']);
    $username = sanitize($_POST['username']);
    $password = md5(sanitize($_POST['password']));
    $nama_petugas = sanitize($_POST['nama_petugas']);
    $level = sanitize($_POST['level']);
    
    // Generate ID Petugas jika kosong
    if (empty($id_petugas)) {
        $last_id = mysqli_query($conn, "SELECT MAX(id_petugas) as last FROM tb_petugas");
        $last = mysqli_fetch_assoc($last_id);
        
        if ($last['last']) {
            // Cek format ID
            if (preg_match('/^PTG(\d+)$/', $last['last'], $matches)) {
                $num = (int) $matches[1] + 1;
                $id_petugas = 'PTG' . str_pad($num, 3, '0', STR_PAD_LEFT);
            } else {
                $id_petugas = 'PTG001';
            }
        } else {
            $id_petugas = 'PTG001';
        }
    }
    
    // Cek apakah username sudah ada
    $check_user = mysqli_query($conn, "SELECT * FROM tb_petugas WHERE username = '$username'");
    if (mysqli_num_rows($check_user) > 0) {
        $message = "Username sudah digunakan! Silakan pilih username lain.";
        $message_type = "warning";
    } else {
        $query = "INSERT INTO tb_petugas (id_petugas, username, password, nama_petugas, level) 
                  VALUES ('$id_petugas', '$username', '$password', '$nama_petugas', '$level')";
        
        if (mysqli_query($conn, $query)) {
            $message = "Data petugas berhasil ditambahkan!";
            $message_type = "success";
            header("refresh:2;url=index.php");
        } else {
            $message = "Gagal menambahkan data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

$title = "Tambah Data Petugas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data Petugas</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Tambah Data Petugas</h1>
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
                                    <input type="text" class="form-control" id="id_petugas" name="id_petugas" 
                                           placeholder="Kosongkan untuk generate otomatis">
                                    <div class="form-text">Format: PTG001, PTG002, dst.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" 
                                           required>
                                    <div class="form-text">Username untuk login</div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="password" name="password" 
                                               required minlength="6">
                                        <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">Minimal 6 karakter</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                                    <input type="password" class="form-control" id="confirm_password" 
                                           required minlength="6">
                                    <div class="invalid-feedback" id="passwordError">
                                        Password tidak cocok!
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="nama_petugas" class="form-label">Nama Lengkap</label>
                                    <input type="text" class="form-control" id="nama_petugas" name="nama_petugas" 
                                           required>
                                </div>
                                <div class="col-md-6">
                                    <label for="level" class="form-label">Level</label>
                                    <select class="form-select" id="level" name="level" required>
                                        <option value="">Pilih Level</option>
                                        <option value="admin">Administrator</option>
                                        <option value="petugas">Petugas</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="reset" class="btn btn-secondary">Reset</button>
                                <button type="submit" class="btn btn-primary" id="submitBtn">Simpan Data</button>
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
    
    // Password confirmation validation
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordError = document.getElementById('passwordError');
    const submitBtn = document.getElementById('submitBtn');
    
    function validatePassword() {
        if (password.value !== confirmPassword.value) {
            confirmPassword.classList.add('is-invalid');
            submitBtn.disabled = true;
        } else {
            confirmPassword.classList.remove('is-invalid');
            submitBtn.disabled = false;
        }
    }
    
    password.addEventListener('input', validatePassword);
    confirmPassword.addEventListener('input', validatePassword);
    
    // Auto generate ID if empty
    document.getElementById('id_petugas').addEventListener('blur', function() {
        if (!this.value.trim()) {
            fetch('../ajax/generate_id.php?type=petugas')
                .then(response => response.text())
                .then(data => {
                    if (data) {
                        this.value = data;
                    }
                });
        }
    });
    </script>
</body>
</html>