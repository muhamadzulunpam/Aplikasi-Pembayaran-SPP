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

// Ambil data pembayaran
$query = "SELECT p.*, s.nisn, s.nis, s.nama, s.nomor_telp, s.alamat,
                 k.nama_kelas, k.komp_keahlian,
                 sp.tahun as spp_tahun, sp.nominal as spp_nominal,
                 pt.nama_petugas as petugas
          FROM tb_pembayaran p
          JOIN tb_siswa s ON p.nisn = s.nisn
          LEFT JOIN tb_kelas k ON s.id_kelas = k.id_kelas
          LEFT JOIN tb_spp sp ON s.id_spp = sp.id_spp
          LEFT JOIN tb_petugas pt ON p.created_at = pt.created_at
          WHERE p.id_pembayaran = '$id'";
$result = mysqli_query($conn, $query);
$pembayaran = mysqli_fetch_assoc($result);

if (!$pembayaran) {
    header('Location: index.php');
    exit();
}

$title = "Detail Pembayaran";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pembayaran</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Detail Pembayaran</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="index.php" class="btn btn-secondary me-2">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                        <a href="cetak_struk.php?id=<?= $pembayaran['id_pembayaran'] ?>" 
                           class="btn btn-warning" target="_blank">
                            <i class="fas fa-print"></i> Cetak Struk
                        </a>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Informasi Transaksi -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Informasi Transaksi</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="50%">ID Transaksi</th>
                                                <td><strong><?= $pembayaran['id_pembayaran'] ?></strong></td>
                                            </tr>
                                            <tr>
                                                <th>Tanggal Bayar</th>
                                                <td><?= date('d/m/Y', strtotime($pembayaran['tgl_bayar'])) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Waktu</th>
                                                <td><?= date('H:i:s', strtotime($pembayaran['created_at'])) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Jumlah Bulan</th>
                                                <td><span class="badge bg-primary"><?= $pembayaran['jumlah_bulan'] ?> bulan</span></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="50%">Status</th>
                                                <td>
                                                    <span class="badge bg-<?= $pembayaran['status'] == 'Sudah Lunas' ? 'success' : 'danger' ?>">
                                                        <?= $pembayaran['status'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Batas Bayar</th>
                                                <td><?= date('d/m/Y', strtotime($pembayaran['batas_pembayaran'])) ?></td>
                                            </tr>
                                            <tr>
                                                <th>Petugas</th>
                                                <td><?= $pembayaran['petugas'] ?? $_SESSION['nama'] ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Rincian Pembayaran -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0">Rincian Pembayaran</h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-end">Nominal</th>
                                    </tr>
                                    <tr>
                                        <td>SPP <?= $pembayaran['jumlah_bulan'] ?> bulan @ Rp <?= number_format($pembayaran['spp_nominal'], 0, ',', '.') ?></td>
                                        <td class="text-end">Rp <?= number_format($pembayaran['jumlah_bayar'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Total yang harus dibayar</strong></td>
                                        <td class="text-end"><strong>Rp <?= number_format($pembayaran['jumlah_bayar'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td>Nominal yang dibayarkan</td>
                                        <td class="text-end">Rp <?= number_format($pembayaran['nominal_bayar'], 0, ',', '.') ?></td>
                                    </tr>
                                    <tr class="table-success">
                                        <td><strong>Kembalian</strong></td>
                                        <td class="text-end"><strong>Rp <?= number_format($pembayaran['kembalian'], 0, ',', '.') ?></strong></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Informasi Siswa -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Informasi Siswa</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="50%">NISN</th>
                                                <td><?= $pembayaran['nisn'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>NIS</th>
                                                <td><?= $pembayaran['nis'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>Nama</th>
                                                <td><strong><?= $pembayaran['nama'] ?></strong></td>
                                            </tr>
                                            <tr>
                                                <th>Kelas</th>
                                                <td><?= $pembayaran['nama_kelas'] ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="50%">Kompetensi</th>
                                                <td><?= $pembayaran['komp_keahlian'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>Tahun SPP</th>
                                                <td><?= $pembayaran['spp_tahun'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>Nomor Telp</th>
                                                <td><?= $pembayaran['nomor_telp'] ?: '-' ?></td>
                                            </tr>
                                            <tr>
                                                <th>Alamat</th>
                                                <td><?= substr($pembayaran['alamat'], 0, 30) . '...' ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Timeline -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0">Timeline Transaksi</h5>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-success"></div>
                                        <div class="timeline-content">
                                            <h6 class="mb-1">Pembayaran SPP</h6>
                                            <p class="text-muted mb-0">
                                                <?= date('d/m/Y H:i:s', strtotime($pembayaran['created_at'])) ?>
                                            </p>
                                            <small>Transaksi berhasil diproses</small>
                                        </div>
                                    </div>
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-info"></div>
                                        <div class="timeline-content">
                                            <h6 class="mb-1">Pembaruan Status</h6>
                                            <p class="text-muted mb-0">
                                                <?= date('d/m/Y H:i:s', strtotime($pembayaran['updated_at'])) ?>
                                            </p>
                                            <small>Status: <?= $pembayaran['status'] ?></small>
                                        </div>
                                    </div>
                                </div>
                                <style>
                                    .timeline {
                                        position: relative;
                                        padding-left: 30px;
                                    }
                                    .timeline-item {
                                        position: relative;
                                        margin-bottom: 20px;
                                    }
                                    .timeline-marker {
                                        position: absolute;
                                        left: -30px;
                                        width: 12px;
                                        height: 12px;
                                        border-radius: 50%;
                                        background: #007bff;
                                    }
                                    .timeline-content {
                                        padding-left: 10px;
                                    }
                                </style>
                            </div>
                        </div>
                        
                        <!-- Aksi -->
                        <div class="card mt-4">
                            <div class="card-body text-center">
                                <div class="btn-group" role="group">
                                    <a href="edit.php?id=<?= $pembayaran['id_pembayaran'] ?>" 
                                       class="btn btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?delete=<?= $pembayaran['id_pembayaran'] ?>" 
                                       class="btn btn-danger"
                                       onclick="return confirm('Hapus transaksi ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                    <a href="../siswa/detail.php?id=<?= $pembayaran['nisn'] ?>" 
                                       class="btn btn-info">
                                        <i class="fas fa-user"></i> Profil Siswa
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
</body>
</html>