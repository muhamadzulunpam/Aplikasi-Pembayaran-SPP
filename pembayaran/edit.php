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
$query = "SELECT p.*, s.nisn, s.nama, s.id_spp, sp.nominal as spp_nominal
          FROM tb_pembayaran p
          JOIN tb_siswa s ON p.nisn = s.nisn
          LEFT JOIN tb_spp sp ON s.id_spp = sp.id_spp
          WHERE p.id_pembayaran = '$id'";
$result = mysqli_query($conn, $query);
$pembayaran = mysqli_fetch_assoc($result);

if (!$pembayaran) {
    header('Location: index.php');
    exit();
}

// Proses update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $jumlah_bulan = sanitize($_POST['jumlah_bulan']);
    $jumlah_bayar = sanitize($_POST['jumlah_bayar']);
    $nominal_bayar = sanitize($_POST['nominal_bayar']);
    $kembalian = $nominal_bayar - $jumlah_bayar;
    $status = sanitize($_POST['status']);
    $tgl_bayar = sanitize($_POST['tgl_bayar']);
    
    $update_query = "UPDATE tb_pembayaran SET 
                    jumlah_bulan = '$jumlah_bulan',
                    jumlah_bayar = '$jumlah_bayar',
                    nominal_bayar = '$nominal_bayar',
                    kembalian = '$kembalian',
                    status = '$status',
                    tgl_bayar = '$tgl_bayar'
                    WHERE id_pembayaran = '$id'";
    
    if (mysqli_query($conn, $update_query)) {
        $message = "Data pembayaran berhasil diperbarui!";
        $message_type = "success";
        header("refresh:2;url=detail.php?id=$id");
    } else {
        $message = "Gagal memperbarui data: " . mysqli_error($conn);
        $message_type = "danger";
    }
}

$title = "Edit Pembayaran";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pembayaran</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Edit Pembayaran</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="detail.php?id=<?= $id ?>" class="btn btn-secondary">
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
                    <div class="card-header">
                        <h5 class="mb-0">Form Edit Pembayaran</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="id_pembayaran" class="form-label">ID Transaksi</label>
                                    <input type="text" class="form-control" 
                                           value="<?= $pembayaran['id_pembayaran'] ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="tgl_bayar" class="form-label">Tanggal Bayar</label>
                                    <input type="date" class="form-control" id="tgl_bayar" name="tgl_bayar" 
                                           value="<?= date('Y-m-d', strtotime($pembayaran['tgl_bayar'])) ?>" required>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Siswa</label>
                                    <input type="text" class="form-control" 
                                           value="<?= $pembayaran['nama'] ?> (<?= $pembayaran['nisn'] ?>)" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="Sudah Lunas" <?= $pembayaran['status'] == 'Sudah Lunas' ? 'selected' : '' ?>>Sudah Lunas</option>
                                        <option value="Belum Lunas" <?= $pembayaran['status'] == 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="jumlah_bulan" class="form-label">Jumlah Bulan</label>
                                    <input type="number" class="form-control" id="jumlah_bulan" name="jumlah_bulan" 
                                           value="<?= $pembayaran['jumlah_bulan'] ?>" min="1" max="12" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="jumlah_bayar" class="form-label">Total Bayar</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="jumlah_bayar" name="jumlah_bayar" 
                                               value="<?= $pembayaran['jumlah_bayar'] ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="nominal_bayar" class="form-label">Nominal Dibayarkan</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="nominal_bayar" name="nominal_bayar" 
                                               value="<?= $pembayaran['nominal_bayar'] ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="kembalian" class="form-label">Kembalian</label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="text" class="form-control" id="kembalian_display" 
                                               value="<?= $pembayaran['kembalian'] ?>" readonly>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-text">
                                    <strong>Petunjuk:</strong><br>
                                    • Nominal SPP per bulan: Rp <?= number_format($pembayaran['spp_nominal'], 0, ',', '.') ?><br>
                                    • Total otomatis = Jumlah Bulan × Nominal SPP
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="detail.php?id=<?= $id ?>" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary">Update Pembayaran</button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    // Hitung kembalian otomatis
    const sppPerBulan = <?= $pembayaran['spp_nominal'] ?>;
    
    document.getElementById('jumlah_bulan').addEventListener('input', hitungTotal);
    document.getElementById('nominal_bayar').addEventListener('input', hitungKembalian);
    
    function hitungTotal() {
        const bulan = parseInt(document.getElementById('jumlah_bulan').value) || 1;
        const total = sppPerBulan * bulan;
        document.getElementById('jumlah_bayar').value = total;
        hitungKembalian();
    }
    
    function hitungKembalian() {
        const totalBayar = parseInt(document.getElementById('jumlah_bayar').value) || 0;
        const dibayar = parseInt(document.getElementById('nominal_bayar').value) || 0;
        const kembalian = dibayar - totalBayar;
        document.getElementById('kembalian_display').value = kembalian > 0 ? kembalian : 0;
    }
    
    // Validasi sebelum submit
    document.querySelector('form').addEventListener('submit', function(e) {
        const dibayar = parseInt(document.getElementById('nominal_bayar').value) || 0;
        const totalBayar = parseInt(document.getElementById('jumlah_bayar').value) || 0;
        
        if (dibayar < totalBayar) {
            e.preventDefault();
            alert('Nominal yang dibayarkan tidak boleh kurang dari total bayar!');
        }
    });
    </script>
</body>
</html>