<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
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
$query = "SELECT * FROM tb_kelas WHERE id_kelas = '$id'";
$result = mysqli_query($conn, $query);
$kelas = mysqli_fetch_assoc($result);

if (!$kelas) {
    header('Location: index.php');
    exit();
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_kelas = sanitize($_POST['nama_kelas']);
    $komp_keahlian = sanitize($_POST['komp_keahlian']);
    
    // Cek apakah nama kelas sudah digunakan oleh kelas lain
    $check_kelas = mysqli_query($conn, "SELECT * FROM tb_kelas WHERE nama_kelas = '$nama_kelas' AND id_kelas != '$id'");
    if (mysqli_num_rows($check_kelas) > 0) {
        $message = "Nama kelas '$nama_kelas' sudah digunakan!";
        $message_type = "warning";
    } else {
        $update_query = "UPDATE tb_kelas SET 
                        nama_kelas = '$nama_kelas', 
                        komp_keahlian = '$komp_keahlian' 
                        WHERE id_kelas = '$id'";
        
        if (mysqli_query($conn, $update_query)) {
            $message = "Data kelas berhasil diperbarui!";
            $message_type = "success";
            header("refresh:2;url=index.php");
        } else {
            $message = "Gagal memperbarui data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

$title = "Edit Data Kelas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Kelas</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Data Kelas</h1>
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
                                    <label for="id_kelas" class="form-label">ID Kelas</label>
                                    <input type="text" class="form-control" id="id_kelas" 
                                           value="<?= $kelas['id_kelas'] ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="nama_kelas" class="form-label">Nama Kelas</label>
                                    <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" 
                                           value="<?= $kelas['nama_kelas'] ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="komp_keahlian" class="form-label">Kompetensi Keahlian</label>
                                <select class="form-select" id="komp_keahlian" name="komp_keahlian" required>
                                    <option value="Rekayasa Perangkat Lunak" <?= $kelas['komp_keahlian'] == 'Rekayasa Perangkat Lunak' ? 'selected' : '' ?>>Rekayasa Perangkat Lunak (RPL)</option>
                                    <option value="Teknik Komputer dan Jaringan" <?= $kelas['komp_keahlian'] == 'Teknik Komputer dan Jaringan' ? 'selected' : '' ?>>Teknik Komputer dan Jaringan (TKJ)</option>
                                    <option value="Multimedia" <?= $kelas['komp_keahlian'] == 'Multimedia' ? 'selected' : '' ?>>Multimedia (MM)</option>
                                    <option value="Teknik Kendaraan Ringan" <?= $kelas['komp_keahlian'] == 'Teknik Kendaraan Ringan' ? 'selected' : '' ?>>Teknik Kendaraan Ringan (TKR)</option>
                                    <option value="Teknik dan Bisnis Sepeda Motor" <?= $kelas['komp_keahlian'] == 'Teknik dan Bisnis Sepeda Motor' ? 'selected' : '' ?>>Teknik dan Bisnis Sepeda Motor (TBSM)</option>
                                    <option value="Akuntansi dan Keuangan Lembaga" <?= $kelas['komp_keahlian'] == 'Akuntansi dan Keuangan Lembaga' ? 'selected' : '' ?>>Akuntansi dan Keuangan Lembaga (AKL)</option>
                                    <option value="Otomatisasi dan Tata Kelola Perkantoran" <?= $kelas['komp_keahlian'] == 'Otomatisasi dan Tata Kelola Perkantoran' ? 'selected' : '' ?>>Otomatisasi dan Tata Kelola Perkantoran (OTKP)</option>
                                    <option value="Bisnis Daring dan Pemasaran" <?= $kelas['komp_keahlian'] == 'Bisnis Daring dan Pemasaran' ? 'selected' : '' ?>>Bisnis Daring dan Pemasaran (BDPM)</option>
                                    <option value="Perhotelan" <?= $kelas['komp_keahlian'] == 'Perhotelan' ? 'selected' : '' ?>>Perhotelan</option>
                                    <option value="Tata Boga" <?= $kelas['komp_keahlian'] == 'Tata Boga' ? 'selected' : '' ?>>Tata Boga</option>
                                </select>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Tanggal Dibuat</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d/m/Y H:i', strtotime($kelas['created_at'])) ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Terakhir Diupdate</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d/m/Y H:i', strtotime($kelas['updated_at'])) ?>" readonly>
                                </div>
                            </div>
                            
                            <!-- Info Siswa di Kelas Ini -->
                            <div class="mb-3">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0">Informasi Siswa</h6>
                                    </div>
                                    <div class="card-body">
                                        <?php
                                        $query_siswa = "SELECT COUNT(*) as total FROM tb_siswa WHERE id_kelas = '$id'";
                                        $result_siswa = mysqli_query($conn, $query_siswa);
                                        $data_siswa = mysqli_fetch_assoc($result_siswa);
                                        ?>
                                        <p class="mb-0">
                                            <i class="fas fa-users text-info me-2"></i>
                                            Total siswa di kelas ini: <strong><?= $data_siswa['total'] ?></strong> siswa
                                        </p>
                                        <?php if($data_siswa['total'] > 0): ?>
                                        <div class="alert alert-warning mt-2 mb-0">
                                            <small>
                                                <i class="fas fa-exclamation-triangle me-1"></i>
                                                Jika mengubah nama kelas, data siswa akan otomatis terupdate
                                            </small>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Update Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
</body>
</html>