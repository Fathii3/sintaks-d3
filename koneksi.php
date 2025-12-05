<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_sia_ti";

// Koneksi ke database
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("<h3>Koneksi Gagal: " . mysqli_connect_error() . "</h3>");
}

/**
 * Fungsi Helper untuk mengambil data user
 * Menghindari duplikasi kode di setiap dashboard
 */
function get_user_data($conn, $user_id, $role) {
    $data = null;
    
    if ($role == 'mahasiswa') {
        // Join dengan tabel prodi untuk mengambil nama prodi
        $query = "SELECT m.*, p.nama_prodi 
                  FROM mahasiswa m 
                  LEFT JOIN prodi p ON m.prodi_id = p.id 
                  WHERE m.user_id = '$user_id'";
    } elseif ($role == 'dosen') {
        $query = "SELECT * FROM dosen WHERE user_id = '$user_id'";
    } elseif ($role == 'orang_tua') {
        $query = "SELECT * FROM orang_tua WHERE user_id = '$user_id'";
    } elseif ($role == 'prodi') {
        $query = "SELECT * FROM users WHERE id = '$user_id'"; // Admin tidak punya tabel profil khusus
    }

    if(isset($query)) {
        $result = mysqli_query($conn, $query);
        if($result && mysqli_num_rows($result) > 0) {
            $data = mysqli_fetch_assoc($result);
        }
    }
    
    return $data;
}
?>