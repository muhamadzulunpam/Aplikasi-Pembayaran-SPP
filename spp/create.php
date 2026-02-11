<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_spp = sanitize($_POST['id_spp']);
    $tahun = sanitize($_POST['tahun']);
    $nominal = sanitize($_POST['nominal']);
    
    // Generate ID SPP jika kosong
    if (empty($id_spp)) {
        $last_id = mysqli_query($conn, "SELECT MAX(id_spp) as last FROM tb_spp");
        $last = mysqli_fetch_assoc($last_id);
        
        if ($last['last']) {
            $num = (int) substr($last['last'], 3) + 1;
            $id_spp = 'SPP' . str_pad($num, 4, '0', STR_PAD_LEFT);
        } else {
            $id_spp = 'SPP0001';
        }
    }
    
    $query = "INSERT INTO tb_spp (id_spp, tahun, nominal) 
              VALUES ('$id_spp', '$tahun', '$nominal')";
    
    if (mysqli_query($conn, $query)) {
        $message = "Data SPP berhasil ditambahkan!";
        $message_type = "success";
        header("refresh:2;url=index.php");
    } else {
        $message = "Gagal menambahkan data: " . mysqli_error($conn);
        $message_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah SPP</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <?php include '../templates/sidebar.php'; ?>
    
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
        <h2>Tambah Data SPP</h2>
        
        <?php if($message): ?>
            <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Form Tambah SPP</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="id_spp" class="form-label">ID SPP</label>
                        <input type="text" class="form-control" id="id_spp" name="id_spp" 
                               placeholder="Kosongkan untuk generate otomatis">
                    </div>
                    <div class="mb-3">
                        <label for="tahun" class="form-label">Tahun</label>
                        <input type="number" class="form-control" id="tahun" name="tahun" 
                               min="2000" max="2030" required>
                    </div>
                    <div class="mb-3">
                        <label for="nominal" class="form-label">Nominal</label>
                        <input type="number" class="form-control" id="nominal" name="nominal" 
                               required placeholder="Contoh: 500000">
                    </div>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="index.php" class="btn btn-secondary">Kembali</a>
                </form>
            </div>
        </div>
    </main>
    
    <?php include '../templates/footer.php'; ?>
</body>
</html>