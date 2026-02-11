<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

// Hitung total data
$total_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_siswa");
$total_siswa = mysqli_fetch_assoc($total_siswa)['total'];

$total_petugas = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_petugas");
$total_petugas = mysqli_fetch_assoc($total_petugas)['total'];

$total_spp = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_spp");
$total_spp = mysqli_fetch_assoc($total_spp)['total'];

$total_pembayaran = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_pembayaran");
$total_pembayaran = mysqli_fetch_assoc($total_pembayaran)['total'];

// Hitung pembayaran lunas dan belum lunas bulan ini
$current_year = date('Y');
$current_month = date('m');

// Sudah lunas bulan ini
$lunas_query = "SELECT COUNT(*) as total FROM tb_pembayaran 
                WHERE status = 'Sudah Lunas' 
                AND YEAR(tgl_bayar) = '$current_year' 
                AND MONTH(tgl_bayar) = '$current_month'";
$lunas_result = mysqli_query($conn, $lunas_query);
$total_lunas = mysqli_fetch_assoc($lunas_result)['total'];

// Belum lunas bulan ini
$belum_lunas_query = "SELECT COUNT(*) as total FROM tb_pembayaran 
                      WHERE status = 'Belum Lunas' 
                      AND YEAR(tgl_bayar) = '$current_year' 
                      AND MONTH(tgl_bayar) = '$current_month'";
$belum_lunas_result = mysqli_query($conn, $belum_lunas_query);
$total_belum_lunas = mysqli_fetch_assoc($belum_lunas_result)['total'];

// Hitung total nominal pembayaran bulan ini
$total_nominal_query = "SELECT SUM(jumlah_bayar) as total FROM tb_pembayaran 
                       WHERE YEAR(tgl_bayar) = '$current_year' 
                       AND MONTH(tgl_bayar) = '$current_month'";
$total_nominal_result = mysqli_query($conn, $total_nominal_query);
$total_nominal = mysqli_fetch_assoc($total_nominal_result)['total'] ?? 0;

// Ambil jumlah siswa per kelas
$kelas_query = "SELECT 
                COUNT(CASE WHEN k.nama_kelas LIKE 'X%' THEN 1 END) as kelas_x,
                COUNT(CASE WHEN k.nama_kelas LIKE 'XI%' THEN 1 END) as kelas_xi,
                COUNT(CASE WHEN k.nama_kelas LIKE 'XII%' THEN 1 END) as kelas_xii
                FROM tb_siswa s
                LEFT JOIN tb_kelas k ON s.id_kelas = k.id_kelas";
$kelas_result = mysqli_query($conn, $kelas_query);
$kelas_data = mysqli_fetch_assoc($kelas_result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem SPP</title>
    <?php include 'header.php'; ?>
    <style>
        .card-stat {
            transition: transform 0.3s;
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .card-stat:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .stat-title {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.8;
        }
        .chart-container {
            height: 300px;
            position: relative;
        }
        .small-text {
            font-size: 0.85rem;
        }
        .badge-pill {
            border-radius: 10rem;
            padding: 0.35em 0.65em;
            font-size: 0.75em;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include 'sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <!-- Dashboard Header -->
                <div class="dashboard-header mt-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h1 class="h3 mb-1">Selamat Datang, <?= $_SESSION['nama'] ?>!</h1>
                            <p class="mb-0 opacity-75"><?= $_SESSION['level'] == 'admin' ? 'Administrator' : 'Petugas' ?> - Sistem Pembayaran SPP</p>
                        </div>
                        <div class="text-end">
                            <h4 class="mb-0"><?= date('d F Y') ?></h4>
                            <small class="opacity-75">
                                <i class="fas fa-clock me-1"></i>
                                <?= date('H:i') ?>
                            </small>
                        </div>
                    </div>
                </div>


                <!-- Pembayaran Status Cards -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card border-left-success shadow h-100">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="card-title text-success">Sudah Lunas</h5>
                                        <h2 class="mb-0"><?= $total_lunas ?></h2>
                                        <small class="text-muted">Pembayaran bulan <?= date('F Y') ?></small>
                                    </div>
                                    <i class="fas fa-check-circle fa-3x text-success opacity-50"></i>
                                </div>
                                <div class="mt-3">
                                    <div class="progress" style="height: 10px;">
                                        <?php
                                        $total_siswa_bulan = $total_siswa; // Ganti dengan total siswa yang harus bayar bulan ini
                                        $percentage = $total_siswa_bulan > 0 ? ($total_lunas / $total_siswa_bulan * 100) : 0;
                                        ?>
                                        <div class="progress-bar bg-success" 
                                             role="progressbar" 
                                             style="width: <?= $percentage ?>%"
                                             aria-valuenow="<?= $percentage ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                        </div>
                                    </div>
                                    <small class="text-muted"><?= number_format($percentage, 1) ?>% dari total siswa</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <div class="card card-stat border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Siswa</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_siswa ?></div>
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                X: <?= $kelas_data['kelas_x'] ?> | 
                                                XI: <?= $kelas_data['kelas_xi'] ?> | 
                                                XII: <?= $kelas_data['kelas_xii'] ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-graduate fa-2x text-primary stat-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Transactions and Quick Stats -->
                <div class="row">
                    <!-- Recent Transactions -->
                    <div class="col-md-8">
                        <div class="card shadow">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-history me-2"></i>Transaksi Terbaru
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ID Pembayaran</th>
                                                <th>NISN</th>
                                                <th>Nama</th>
                                                <th>Tanggal</th>
                                                <th>Jumlah</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $query = "SELECT p.*, s.nama 
                                                      FROM tb_pembayaran p 
                                                      JOIN tb_siswa s ON p.nisn = s.nisn 
                                                      ORDER BY p.created_at DESC LIMIT 8";
                                            $result = mysqli_query($conn, $query);
                                            
                                            if(mysqli_num_rows($result) > 0):
                                                while($row = mysqli_fetch_assoc($result)):
                                            ?>
                                            <tr>
                                                <td>
                                                    <small class="text-muted"><?= $row['id_pembayaran'] ?></small>
                                                </td>
                                                <td><?= $row['nisn'] ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="me-2" style="width: 30px; height: 30px; border-radius: 50%; background: #f0f0f0; display: flex; align-items: center; justify-content: center;">
                                                            <?= strtoupper(substr($row['nama'], 0, 1)) ?>
                                                        </div>
                                                        <div>
                                                            <?= $row['nama'] ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?= date('d/m/Y', strtotime($row['tgl_bayar'])) ?>
                                                    <br>
                                                    <small class="text-muted"><?= date('H:i', strtotime($row['created_at'])) ?></small>
                                                </td>
                                                <td class="fw-bold text-success">
                                                    Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= $row['status'] == 'Sudah Lunas' ? 'success' : 'danger' ?>">
                                                        <?= $row['status'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php 
                                                endwhile;
                                            else:
                                            ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-4">
                                                    <i class="fas fa-receipt fa-3x mb-3"></i><br>
                                                    Belum ada transaksi
                                                </td>
                                            </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-end mt-3">
                                    <a href="pembayaran/index.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-list me-1"></i> Lihat Semua Transaksi
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="col-md-4">
                        <!-- Quick Actions -->
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-bolt me-2"></i>Aksi Cepat
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="pembayaran/bayar.php" class="btn btn-success btn-lg">
                                        <i class="fas fa-money-bill-wave me-2"></i> Bayar SPP
                                    </a>
                                    <a href="siswa/create.php" class="btn btn-primary">
                                        <i class="fas fa-user-plus me-2"></i> Tambah Siswa
                                    </a>
                                    <?php if($_SESSION['level'] == 'admin'): ?>
                                    <a href="petugas/create.php" class="btn btn-warning">
                                        <i class="fas fa-user-cog me-2"></i> Tambah Petugas
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- System Info -->
                        <div class="card shadow">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">
                                    <i class="fas fa-info-circle me-2"></i>Informasi Sistem
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted">Versi Sistem</small>
                                    <div class="fw-bold">SPP System v1.0</div>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Pengguna Aktif</small>
                                    <div class="fw-bold"><?= $_SESSION['nama'] ?></div>
                                </div>
                                <div class="mb-3">
                                    <small class="text-muted">Level Akses</small>
                                    <div>
                                        <span class="badge bg-<?= $_SESSION['level'] == 'admin' ? 'danger' : 'primary' ?>">
                                            <?= ucfirst($_SESSION['level']) ?>
                                        </span>
                                    </div>
                                </div>
                                <div>
                                    <small class="text-muted">Terakhir Login</small>
                                    <div class="fw-bold">Hari ini, <?= date('H:i') ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Auto refresh setiap 60 detik
    setTimeout(function() {
        location.reload();
    }, 60000);
    
    // Update waktu real-time
    function updateTime() {
        const now = new Date();
        const options = { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        };
        document.getElementById('current-time').textContent = now.toLocaleDateString('id-ID', options);
    }
    
    // Update waktu setiap detik
    setInterval(updateTime, 1000);
    updateTime();
    </script>
</body>
</html>