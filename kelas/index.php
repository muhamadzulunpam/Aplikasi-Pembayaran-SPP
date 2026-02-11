<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Hapus data
if (isset($_GET['delete'])) {
    $id = sanitize($_GET['delete']);
    
    // Cek apakah kelas digunakan oleh siswa
    $check_query = "SELECT COUNT(*) as total FROM tb_siswa WHERE id_kelas = '$id'";
    $check_result = mysqli_query($conn, $check_query);
    $check = mysqli_fetch_assoc($check_result);
    
    if ($check['total'] == 0) {
        $delete_query = "DELETE FROM tb_kelas WHERE id_kelas = '$id'";
        
        if (mysqli_query($conn, $delete_query)) {
            $message = "Data kelas berhasil dihapus!";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    } else {
        $message = "Kelas tidak dapat dihapus karena masih memiliki siswa!";
        $message_type = "warning";
    }
}

// Ambil data kelas dengan jumlah siswa
$query = "SELECT k.*, 
          (SELECT COUNT(*) FROM tb_siswa s WHERE s.id_kelas = k.id_kelas) as jumlah_siswa
          FROM tb_kelas k 
          ORDER BY 
            CASE 
                WHEN nama_kelas LIKE 'X%' THEN 1
                WHEN nama_kelas LIKE 'XI%' THEN 2
                WHEN nama_kelas LIKE 'XII%' THEN 3
                ELSE 4
            END,
            nama_kelas";
$result = mysqli_query($conn, $query);

$title = "Data Kelas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kelas</title>
    <?php include '../templates/header.php'; ?>
    <style>
        .badge-jumlah {
            background-color: #6c757d;
            color: white;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 0.8em;
        }
        .level-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 0.8em;
            font-weight: 500;
        }
        .rpl { background-color: #e3f2fd; color: #0d47a1; }
        .tkj { background-color: #f3e5f5; color: #4a148c; }
        .mm { background-color: #e8f5e9; color: #1b5e20; }
        .tkr { background-color: #fff3e0; color: #e65100; }
        .tbsm { background-color: #fce4ec; color: #880e4f; }
        .akl { background-color: #e0f2f1; color: #004d40; }
        .otkp { background-color: #fff8e1; color: #ff6f00; }
        .bdpm { background-color: #f1f8e9; color: #33691e; }
        .perhotelan { background-color: #ede7f6; color: #311b92; }
        .tataboga { background-color: #ffebee; color: #b71c1c; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-5">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Data Kelas</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="create.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Kelas
                        </a>
                    </div>
                </div>
                
                <?php if($message): ?>
                <div class="alert alert-<?= $message_type ?> alert-dismissible fade show" role="alert">
                    <?= $message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title">Total Kelas</h6>
                                        <h4 class="mb-0">
                                            <?php 
                                            $total_kelas = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_kelas");
                                            echo mysqli_fetch_assoc($total_kelas)['total'];
                                            ?>
                                        </h4>
                                    </div>
                                    <i class="fas fa-chalkboard fa-2x opacity-50"></i>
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
                                            $kelas_x = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_kelas WHERE nama_kelas LIKE 'X%'");
                                            echo mysqli_fetch_assoc($kelas_x)['total'];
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
                                            $kelas_xi = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_kelas WHERE nama_kelas LIKE 'XI%'");
                                            echo mysqli_fetch_assoc($kelas_xi)['total'];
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
                                            $kelas_xii = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_kelas WHERE nama_kelas LIKE 'XII%'");
                                            echo mysqli_fetch_assoc($kelas_xii)['total'];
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
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Daftar Kelas</h5>
                            <div class="input-group" style="width: 300px;">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" id="searchInput" class="form-control" placeholder="Cari kelas...">
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="dataTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>ID Kelas</th>
                                        <th>Nama Kelas</th>
                                        <th>Kompetensi Keahlian</th>
                                        <th>Jumlah Siswa</th>
                                        <th>Dibuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($result) > 0): ?>
                                        <?php $no = 1; ?>
                                        <?php while($row = mysqli_fetch_assoc($result)): 
                                            // Tentukan class untuk badge berdasarkan kompetensi
                                            $komp_class = '';
                                            if (stripos($row['komp_keahlian'], 'Rekayasa') !== false) $komp_class = 'rpl';
                                            elseif (stripos($row['komp_keahlian'], 'Teknik Komputer') !== false) $komp_class = 'tkj';
                                            elseif (stripos($row['komp_keahlian'], 'Multimedia') !== false) $komp_class = 'mm';
                                            elseif (stripos($row['komp_keahlian'], 'Kendaraan Ringan') !== false) $komp_class = 'tkr';
                                            elseif (stripos($row['komp_keahlian'], 'Bisnis Sepeda') !== false) $komp_class = 'tbsm';
                                            elseif (stripos($row['komp_keahlian'], 'Akuntansi') !== false) $komp_class = 'akl';
                                            elseif (stripos($row['komp_keahlian'], 'Otomatisasi') !== false) $komp_class = 'otkp';
                                            elseif (stripos($row['komp_keahlian'], 'Bisnis Daring') !== false) $komp_class = 'bdpm';
                                            elseif (stripos($row['komp_keahlian'], 'Perhotelan') !== false) $komp_class = 'perhotelan';
                                            elseif (stripos($row['komp_keahlian'], 'Tata Boga') !== false) $komp_class = 'tataboga';
                                        ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td>
                                                <span class="badge bg-dark"><?= $row['id_kelas'] ?></span>
                                            </td>
                                            <td>
                                                <strong><?= $row['nama_kelas'] ?></strong>
                                            </td>
                                            <td>
                                                <span class="level-badge <?= $komp_class ?>">
                                                    <?= $row['komp_keahlian'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if($row['jumlah_siswa'] > 0): ?>
                                                    <a href="../siswa/index.php?kelas=<?= $row['id_kelas'] ?>" 
                                                       class="badge-jumlah" 
                                                       title="Lihat siswa">
                                                        <?= $row['jumlah_siswa'] ?> siswa
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('d/m/Y', strtotime($row['created_at'])) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="edit.php?id=<?= $row['id_kelas'] ?>" 
                                                       class="btn btn-warning" 
                                                       title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    
                                                    <?php if($row['jumlah_siswa'] == 0): ?>
                                                    <a href="?delete=<?= $row['id_kelas'] ?>" 
                                                       class="btn btn-danger"
                                                       onclick="return confirmDelete('<?= $row['nama_kelas'] ?>')"
                                                       title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                    <?php else: ?>
                                                    <button class="btn btn-secondary" 
                                                            title="Tidak dapat dihapus (memiliki siswa)"
                                                            data-bs-toggle="tooltip" 
                                                            data-bs-placement="top">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                <i class="fas fa-chalkboard-teacher fa-3x mb-3"></i><br>
                                                Belum ada data kelas
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Summary -->
                        <div class="mt-3">
                            <?php
                            $query_summary = "SELECT komp_keahlian, COUNT(*) as total FROM tb_kelas GROUP BY komp_keahlian";
                            $result_summary = mysqli_query($conn, $query_summary);
                            
                            if (mysqli_num_rows($result_summary) > 0):
                            ?>
                            <div class="alert alert-info mb-0">
                                <h6 class="mb-2"><i class="fas fa-chart-pie me-2"></i>Distribusi Kompetensi Keahlian:</h6>
                                <div class="d-flex flex-wrap gap-2">
                                    <?php while($summary = mysqli_fetch_assoc($result_summary)): 
                                        $jurusan = preg_replace('/\([^)]+\)/', '', $summary['komp_keahlian']);
                                        $jurusan = trim($jurusan);
                                    ?>
                                    <span class="badge bg-primary">
                                        <?= $jurusan ?>: <?= $summary['total'] ?>
                                    </span>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    function confirmDelete(nama) {
        return confirm(`Apakah Anda yakin ingin menghapus kelas "${nama}"?\n\nAksi ini tidak dapat dibatalkan!`);
    }
    
    // Pencarian data
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('searchInput');
        const dataTable = document.getElementById('dataTable');
        
        if (searchInput && dataTable) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = dataTable.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
                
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
        
        // Export button
        document.getElementById('exportBtn').addEventListener('click', function() {
            const table = document.getElementById('dataTable');
            let csv = [];
            const rows = table.querySelectorAll('tr');
            
            for (let i = 0; i < rows.length; i++) {
                const row = [], cols = rows[i].querySelectorAll('td, th');
                
                for (let j = 0; j < cols.length; j++) {
                    // Hapus badge dan icon
                    let text = cols[j].innerText.replace(/siswa/g, '').trim();
                    row.push(text);
                }
                
                csv.push(row.join(','));
            }
            
            // Download CSV
            const csvFile = new Blob([csv.join('\n')], {type: 'text/csv'});
            const downloadLink = document.createElement('a');
            downloadLink.download = `data_kelas_${new Date().toISOString().slice(0,10)}.csv`;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = 'none';
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        });
        
        // Tooltip
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });
    
    // Filter berdasarkan kompetensi
    function filterKomp(komp) {
        const rows = document.querySelectorAll('#dataTable tbody tr');
        rows.forEach(row => {
            const kompCell = row.querySelector('td:nth-child(4)');
            if (komp) {
                row.style.display = kompCell.textContent.includes(komp) ? '' : 'none';
            } else {
                row.style.display = '';
            }
        });
    }
    </script>
</body>
</html>