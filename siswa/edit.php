<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

// Ambil NISN dari parameter
if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$nisn = sanitize($_GET['id']);
$message = '';
$message_type = '';

// Ambil data yang akan diedit
$query = "SELECT * FROM tb_siswa WHERE nisn = '$nisn'";
$result = mysqli_query($conn, $query);
$siswa = mysqli_fetch_assoc($result);

if (!$siswa) {
    header('Location: index.php');
    exit();
}

// Ambil data untuk dropdown
$kelas_query = "SELECT * FROM tb_kelas ORDER BY nama_kelas";
$kelas_result = mysqli_query($conn, $kelas_query);

$spp_query = "SELECT * FROM tb_spp ORDER BY tahun DESC";
$spp_result = mysqli_query($conn, $spp_query);

// Proses update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nis = sanitize($_POST['nis']);
    $nama = sanitize($_POST['nama']);
    $id_kelas = sanitize($_POST['id_kelas']);
    $alamat = sanitize($_POST['alamat']);
    $nomor_telp = sanitize($_POST['nomor_telp']);
    $id_spp = sanitize($_POST['id_spp']);
    
    // Ambil nama kelas untuk kolom nama_kelas
    $nama_kelas = '';
    if ($id_kelas) {
        $query_kelas = "SELECT nama_kelas FROM tb_kelas WHERE id_kelas = '$id_kelas'";
        $result_kelas = mysqli_query($conn, $query_kelas);
        if ($row = mysqli_fetch_assoc($result_kelas)) {
            $nama_kelas = $row['nama_kelas'];
        }
    }
    
    // Cek apakah NIS sudah digunakan oleh siswa lain
    $check_nis = mysqli_query($conn, "SELECT * FROM tb_siswa WHERE nis = '$nis' AND nisn != '$nisn'");
    if (mysqli_num_rows($check_nis) > 0) {
        $message = "NIS '$nis' sudah digunakan oleh siswa lain!";
        $message_type = "warning";
    } else {
        $update_query = "UPDATE tb_siswa SET 
                        nis = '$nis',
                        nama = '$nama',
                        id_kelas = '$id_kelas',
                        nama_kelas = '$nama_kelas',
                        alamat = '$alamat',
                        nomor_telp = '$nomor_telp',
                        id_spp = '$id_spp'
                        WHERE nisn = '$nisn'";
        
        if (mysqli_query($conn, $update_query)) {
            $message = "Data siswa berhasil diperbarui!";
            $message_type = "success";
            header("refresh:2;url=index.php");
        } else {
            $message = "Gagal memperbarui data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

$title = "Edit Data Siswa";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Siswa</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Data Siswa</h1>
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
                                    <label for="nisn" class="form-label">NISN</label>
                                    <input type="text" class="form-control" id="nisn" 
                                           value="<?= $siswa['nisn'] ?>" readonly>
                                    <div class="form-text">NISN tidak dapat diubah</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="nis" class="form-label">NIS <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="nis" name="nis" 
                                           value="<?= $siswa['nis'] ?>" required maxlength="8">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama" name="nama" 
                                       value="<?= $siswa['nama'] ?>" required>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="id_kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                                    <select class="form-select" id="id_kelas" name="id_kelas" required>
                                        <option value="">Pilih Kelas</option>
                                        <?php 
                                        // Reset pointer
                                        mysqli_data_seek($kelas_result, 0);
                                        while($kelas = mysqli_fetch_assoc($kelas_result)): 
                                        ?>
                                        <option value="<?= $kelas['id_kelas'] ?>" 
                                            <?= $siswa['id_kelas'] == $kelas['id_kelas'] ? 'selected' : '' ?>>
                                            <?= $kelas['nama_kelas'] ?> - <?= $kelas['komp_keahlian'] ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="id_spp" class="form-label">Tahun SPP <span class="text-danger">*</span></label>
                                    <select class="form-select" id="id_spp" name="id_spp" required>
                                        <option value="">Pilih Tahun SPP</option>
                                        <?php 
                                        // Reset pointer
                                        mysqli_data_seek($spp_result, 0);
                                        while($spp = mysqli_fetch_assoc($spp_result)): 
                                        ?>
                                        <option value="<?= $spp['id_spp'] ?>" 
                                            <?= $siswa['id_spp'] == $spp['id_spp'] ? 'selected' : '' ?>>
                                            Tahun <?= $spp['tahun'] ?> - Rp <?= number_format($spp['nominal'], 0, ',', '.') ?>
                                        </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="nomor_telp" class="form-label">Nomor Telepon/HP</label>
                                    <input type="text" class="form-control" id="nomor_telp" name="nomor_telp" 
                                           value="<?= $siswa['nomor_telp'] ?>" maxlength="13">
                                </div>
                                <div class="col-md-6">
                                    <label for="alamat" class="form-label">Alamat</label>
                                    <textarea class="form-control" id="alamat" name="alamat" rows="2"><?= $siswa['alamat'] ?></textarea>
                                </div>
                            </div>
                            
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label class="form-label">Tanggal Pendaftaran</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d/m/Y H:i', strtotime($siswa['created_at'])) ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Terakhir Diupdate</label>
                                    <input type="text" class="form-control" 
                                           value="<?= date('d/m/Y H:i', strtotime($siswa['updated_at'])) ?>" readonly>
                                </div>
                            </div>
                            
                            <!-- Info Pembayaran -->
                            <div class="mb-4">
                                <div class="card">
                                    <div class="card-header bg-light">
                                        <h6 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i>Informasi Pembayaran</h6>
                                    </div>
                                    <div class="card-body">
                                        <?php
                                        $query_pembayaran = "SELECT 
                                                            COUNT(*) as total_bayar,
                                                            SUM(jumlah_bayar) as total_nominal
                                                            FROM tb_pembayaran 
                                                            WHERE nisn = '$nisn'";
                                        $result_pembayaran = mysqli_query($conn, $query_pembayaran);
                                        $data_pembayaran = mysqli_fetch_assoc($result_pembayaran);
                                        
                                        // Ambil data SPP
                                        $query_spp_detail = "SELECT nominal FROM tb_spp WHERE id_spp = '{$siswa['id_spp']}'";
                                        $result_spp_detail = mysqli_query($conn, $query_spp_detail);
                                        $spp_detail = mysqli_fetch_assoc($result_spp_detail);
                                        $tunggakan = ($spp_detail['nominal'] * 12) - ($data_pembayaran['total_nominal'] ?? 0);
                                        ?>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-2">
                                                    <i class="fas fa-receipt text-primary me-2"></i>
                                                    Total Pembayaran: <strong><?= $data_pembayaran['total_bayar'] ?? 0 ?> kali</strong>
                                                </p>
                                                <p class="mb-0">
                                                    <i class="fas fa-coins text-warning me-2"></i>
                                                    Total Nominal: <strong>Rp <?= number_format($data_pembayaran['total_nominal'] ?? 0, 0, ',', '.') ?></strong>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-2">
                                                    <i class="fas fa-calendar-alt text-info me-2"></i>
                                                    Tagihan/tahun: <strong>Rp <?= number_format($spp_detail['nominal'] ?? 0 * 12, 0, ',', '.') ?></strong>
                                                </p>
                                                <p class="mb-0">
                                                    <i class="fas fa-exclamation-triangle text-danger me-2"></i>
                                                    Tunggakan: <strong class="<?= $tunggakan > 0 ? 'text-danger' : 'text-success' ?>">
                                                        Rp <?= number_format($tunggakan, 0, ',', '.') ?>
                                                    </strong>
                                                </p>
                                            </div>
                                        </div>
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
    
    <script>
    // Format nomor telepon
    document.getElementById('nomor_telp').addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        if (value.length > 0) {
            value = '0' + value;
        }
        this.value = value.substring(0, 13);
    });
    
    // Validasi NIS
    document.getElementById('nis').addEventListener('input', function() {
        this.value = this.value.replace(/\D/g, '').substring(0, 8);
    });
    </script>
</body>
</html>