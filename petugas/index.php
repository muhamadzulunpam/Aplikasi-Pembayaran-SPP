<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

// Hapus data
if (isset($_GET['delete'])) {
    $id = sanitize($_GET['delete']);
    
    // Jangan hapus diri sendiri
    if ($id == $_SESSION['user_id']) {
        $message = "Tidak dapat menghapus akun yang sedang login!";
        $message_type = "warning";
    }
    // Jangan hapus admin utama
    else if ($id == 'ADM001') {
        $message = "Tidak dapat menghapus admin utama!";
        $message_type = "warning";
    } else {
        $delete_query = "DELETE FROM tb_petugas WHERE id_petugas = '$id'";
        
        if (mysqli_query($conn, $delete_query)) {
            $message = "Data petugas berhasil dihapus!";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

// Ambil data petugas
$query = "SELECT * FROM tb_petugas ORDER BY 
          CASE level 
            WHEN 'admin' THEN 1 
            WHEN 'petugas' THEN 2 
            ELSE 3 
          END, nama_petugas";
$result = mysqli_query($conn, $query);

$title = "Data Petugas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Petugas</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 mt-5">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Data Petugas</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="create.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Tambah Petugas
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
                        <div class="table-responsive">
                            <table class="table table-hover" id="dataTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>No</th>
                                        <th>ID Petugas</th>
                                        <th>Username</th>
                                        <th>Nama Petugas</th>
                                        <th>Level</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(mysqli_num_rows($result) > 0): ?>
                                        <?php $no = 1; ?>
                                        <?php while($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td>
                                                <?= $row['id_petugas'] ?>
                                                <?php if($row['id_petugas'] == $_SESSION['user_id']): ?>
                                                    <span class="badge bg-info">Anda</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $row['username'] ?></td>
                                            <td><?= $row['nama_petugas'] ?></td>
                                            <td>
                                                <span class="badge bg-<?= $row['level'] == 'admin' ? 'danger' : 'primary' ?>">
                                                    <?= ucfirst($row['level']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                            <td>
                                                <a href="edit.php?id=<?= $row['id_petugas'] ?>" 
                                                   class="btn btn-sm btn-warning" 
                                                   title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                
                                                <?php if($row['id_petugas'] != 'ADM001' && $row['id_petugas'] != $_SESSION['user_id']): ?>
                                                <a href="?delete=<?= $row['id_petugas'] ?>" 
                                                   class="btn btn-sm btn-danger"
                                                   onclick="return confirmDelete('<?= $row['nama_petugas'] ?>')"
                                                   title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled title="Tidak dapat dihapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                <i class="fas fa-users fa-3x mb-3"></i><br>
                                                Belum ada data petugas
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    function confirmDelete(nama) {
        return confirm(`Apakah Anda yakin ingin menghapus petugas "${nama}"?\n\nAksi ini tidak dapat dibatalkan!`);
    }
    
    // Tambahkan fitur pencarian
    document.addEventListener('DOMContentLoaded', function() {
        const table = document.getElementById('dataTable');
        if (table) {
            // Tambahkan input pencarian
            const searchDiv = document.createElement('div');
            searchDiv.className = 'mb-3';
            searchDiv.innerHTML = `
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" id="searchInput" class="form-control" 
                           placeholder="Cari petugas...">
                </div>
            `;
            
            table.parentNode.insertBefore(searchDiv, table);
            
            // Fungsi pencarian
            document.getElementById('searchInput').addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
                
                for (let i = 0; i < rows.length; i++) {
                    const cells = rows[i].getElementsByTagName('td');
                    let found = false;
                    
                    for (let j = 0; j < cells.length - 1; j++) { // Skip kolom aksi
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
</body>
</html>