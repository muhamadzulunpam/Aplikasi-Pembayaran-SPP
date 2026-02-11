<?php
// Cek session dulu
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!-- Sidebar -->
<nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse mt-5">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" 
                   href="../dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <?php if(isset($_SESSION['level']) && $_SESSION['level'] == 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' && basename(dirname($_SERVER['PHP_SELF'])) == 'petugas' ? 'active' : '' ?>" 
                   href="../petugas/index.php">
                    <i class="fas fa-users-cog"></i> Data Petugas
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' && basename(dirname($_SERVER['PHP_SELF'])) == 'spp' ? 'active' : '' ?>" 
                   href="../spp/index.php">
                    <i class="fas fa-money-bill-wave"></i> Data SPP
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' && basename(dirname($_SERVER['PHP_SELF'])) == 'kelas' ? 'active' : '' ?>" 
                   href="../kelas/index.php">
                    <i class="fas fa-chalkboard"></i> Data Kelas
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' && basename(dirname($_SERVER['PHP_SELF'])) == 'siswa' ? 'active' : '' ?>" 
                   href="../siswa/index.php">
                    <i class="fas fa-user-graduate"></i> Data Siswa
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' && basename(dirname($_SERVER['PHP_SELF'])) == 'pembayaran' ? 'active' : '' ?>" 
                   href="../pembayaran/index.php">
                    <i class="fas fa-cash-register"></i> Pembayaran
                </a>
            </li>
            
        </ul>
        
        <!-- User Info -->
        <div class="mt-4 p-3 border-top">
            <div class="d-flex align-items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-user-circle fa-2x text-primary"></i>
                </div>
                <div class="flex-grow-1 ms-3">
                    <h6 class="mb-0"><?= $_SESSION['nama'] ?? 'User' ?></h6>
                    <small class="text-muted"><?= $_SESSION['level'] ?? 'Guest' ?></small>
                </div>
            </div>
        </div>
    </div>
</nav>