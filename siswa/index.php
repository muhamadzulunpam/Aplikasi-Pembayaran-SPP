<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Filter
$filter_kelas = isset($_GET['kelas']) ? sanitize($_GET['kelas']) : '';
$filter_search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Hapus data
if (isset($_GET['delete'])) {
    $nisn = sanitize($_GET['delete']);
    
    // Cek apakah siswa memiliki riwayat pembayaran
    $check_pembayaran = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_pembayaran WHERE nisn = '$nisn'");
    $check = mysqli_fetch_assoc($check_pembayaran);
    
    if ($check['total'] == 0) {
        $delete_query = "DELETE FROM tb_siswa WHERE nisn = '$nisn'";
        
        if (mysqli_query($conn, $delete_query)) {
            $message = "Data siswa berhasil dihapus!";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    } else {
        $message = "Siswa tidak dapat dihapus karena memiliki riwayat pembayaran!";
        $message_type = "warning";
    }
}

// Ambil data kelas untuk filter
$kelas_query = "SELECT * FROM tb_kelas ORDER BY nama_kelas";
$kelas_result = mysqli_query($conn, $kelas_query);

// Build query untuk data siswa
$query = "SELECT s.*, k.nama_kelas as kelas_nama, k.komp_keahlian, sp.tahun as spp_tahun, sp.nominal as spp_nominal 
          FROM tb_siswa s 
          LEFT JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
          LEFT JOIN tb_spp sp ON s.id_spp = sp.id_spp 
          WHERE 1=1";

if (!empty($filter_kelas)) {
    $query .= " AND s.id_kelas = '$filter_kelas'";
}

if (!empty($filter_search)) {
    $query .= " AND (s.nisn LIKE '%$filter_search%' OR s.nis LIKE '%$filter_search%' OR s.nama LIKE '%$filter_search%')";
}

$query .= " ORDER BY s.nama";

$result = mysqli_query($conn, $query);

$title = "Data Siswa";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa</title>
    <?php include '../templates/header.php'; ?>
    <style>
        .status-lunas {
            background-color: #d4edda;
            color: #155724;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 0.8em;
        }
        .status-belum {
            background-color: #f8d7da;
            color: #721c24;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 0.8em;
        }
        .badge-kelas {
            background-color: #6c757d;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8em;
        }
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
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
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-5">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Data Siswa</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="create.php" class="btn btn-primary" onclick="return confirmTambah()">
                            <i class="fas fa-plus"></i> Tambah Siswa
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
                            <div class="col-md-4">
                                <label for="filter_kelas" class="form-label">Filter Kelas</label>
                                <select class="form-select" id="filter_kelas" name="kelas">
                                    <option value="">Semua Kelas</option>
                                    <?php while($kelas = mysqli_fetch_assoc($kelas_result)): ?>
                                    <option value="<?= $kelas['id_kelas'] ?>" <?= $filter_kelas == $kelas['id_kelas'] ? 'selected' : '' ?>>
                                        <?= $kelas['nama_kelas'] ?>
                                    </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="filter_search" class="form-label">Pencarian</label>
                                <input type="text" class="form-control" id="filter_search" name="search" 
                                       value="<?= $filter_search ?>" placeholder="NISN, NIS, atau Nama">
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="btn-group w-100">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-search"></i> Filter
                                    </button>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fas fa-undo"></i> Reset
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Siswa</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $total_query = "SELECT COUNT(*) as total FROM tb_siswa";
                                            if (!empty($filter_kelas)) {
                                                $total_query .= " WHERE id_kelas = '$filter_kelas'";
                                            }
                                            $total_result = mysqli_query($conn, $total_query);
                                            echo mysqli_fetch_assoc($total_result)['total'];
                                            ?>
                                        </h4>
                                    </div>
                                    <i class="fas fa-users fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Kelas X</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $kelas_x_query = "SELECT COUNT(*) as total FROM tb_siswa s 
                                                            JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                                                            WHERE k.nama_kelas LIKE 'X%'";
                                            if (!empty($filter_kelas)) {
                                                $kelas_x_query .= " AND s.id_kelas = '$filter_kelas'";
                                            }
                                            $kelas_x_result = mysqli_query($conn, $kelas_x_query);
                                            echo mysqli_fetch_assoc($kelas_x_result)['total'];
                                            ?>
                                        </h4>
                                    </div>
                                    <i class="fas fa-user-graduate fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Kelas XI</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $kelas_xi_query = "SELECT COUNT(*) as total FROM tb_siswa s 
                                                             JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                                                             WHERE k.nama_kelas LIKE 'XI%'";
                                            if (!empty($filter_kelas)) {
                                                $kelas_xi_query .= " AND s.id_kelas = '$filter_kelas'";
                                            }
                                            $kelas_xi_result = mysqli_query($conn, $kelas_xi_query);
                                            echo mysqli_fetch_assoc($kelas_xi_result)['total'];
                                            ?>
                                        </h4>
                                    </div>
                                    <i class="fas fa-graduation-cap fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Kelas XII</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $kelas_xii_query = "SELECT COUNT(*) as total FROM tb_siswa s 
                                                              JOIN tb_kelas k ON s.id_kelas = k.id_kelas 
                                                              WHERE k.nama_kelas LIKE 'XII%'";
                                            if (!empty($filter_kelas)) {
                                                $kelas_xii_query .= " AND s.id_kelas = '$filter_kelas'";
                                            }
                                            $kelas_xii_result = mysqli_query($conn, $kelas_xii_query);
                                            echo mysqli_fetch_assoc($kelas_xii_result)['total'];
                                            ?>
                                        </h4>
                                    </div>
                                    <i class="fas fa-user-tie fa-2x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Daftar Siswa</h5>
                    </div>
                    <div class="card-body">
                        <?php if(mysqli_num_rows($result) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover" id="dataTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Avatar</th>
                                        <th>NISN / NIS</th>
                                        <th>Nama Siswa</th>
                                        <th>Kelas</th>
                                        <th>SPP</th>
                                        <th>Status Bayar</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; ?>
                                    <?php while($row = mysqli_fetch_assoc($result)): 
                                        // Hitung status pembayaran
                                        $query_status = "SELECT COUNT(*) as total_bayar FROM tb_pembayaran WHERE nisn = '{$row['nisn']}'";
                                        $result_status = mysqli_query($conn, $query_status);
                                        $status = mysqli_fetch_assoc($result_status);
                                        $total_bulan = $status['total_bayar'];
                                        
                                        // Ambil inisial nama
                                        $inisial = substr($row['nama'], 0, 1);
                                        $nama_parts = explode(' ', $row['nama']);
                                        if (count($nama_parts) > 1) {
                                            $inisial .= substr(end($nama_parts), 0, 1);
                                        }
                                        $inisial = strtoupper($inisial);
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="avatar">
                                                <?= $inisial ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div><strong><?= $row['nisn'] ?></strong></div>
                                            <small class="text-muted">NIS: <?= $row['nis'] ?></small>
                                        </td>
                                        <td>
                                            <strong><?= $row['nama'] ?></strong>
                                            <?php if($row['nomor_telp']): ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-phone-alt"></i> <?= $row['nomor_telp'] ?>
                                            </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-kelas">
                                                <?= $row['kelas_nama'] ?? '-' ?>
                                            </span>
                                            <?php if($row['komp_keahlian']): ?>
                                            <br>
                                            <small class="text-muted"><?= $row['komp_keahlian'] ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <small>
                                                Tahun <?= $row['spp_tahun'] ?><br>
                                                Rp <?= number_format($row['spp_nominal'], 0, ',', '.') ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if($total_bulan == 0): ?>
                                                <span class="status-belum">Belum Bayar</span>
                                            <?php elseif($total_bulan < 12): ?>
                                                <span class="status-belum">Bayar <?= $total_bulan ?> bulan</span>
                                            <?php else: ?>
                                                <span class="status-lunas">Lunas</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="edit.php?id=<?= $row['nisn'] ?>" 
                                                   class="btn btn-warning" 
                                                   title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                
                                                <?php 
                                                $check_pembayaran = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_pembayaran WHERE nisn = '{$row['nisn']}'");
                                                $check = mysqli_fetch_assoc($check_pembayaran);
                                                ?>
                                                
                                                <?php if($check['total'] == 0): ?>
                                                <a href="?delete=<?= $row['nisn'] ?>" 
                                                   class="btn btn-danger"
                                                   onclick="return confirmDelete('<?= $row['nama'] ?>')"
                                                   title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php else: ?>
                                                <button class="btn btn-secondary" 
                                                        title="Tidak dapat dihapus (memiliki riwayat pembayaran)"
                                                        data-bs-toggle="tooltip" 
                                                        data-bs-placement="top">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                                
                                                <a href="../pembayaran/bayar.php?nisn=<?= $row['nisn'] ?>" 
                                                   class="btn btn-success"
                                                   title="Bayar SPP">
                                                    <i class="fas fa-money-bill-wave"></i>
                                                </a>
                                                
                                                <a href="detail.php?id=<?= $row['nisn'] ?>" 
                                                   class="btn btn-info"
                                                   title="Detail">
                                                    <i class="fas fa-eye"></i>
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
                            <i class="fas fa-user-graduate fa-4x mb-3"></i>
                            <h5>Belum ada data siswa</h5>
                            <p class="mb-0">Silakan tambah data siswa terlebih dahulu</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Export Button -->
                <?php if(mysqli_num_rows($result) > 0): ?>
                <div class="mt-3 text-end">
                    <a href="export.php?kelas=<?= $filter_kelas ?>&search=<?= $filter_search ?>" 
                       class="btn btn-outline-primary">
                        <i class="fas fa-download"></i> Export Data
                    </a>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    function confirmDelete(nama) {
        return confirm(`Apakah Anda yakin ingin menghapus siswa "${nama}"?\n\nAksi ini tidak dapat dibatalkan!`);
    }
    
    // Pencarian data di tabel
    document.addEventListener('DOMContentLoaded', function() {
        // Tambahkan fitur pencarian cepat di tabel
        const searchBox = document.createElement('div');
        searchBox.className = 'mb-3';
        searchBox.innerHTML = `
            <div class="input-group">
                <span class="input-group-text">
                    <i class="fas fa-search"></i>
                </span>
                <input type="text" id="tableSearch" class="form-control" placeholder="Cari dalam tabel...">
            </div>
        `;
        
        const table = document.getElementById('dataTable');
        if (table) {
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
    });
    </script>
    <script>
        function confirmTambah() {
            return confirm('Apakah Anda ingin menambah data siswa baru?');
        }
    </script>
</body>
</html>