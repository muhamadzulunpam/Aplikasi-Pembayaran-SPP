<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Cari siswa
$siswa = null;
if (isset($_GET['nisn'])) {
    $nisn = sanitize($_GET['nisn']);
    $query = "SELECT s.*, k.nama_kelas, k.komp_keahlian, sp.nominal as spp_nominal, sp.tahun as spp_tahun
              FROM tb_siswa s 
              LEFT JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
              LEFT JOIN tb_spp sp ON s.id_spp = sp.id_spp 
              WHERE s.nisn = '$nisn'";
    $result = mysqli_query($conn, $query);
    $siswa = mysqli_fetch_assoc($result);
}

// Proses pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    // Generate ID Pembayaran unik menggunakan fungsi
    $id_pembayaran = generateID($conn, 'tb_pembayaran', 'id_pembayaran', 'PAY');
    
    $nisn = sanitize($_POST['nisn']);
    $jumlah_bulan = sanitize($_POST['jumlah_bulan']);
    $jumlah_bayar = sanitize($_POST['jumlah_bayar']);
    $nominal_bayar = sanitize($_POST['nominal_bayar']);
    $kembalian = $nominal_bayar - $jumlah_bayar;
    $tahun_dibayar = date('Y');
    $bulan_dibayar = date('m');
    
    // Cek apakah sudah bayar untuk bulan ini
    $check_query = "SELECT * FROM tb_pembayaran WHERE nisn = '$nisn' 
                    AND YEAR(tgl_bayar) = '$tahun_dibayar' 
                    AND MONTH(tgl_bayar) = '$bulan_dibayar'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $message = "Siswa sudah melakukan pembayaran untuk bulan ini!";
        $message_type = "warning";
    } else {
        $query = "INSERT INTO tb_pembayaran (
                    id_pembayaran, nisn, tgl_bayar, jumlah_bulan, 
                    jumlah_bayar, nominal_bayar, kembalian, status,
                    batas_pembayaran
                  ) VALUES (
                    '$id_pembayaran', '$nisn', CURDATE(), '$jumlah_bulan',
                    '$jumlah_bayar', '$nominal_bayar', '$kembalian', 'Sudah Lunas',
                    DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                  )";
        
        if (mysqli_query($conn, $query)) {
            // Update tabel cek_pembayaran
            $update_cek = "INSERT INTO cek_pembayaran (nisn, tgl_terakhir_bayar, tgl_sekarang, status_pembayaran, jumlah_bulan, nama, no_telp)
                          VALUES ('$nisn', CURDATE(), CURDATE(), 'Sudah Lunas', '$jumlah_bulan', 
                          (SELECT nama FROM tb_siswa WHERE nisn = '$nisn'),
                          (SELECT nomor_telp FROM tb_siswa WHERE nisn = '$nisn'))";
            mysqli_query($conn, $update_cek);
            
            $message = "Pembayaran berhasil! ID Transaksi: $id_pembayaran";
            $message_type = "success";
            header("refresh:0;url=index.php");
            exit();
        } else {
            $message = "Gagal melakukan pembayaran: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

$title = "Pembayaran SPP";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran SPP</title>
    <?php include '../templates/header.php'; ?>
    <style>
        .card-siswa {
            border-left: 4px solid #28a745;
        }
        .card-pembayaran {
            border-left: 4px solid #007bff;
        }
        .nominal-display {
            font-size: 1.5rem;
            font-weight: bold;
            color: #28a745;
        }
        .btn-number {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Pembayaran SPP</h1>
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
                
                <!-- Pencarian Siswa -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Pencarian Siswa</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-10">
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input type="text" class="form-control" name="nisn" 
                                           placeholder="Masukkan NISN siswa" 
                                           value="<?= isset($_GET['nisn']) ? $_GET['nisn'] : '' ?>" 
                                           required>
                                    <button type="submit" class="btn btn-primary">
                                        Cari Siswa
                                    </button>
                                </div>
                                <div class="form-text mt-2">
                                    <i class="fas fa-info-circle"></i> 
                                    Masukkan 10 digit NISN siswa untuk mencari data
                                </div>
                            </div>
                            <div class="col-md-2">
                                <a href="scan.php" class="btn btn-outline-success w-100">
                                    <i class="fas fa-qrcode"></i> Scan QR
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if($siswa): ?>
                <!-- Data Siswa -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card card-siswa mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Data Siswa</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="40%">NISN</th>
                                                <td><?= $siswa['nisn'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>Nama</th>
                                                <td><strong><?= $siswa['nama'] ?></strong></td>
                                            </tr>
                                            <tr>
                                                <th>Kelas</th>
                                                <td><?= $siswa['nama_kelas'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>Kompetensi</th>
                                                <td><?= $siswa['komp_keahlian'] ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <table class="table table-sm table-borderless">
                                            <tr>
                                                <th width="40%">Tahun SPP</th>
                                                <td><?= $siswa['spp_tahun'] ?></td>
                                            </tr>
                                            <tr>
                                                <th>Nominal/Bulan</th>
                                                <td class="text-success fw-bold">
                                                    Rp <?= number_format($siswa['spp_nominal'], 0, ',', '.') ?>
                                                </td>
                                            </tr>
                                            <tr>
                                                <th>Nomor Telp</th>
                                                <td><?= $siswa['nomor_telp'] ?: '-' ?></td>
                                            </tr>
                                            <tr>
                                                <th>Alamat</th>
                                                <td><?= $siswa['alamat'] ? substr($siswa['alamat'], 0, 30) . '...' : '-' ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Riwayat Pembayaran -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Riwayat Pembayaran</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $query_history = "SELECT * FROM tb_pembayaran 
                                                WHERE nisn = '{$siswa['nisn']}' 
                                                ORDER BY tgl_bayar DESC 
                                                LIMIT 5";
                                $result_history = mysqli_query($conn, $query_history);
                                
                                if(mysqli_num_rows($result_history) > 0):
                                ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th>Bulan</th>
                                                <th>Jumlah</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while($history = mysqli_fetch_assoc($result_history)): ?>
                                            <tr>
                                                <td><?= date('d/m/Y', strtotime($history['tgl_bayar'])) ?></td>
                                                <td><?= $history['jumlah_bulan'] ?></td>
                                                <td>Rp <?= number_format($history['jumlah_bayar'], 0, ',', '.') ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $history['status'] == 'Sudah Lunas' ? 'success' : 'danger' ?>">
                                                        <?= $history['status'] ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php else: ?>
                                <p class="text-muted mb-0">Belum ada riwayat pembayaran</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Pembayaran -->
                    <div class="col-md-6">
                        <div class="card card-pembayaran">
                            <div class="card-header">
                                <h5 class="mb-0">Form Pembayaran</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" id="formBayar">
                                    <input type="hidden" name="nisn" value="<?= $siswa['nisn'] ?>">
                                    
                                    <div class="mb-4">
                                        <label class="form-label">Jumlah Bulan</label>
                                        <div class="d-flex gap-2 mb-2">
                                            <?php for($i = 1; $i <= 6; $i++): ?>
                                            <button type="button" class="btn btn-outline-primary btn-number" 
                                                    data-bulan="<?= $i ?>">
                                                <?= $i ?>
                                            </button>
                                            <?php endfor; ?>
                                            <button type="button" class="btn btn-outline-success btn-number" 
                                                    data-bulan="12">
                                                12
                                            </button>
                                        </div>
                                        <input type="number" class="form-control" id="jumlah_bulan" 
                                               name="jumlah_bulan" min="1" max="12" value="1" required>
                                        <div class="form-text">Pilih jumlah bulan yang akan dibayar</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="jumlah_bayar" class="form-label">Total yang harus dibayar</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="text" class="form-control nominal-display" 
                                                   id="jumlah_bayar_display" readonly>
                                            <input type="hidden" id="jumlah_bayar" name="jumlah_bayar">
                                        </div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="nominal_bayar" class="form-label">Nominal yang dibayarkan</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" id="nominal_bayar" 
                                                   name="nominal_bayar" required min="0">
                                        </div>
                                        <div class="form-text">Masukkan jumlah uang yang diterima</div>
                                    </div>
                                    
                                    <div class="mb-4">
                                        <label for="kembalian" class="form-label">Kembalian</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="text" class="form-control" id="kembalian_display" 
                                                   readonly>
                                            <input type="hidden" id="kembalian" name="kembalian">
                                        </div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <div class="row">
                                            <div class="col-6">
                                                <small>Petugas:</small><br>
                                                <strong><?= $_SESSION['nama'] ?></strong>
                                            </div>
                                            <div class="col-6">
                                                <small>Tanggal:</small><br>
                                                <strong><?= date('d/m/Y') ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="bayar" class="btn btn-success btn-lg py-3">
                                            <i class="fas fa-check-circle me-2"></i> 
                                            Konfirmasi Pembayaran
                                        </button>
                                        <button type="reset" class="btn btn-secondary">
                                            <i class="fas fa-redo me-2"></i> Reset Form
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    // Data SPP per bulan
    const sppPerBulan = <?= $siswa['spp_nominal'] ?? 0 ?>;
    
    // Tombol jumlah bulan
    document.querySelectorAll('.btn-number').forEach(button => {
        button.addEventListener('click', function() {
            const bulan = parseInt(this.getAttribute('data-bulan'));
            document.getElementById('jumlah_bulan').value = bulan;
            hitungTotal();
            hitungKembalian();
        });
    });
    
    // Hitung otomatis saat jumlah bulan berubah
    document.getElementById('jumlah_bulan').addEventListener('input', function() {
        hitungTotal();
        hitungKembalian();
    });
    
    // Hitung otomatis saat nominal bayar berubah
    document.getElementById('nominal_bayar').addEventListener('input', hitungKembalian);
    
    function hitungTotal() {
        const bulan = parseInt(document.getElementById('jumlah_bulan').value) || 1;
        const total = sppPerBulan * bulan;
        
        document.getElementById('jumlah_bayar').value = total;
        document.getElementById('jumlah_bayar_display').value = formatRupiah(total);
    }
    
    function hitungKembalian() {
        const totalBayar = parseInt(document.getElementById('jumlah_bayar').value) || 0;
        const dibayar = parseInt(document.getElementById('nominal_bayar').value) || 0;
        const kembalian = dibayar - totalBayar;
        
        document.getElementById('kembalian').value = kembalian > 0 ? kembalian : 0;
        document.getElementById('kembalian_display').value = formatRupiah(kembalian > 0 ? kembalian : 0);
        
        // Warna berbeda jika kurang bayar
        const display = document.getElementById('kembalian_display');
        if (kembalian < 0) {
            display.classList.remove('text-success');
            display.classList.add('text-danger');
            display.value = formatRupiah(0) + ' (Kurang: ' + formatRupiah(Math.abs(kembalian)) + ')';
        } else {
            display.classList.remove('text-danger');
            display.classList.add('text-success');
        }
    }
    
    function formatRupiah(angka) {
        return 'Rp ' + angka.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }
    
    // Inisialisasi hitung pertama kali
    if (sppPerBulan > 0) {
        hitungTotal();
    }
    
    // Validasi form sebelum submit
    document.getElementById('formBayar').addEventListener('submit', function(e) {
        const dibayar = parseInt(document.getElementById('nominal_bayar').value) || 0;
        const totalBayar = parseInt(document.getElementById('jumlah_bayar').value) || 0;
        
        if (dibayar < totalBayar) {
            e.preventDefault();
            alert('Nominal yang dibayarkan kurang dari total yang harus dibayar!');
            document.getElementById('nominal_bayar').focus();
        }
    });
    
    // Auto focus ke nominal bayar setelah hitung total
    document.getElementById('jumlah_bulan').addEventListener('change', function() {
        setTimeout(() => {
            document.getElementById('nominal_bayar').focus();
        }, 100);
    });
    </script>
</body>
</html>