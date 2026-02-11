<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$id = sanitize($_GET['id']);
$message = '';
$message_type = '';

// Ambil data yang akan diedit
$query = "SELECT * FROM tb_spp WHERE id_spp = '$id'";
$result = mysqli_query($conn, $query);
$spp = mysqli_fetch_assoc($result);

if (!$spp) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tahun = sanitize($_POST['tahun']);
    $nominal = sanitize($_POST['nominal']);
    
    $update_query = "UPDATE tb_spp SET tahun = '$tahun', nominal = '$nominal' 
                     WHERE id_spp = '$id'";
    
    if (mysqli_query($conn, $update_query)) {
        $message = "Data SPP berhasil diperbarui!";
        $message_type = "success";
        header("refresh:2;url=index.php");
    } else {
        $message = "Gagal memperbarui data: " . mysqli_error($conn);
        $message_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit SPP</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <?php include '../templates/sidebar.php'; ?>
    
    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
        <h2>Edit Data SPP</h2>
        
        <?php if($message): ?>
            <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                <?= $message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Form Edit SPP</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="id_spp" class="form-label">ID SPP</label>
                        <input type="text" class="form-control" id="id_spp" 
                               value="<?= $spp['id_spp'] ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label for="tahun" class="form-label">Tahun</label>
                        <input type="number" class="form-control" id="tahun" name="tahun" 
                               value="<?= $spp['tahun'] ?>" min="2000" max="2030" required>
                    </div>
                    <div class="mb-3">
                        <label for="nominal" class="form-label">Nominal</label>
                        <input type="number" class="form-control" id="nominal" name="nominal" 
                               value="<?= $spp['nominal'] ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update</button>
                    <a href="index.php" class="btn btn-secondary">Kembali</a>
                </form>
            </div>
        </div>
    </main>
    
    <?php include '../templates/footer.php'; ?>
</body>
</html>