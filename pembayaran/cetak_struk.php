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
$query = "SELECT p.*, s.nisn, s.nis, s.nama, s.nomor_telp,
                 k.nama_kelas, k.komp_keahlian,
                 sp.tahun as spp_tahun,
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
    die("Data pembayaran tidak ditemukan!");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran SPP</title>
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            .struk, .struk * {
                visibility: visible;
            }
            .struk {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
            .no-print {
                display: none !important;
            }
        }
        body {
            font-family: 'Courier New', monospace;
            background: #f8f9fa;
        }
        .struk {
            max-width: 300px;
            margin: 20px auto;
            padding: 20px;
            background: white;
            border: 1px solid #ddd;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .header h3 {
            margin: 0;
            font-size: 18px;
            font-weight: bold;
        }
        .header p {
            margin: 5px 0;
            font-size: 12px;
        }
        .item {
            display: flex;
            justify-content: space-between;
            margin: 5px 0;
            font-size: 13px;
        }
        .item-label {
            font-weight: bold;
        }
        .divider {
            border-top: 1px dashed #000;
            margin: 10px 0;
        }
        .total {
            font-weight: bold;
            font-size: 14px;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 10px;
            border-top: 2px dashed #000;
            font-size: 11px;
        }
        .barcode {
            text-align: center;
            margin: 10px 0;
            padding: 5px;
        }
    </style>
</head>
<body>
    <div class="struk">
        <!-- Header -->
        <div class="header">
            <h3>SMK BINA BANGSA</h3>
            <p>SISTEM PEMBAYARAN SPP</p>
            <p>Jl. Pendidikan No. 123, Kota Bandung</p>
            <p>Telp: (022) 123456</p>
        </div>
        
        <!-- Informasi Transaksi -->
        <div class="item">
            <span class="item-label">ID Transaksi:</span>
            <span><?= $pembayaran['id_pembayaran'] ?></span>
        </div>
        <div class="item">
            <span class="item-label">Tanggal:</span>
            <span><?= date('d/m/Y H:i', strtotime($pembayaran['created_at'])) ?></span>
        </div>
        <div class="item">
            <span class="item-label">Petugas:</span>
            <span><?= $pembayaran['petugas'] ?? $_SESSION['nama'] ?></span>
        </div>
        
        <div class="divider"></div>
        
        <!-- Informasi Siswa -->
        <div class="item">
            <span class="item-label">NISN:</span>
            <span><?= $pembayaran['nisn'] ?></span>
        </div>
        <div class="item">
            <span class="item-label">Nama:</span>
            <span><?= $pembayaran['nama'] ?></span>
        </div>
        <div class="item">
            <span class="item-label">Kelas:</span>
            <span><?= $pembayaran['nama_kelas'] ?></span>
        </div>
        
        <div class="divider"></div>
        
        <!-- Rincian Pembayaran -->
        <div class="item">
            <span>SPP <?= $pembayaran['jumlah_bulan'] ?> bulan</span>
            <span>Rp <?= number_format($pembayaran['jumlah_bayar'], 0, ',', '.') ?></span>
        </div>
        
        <div class="divider"></div>
        
        <!-- Total -->
        <div class="item total">
            <span>TOTAL:</span>
            <span>Rp <?= number_format($pembayaran['jumlah_bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="item">
            <span>Dibayar:</span>
            <span>Rp <?= number_format($pembayaran['nominal_bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="item total">
            <span>KEMBALI:</span>
            <span>Rp <?= number_format($pembayaran['kembalian'], 0, ',', '.') ?></span>
        </div>
        
        <div class="divider"></div>
        
        <!-- Status -->
        <div class="item">
            <span class="item-label">Status:</span>
            <span style="color: <?= $pembayaran['status'] == 'Sudah Lunas' ? 'green' : 'red' ?>;">
                <?= $pembayaran['status'] ?>
            </span>
        </div>
        <div class="item">
            <span class="item-label">Batas Bayar:</span>
            <span><?= date('d/m/Y', strtotime($pembayaran['batas_pembayaran'])) ?></span>
        </div>
        
        <!-- Barcode -->
        <div class="barcode">
            <div style="font-family: 'Libre Barcode 128', cursive; font-size: 40px; letter-spacing: 2px;">
                *<?= $pembayaran['id_pembayaran'] ?>*
            </div>
            <small><?= $pembayaran['id_pembayaran'] ?></small>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>** TERIMA KASIH **</p>
            <p>Simpan struk ini sebagai bukti pembayaran</p>
            <p>Struk ini sah tanpa tanda tangan dan cap</p>
        </div>
    </div>
    
    <!-- Tombol Print -->
    <div class="text-center mt-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Cetak Struk
        </button>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
    
    <script>
    // Auto print ketika halaman dibuka
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 1000);
    };
    
    // Kembali setelah print
    window.onafterprint = function() {
        // window.location.href = 'index.php';
    };
    </script>
</body>
</html>