<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isPetugas()) {
    header('Location: ../index.php');
    exit();
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_kelas = sanitize($_POST['id_kelas']);
    $nama_kelas = sanitize($_POST['nama_kelas']);
    $komp_keahlian = sanitize($_POST['komp_keahlian']);
    
    // Generate ID Kelas jika kosong
    if (empty($id_kelas)) {
        $last_id = mysqli_query($conn, "SELECT MAX(id_kelas) as last FROM tb_kelas");
        $last = mysqli_fetch_assoc($last_id);
        
        if ($last['last']) {
            if (preg_match('/^KLS(\d+)$/', $last['last'], $matches)) {
                $num = (int) $matches[1] + 1;
                $id_kelas = 'KLS' . str_pad($num, 3, '0', STR_PAD_LEFT);
            } else {
                $id_kelas = 'KLS001';
            }
        } else {
            $id_kelas = 'KLS001';
        }
    }
    
    // Cek apakah nama kelas sudah ada
    $check_kelas = mysqli_query($conn, "SELECT * FROM tb_kelas WHERE nama_kelas = '$nama_kelas'");
    if (mysqli_num_rows($check_kelas) > 0) {
        $message = "Nama kelas '$nama_kelas' sudah ada!";
        $message_type = "warning";
    } else {
        $query = "INSERT INTO tb_kelas (id_kelas, nama_kelas, komp_keahlian) 
                  VALUES ('$id_kelas', '$nama_kelas', '$komp_keahlian')";
        
        if (mysqli_query($conn, $query)) {
            $message = "Data kelas berhasil ditambahkan!";
            $message_type = "success";
            header("refresh:2;url=index.php");
        } else {
            $message = "Gagal menambahkan data: " . mysqli_error($conn);
            $message_type = "danger";
        }
    }
}

$title = "Tambah Data Kelas";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data Kelas</title>
    <?php include '../templates/header.php'; ?>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <?php include '../templates/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Tambah Data Kelas</h1>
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
                                    <input type="text" class="form-control" id="id_kelas" name="id_kelas" 
                                           placeholder="Kosongkan untuk generate otomatis">
                                    <div class="form-text">Format: KLS001, KLS002, dst.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="nama_kelas" class="form-label">Nama Kelas</label>
                                    <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" 
                                           required placeholder="Contoh: X RPL 1">
                                    <div class="form-text">Contoh: X RPL 1, XI TKJ 2, XII MM 3</div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="komp_keahlian" class="form-label">Kompetensi Keahlian</label>
                                <select class="form-select" id="komp_keahlian" name="komp_keahlian" required>
                                    <option value="">Pilih Kompetensi Keahlian</option>
                                    <option value="Rekayasa Perangkat Lunak">Rekayasa Perangkat Lunak (RPL)</option>
                                    <option value="Teknik Komputer dan Jaringan">Teknik Komputer dan Jaringan (TKJ)</option>
                                    <option value="Multimedia">Multimedia (MM)</option>
                                    <option value="Teknik Kendaraan Ringan">Teknik Kendaraan Ringan (TKR)</option>
                                    <option value="Teknik dan Bisnis Sepeda Motor">Teknik dan Bisnis Sepeda Motor (TBSM)</option>
                                    <option value="Akuntansi dan Keuangan Lembaga">Akuntansi dan Keuangan Lembaga (AKL)</option>
                                    <option value="Otomatisasi dan Tata Kelola Perkantoran">Otomatisasi dan Tata Kelola Perkantoran (OTKP)</option>
                                    <option value="Bisnis Daring dan Pemasaran">Bisnis Daring dan Pemasaran (BDPM)</option>
                                    <option value="Perhotelan">Perhotelan</option>
                                    <option value="Tata Boga">Tata Boga</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-text">
                                    <strong>Keterangan:</strong><br>
                                    • Nama kelas harus unik<br>
                                    • Pilih kompetensi keahlian yang sesuai
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="reset" class="btn btn-secondary">Reset</button>
                                <button type="submit" class="btn btn-primary">Simpan Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <?php include '../templates/footer.php'; ?>
    
    <script>
    // Auto generate ID jika kosong
    document.getElementById('id_kelas').addEventListener('blur', function() {
        if (!this.value.trim()) {
            fetch('../ajax/generate_id.php?type=kelas')
                .then(response => response.text())
                .then(data => {
                    if (data) {
                        this.value = data;
                    }
                });
        }
    });
    
    // Validasi nama kelas
    document.getElementById('nama_kelas').addEventListener('blur', function() {
        const namaKelas = this.value.trim();
        if (namaKelas) {
            // Format validation: Angka Romawi/Romawi + Spasi + Jurusan + Spasi + Angka
            const pattern = /^(X|XI|XII)\s+(RPL|TKJ|MM|TKR|TBSM|AKL|OTKP|BDPM)\s+\d+$/i;
            if (!pattern.test(namaKelas)) {
                this.classList.add('is-invalid');
                const feedback = this.nextElementSibling || document.createElement('div');
                feedback.className = 'invalid-feedback';
                feedback.textContent = 'Format: X RPL 1, XI TKJ 2, XII MM 3';
                this.parentNode.appendChild(feedback);
            } else {
                this.classList.remove('is-invalid');
            }
        }
    });
    </script>
</body>
</html>