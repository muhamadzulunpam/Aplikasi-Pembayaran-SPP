<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Filter
$filter_bulan = isset($_GET['bulan']) ? sanitize($_GET['bulan']) : date('m');
$filter_tahun = isset($_GET['tahun']) ? sanitize($_GET['tahun']) : date('Y');
$filter_status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$filter_kelas = isset($_GET['kelas']) ? sanitize($_GET['kelas']) : '';

// Hapus data pembayaran
if (isset($_GET['delete'])) {
    $id = sanitize($_GET['delete']);
    
    $delete_query = "DELETE FROM tb_pembayaran WHERE id_pembayaran = '$id'";
    
    if (mysqli_query($conn, $delete_query)) {
        $message = "Data pembayaran berhasil dihapus!";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus data: " . mysqli_error($conn);
        $message_type = "danger";
    }
}

// Ambil data untuk filter
$kelas_query = "SELECT * FROM tb_kelas ORDER BY nama_kelas";
$kelas_result = mysqli_query($conn, $kelas_query);

// Build query untuk data pembayaran
$query = "SELECT p.*, s.nisn, s.nama, s.nomor_telp, k.nama_kelas, sp.tahun as spp_tahun
          FROM tb_pembayaran p
          JOIN tb_siswa s ON p.nisn = s.nisn
          LEFT JOIN tb_kelas k ON s.id_kelas = k.id_kelas
          LEFT JOIN tb_spp sp ON s.id_spp = sp.id_spp
          WHERE YEAR(p.tgl_bayar) = '$filter_tahun' 
          AND MONTH(p.tgl_bayar) = '$filter_bulan'";

if (!empty($filter_status)) {
    $query .= " AND p.status = '$filter_status'";
}

if (!empty($filter_kelas)) {
    $query .= " AND s.id_kelas = '$filter_kelas'";
}

$query .= " ORDER BY p.tgl_bayar DESC, p.created_at DESC";

$result = mysqli_query($conn, $query);

// Hitung total
$total_query = "SELECT 
                SUM(jumlah_bayar) as total_nominal,
                COUNT(*) as total_transaksi
                FROM tb_pembayaran p
                JOIN tb_siswa s ON p.nisn = s.nisn
                WHERE YEAR(p.tgl_bayar) = '$filter_tahun' 
                AND MONTH(p.tgl_bayar) = '$filter_bulan'";

if (!empty($filter_status)) {
    $total_query .= " AND p.status = '$filter_status'";
}

if (!empty($filter_kelas)) {
    $total_query .= " AND s.id_kelas = '$filter_kelas'";
}

$total_result = mysqli_query($conn, $total_query);
$total_data = mysqli_fetch_assoc($total_result);

$title = "Data Pembayaran SPP";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pembayaran SPP</title>
    <?php include '../templates/header.php'; ?>
    <style>
        .badge-status {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .badge-lunas {
            background-color: #d4edda;
            color: #155724;
        }
        .badge-belum {
            background-color: #f8d7da;
            color: #721c24;
        }
        .receipt-card {
            border-left: 4px solid #28a745;
            transition: all 0.3s;
        }
        .receipt-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .month-selector {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .month-selector select {
            width: auto;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-5">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Data Pembayaran SPP</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="bayar.php" class="btn btn-success">
                            <i class="fas fa-plus"></i> Transaksi Baru
                        </a>
                    </div>
                </div>
                
                <?php if($message): ?>
                <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Filter Section -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-3">
                                <label for="filter_bulan" class="form-label">Bulan</label>
                                <select class="form-select" id="filter_bulan" name="bulan">
                                    <?php
                                    $bulan = array(
                                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                    );
                                    foreach($bulan as $key => $value): ?>
                                        <option value="<?= sprintf('%02d', $key) ?>" 
                                            <?= $filter_bulan == sprintf('%02d', $key) ? 'selected' : '' ?>>
                                            <?= $value ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="filter_tahun" class="form-label">Tahun</label>
                                <select class="form-select" id="filter_tahun" name="tahun">
                                    <?php for($i = date('Y'); $i >= 2020; $i--): ?>
                                        <option value="<?= $i ?>" <?= $filter_tahun == $i ? 'selected' : '' ?>>
                                            <?= $i ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_status" class="form-label">Status</label>
                                <select class="form-select" id="filter_status" name="status">
                                    <option value="">Semua Status</option>
                                    <option value="Sudah Lunas" <?= $filter_status == 'Sudah Lunas' ? 'selected' : '' ?>>Sudah Lunas</option>
                                    <option value="Belum Lunas" <?= $filter_status == 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_kelas" class="form-label">Kelas</label>
                                <select class="form-select" id="filter_kelas" name="kelas">
                                    <option value="">Semua Kelas</option>
                                    <?php while($kelas = mysqli_fetch_assoc($kelas_result)): ?>
                                    <option value="<?= $kelas['id_kelas'] ?>" <?= $filter_kelas == $kelas['id_kelas'] ? 'selected' : '' ?>>
                                        <?= $kelas['nama_kelas'] ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-1 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-filter"></i>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Transaksi</h6>
                                        <h4 class="mb-0"><?= $total_data['total_transaksi'] ?? 0 ?></h4>
                                    </div>
                                    <i class="fas fa-receipt fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Nominal</h6>
                                        <h4 class="mb-0">Rp <?= number_format($total_data['total_nominal'] ?? 0, 0, ',', '.') ?></h4>
                                    </div>
                                    <i class="fas fa-money-bill-wave fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Sudah Lunas</h6>
                                        <h4 class="mb-0">
                                            <?php
                                            $lunas_query = "SELECT COUNT(*) as total FROM tb_pembayaran 
                                                          WHERE status = 'Sudah Lunas' 
                                                          AND YEAR(tgl_bayar) = '$filter_tahun' 
                                                          AND MONTH(tgl_bayar) = '$filter_bulan'";
                                            $lunas_result = mysqli_query($conn, $lunas_query);
                                            echo mysqli_fetch_assoc($lunas_result)['total'];
                                            ?>
                                        </h4>
                                    </div>
                                    <i class="fas fa-check-circle fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                </div>
                
                <!-- Data Pembayaran -->
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                Data Pembayaran - 
                                <?= $bulan[(int)$filter_bulan] ?> <?= $filter_tahun ?>
                            </h5>
                            <a href="cetak.php?bulan=<?= $filter_bulan ?>&tahun=<?= $filter_tahun ?>&status=<?= $filter_status ?>&kelas=<?= $filter_kelas ?>" 
                               class="btn btn-outline-primary btn-sm" target="_blank">
                                <i class="fas fa-print"></i> Cetak Laporan
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if(mysqli_num_rows($result) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="dataTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>ID Transaksi</th>
                                        <th>Tanggal</th>
                                        <th>Siswa</th>
                                        <th>Kelas</th>
                                        <th>Jumlah</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <strong><?= $row['id_pembayaran'] ?></strong>
                                        </td>
                                        <td>
                                            <?= date('d/m/Y', strtotime($row['tgl_bayar'])) ?>
                                            <br>
                                            <small class="text-muted"><?= date('H:i', strtotime($row['created_at'])) ?></small>
                                        </td>
                                        <td>
                                            <div><strong><?= $row['nama'] ?></strong></div>
                                            <small class="text-muted">NISN: <?= $row['nisn'] ?></small>
                                            <?php if($row['nomor_telp']): ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-phone-alt"></i> <?= $row['nomor_telp'] ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $row['nama_kelas'] ?? '-' ?>
                                            <br>
                                            <small class="text-muted">Tahun SPP: <?= $row['spp_tahun'] ?? '-' ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold">Rp <?= number_format($row['jumlah_bayar'], 0, ',', '.') ?></div>
                                            <small class="text-muted">
                                                <?= $row['jumlah_bulan'] ?> bulan
                                                <?php if($row['kembalian'] > 0): ?>
                                                <br>Kembali: Rp <?= number_format($row['kembalian'], 0, ',', '.') ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge-status <?= $row['status'] == 'Sudah Lunas' ? 'badge-lunas' : 'badge-belum' ?>">
                                                <?= $row['status'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="detail.php?id=<?= $row['id_pembayaran'] ?>" 
                                                   class="btn btn-info" 
                                                   title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="cetak_struk.php?id=<?= $row['id_pembayaran'] ?>" 
                                                   class="btn btn-warning" 
                                                   title="Cetak Struk" 
                                                   target="_blank">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                <a href="?delete=<?= $row['id_pembayaran'] ?>" 
                                                   class="btn btn-danger"
                                                   onclick="return confirmDelete('<?= $row['id_pembayaran'] ?>')"
                                                   title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-receipt fa-4x mb-3"></i>
                            <h5>Tidak ada data pembayaran</h5>
                            <p class="mb-0">Silakan lakukan transaksi pembayaran terlebih dahulu</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    function confirmDelete(id) {
        return confirm(`Apakah Anda yakin ingin menghapus transaksi "${id}"?\n\nAksi ini tidak dapat dibatalkan!`);
    }
    
    // Pencarian data di tabel
    document.addEventListener('DOMContentLoaded', function() {
        const table = document.getElementById('dataTable');
        if (table) {
            // Tambahkan input pencarian
            const searchBox = document.createElement('div');
            searchBox.className = 'mb-3';
            searchBox.innerHTML = `
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" id="tableSearch" class="form-control" placeholder="Cari transaksi...">
                </div>
            `;
            
            table.parentNode.insertBefore(searchBox, table);
            
            document.getElementById('tableSearch').addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
                
                for (let i = 0; i < rows.length; i++) {
                    const cells = rows[i].getElementsByTagName('td');
                    let found = false;
                    
                    for (let j = 0; j < cells.length - 1; j++) {
                        if (cells[j].textContent.toLowerCase().indexOf(filter) > -1) {
                            found = true;
                            break;
                        }
                    }
                    
                    rows[i].style.display = found ? '' : 'none';
                }
            });
        }
        
        // Quick month navigation
        const monthSelect = document.getElementById('filter_bulan');
        const yearSelect = document.getElementById('filter_tahun');
        
        // Previous month
        const prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'btn btn-outline-secondary btn-sm';
        prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
        prevBtn.addEventListener('click', function() {
            let month = parseInt(monthSelect.value);
            let year = parseInt(yearSelect.value);
            
            if (month === 1) {
                month = 12;
                year--;
            } else {
                month--;
            }
            
            window.location.href = `?bulan=${month.toString().padStart(2, '0')}&tahun=${year}&status=${document.getElementById('filter_status').value}&kelas=${document.getElementById('filter_kelas').value}`;
        });
        
        // Next month
        const nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'btn btn-outline-secondary btn-sm';
        nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
        nextBtn.addEventListener('click', function() {
            let month = parseInt(monthSelect.value);
            let year = parseInt(yearSelect.value);
            
            if (month === 12) {
                month = 1;
                year++;
            } else {
                month++;
            }
            
            window.location.href = `?bulan=${month.toString().padStart(2, '0')}&tahun=${year}&status=${document.getElementById('filter_status').value}&kelas=${document.getElementById('filter_kelas').value}`;
        });
        
        // Insert navigation buttons
        const monthContainer = monthSelect.parentElement;
        monthContainer.classList.add('month-selector');
        monthContainer.insertBefore(prevBtn, monthSelect);
        monthContainer.appendChild(nextBtn);
    });
    </script>
</body>
</html>