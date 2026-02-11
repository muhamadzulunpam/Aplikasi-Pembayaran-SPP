<?php
session_start();

$host = "localhost";
$username = "root";
$password = "";
$database = "db_spp";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Fungsi untuk mencegah SQL Injection
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, htmlspecialchars(strip_tags(trim($data))));
}

// Cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['level']) && $_SESSION['level'] == 'admin';
}

function isPetugas() {
    return isset($_SESSION['level']) && in_array($_SESSION['level'], ['admin', 'petugas']);
}
// Fungsi untuk generate ID pembayaran unik
function generatePaymentID($conn) {
    // Ambil ID terakhir
    $query = "SELECT MAX(id_pembayaran) as last_id FROM tb_pembayaran 
              WHERE id_pembayaran LIKE 'PAY%' 
              ORDER BY id_pembayaran DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    if ($row['last_id']) {
        // Ekstrak angka dari ID (format: PAY001, PAY002, dst)
        if (preg_match('/^PAY(\d+)$/', $row['last_id'], $matches)) {
            $next_num = (int) $matches[1] + 1;
            $id_pembayaran = 'PAY' . str_pad($next_num, 6, '0', STR_PAD_LEFT);
        } else {
            // Jika format tidak sesuai, mulai dari 1
            $id_pembayaran = 'PAY000001';
        }
    } else {
        $id_pembayaran = 'PAY000001';
    }
    
    // Pastikan ID belum digunakan (double check)
    $check = mysqli_query($conn, "SELECT * FROM tb_pembayaran WHERE id_pembayaran = '$id_pembayaran'");
    if (mysqli_num_rows($check) > 0) {
        // Jika sudah ada, tambah 1
        $next_num = (int) substr($id_pembayaran, 3) + 1;
        $id_pembayaran = 'PAY' . str_pad($next_num, 6, '0', STR_PAD_LEFT);
    }
    
    return $id_pembayaran;
}

// Fungsi untuk generate ID otomatis
function generateID($conn, $table, $column, $prefix) {
    $query = "SELECT MAX($column) as last_id FROM $table 
              WHERE $column LIKE '$prefix%' 
              ORDER BY $column DESC LIMIT 1";
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    
    if ($row['last_id']) {
        if (preg_match('/^' . $prefix . '(\d+)$/', $row['last_id'], $matches)) {
            $next_num = (int) $matches[1] + 1;
        } else {
            $next_num = 1;
        }
    } else {
        $next_num = 1;
    }
    
    // Tentukan panjang digit berdasarkan prefix
    $digit_length = 6; // default
    if ($prefix == 'PAY') $digit_length = 6;
    elseif ($prefix == 'SPP') $digit_length = 4;
    elseif ($prefix == 'PTG') $digit_length = 3;
    elseif ($prefix == 'KLS') $digit_length = 3;
    
    return $prefix . str_pad($next_num, $digit_length, '0', STR_PAD_LEFT);
}
?>