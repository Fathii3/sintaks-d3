<?php
session_start();
include 'koneksi.php';
if ($_SESSION['role'] != 'orang_tua') { header("Location: index.php"); exit; }
$data = get_user_data($conn, $_SESSION['user_id'], 'orang_tua');
$id_ortu = $data['id'];
$q_anak = mysqli_query($conn, "SELECT * FROM mahasiswa WHERE orang_tua_id = '$id_ortu'");
$anak = mysqli_fetch_assoc($q_anak);
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html>
<head><title>Orang Tua</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header"><h2>MONITORING</h2></div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">Dashboard & Info</a></li>
            <li><a href="?page=nilai" class="menu-link <?php echo $page=='nilai'?'active':''; ?>">Nilai Anak</a></li>
            <li><a href="?page=absensi" class="menu-link <?php echo $page=='absensi'?'active':''; ?>">Kehadiran</a></li>
            <li><a href="logout.php" class="menu-link logout">Keluar</a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="top-bar"><h3>Halo, Bapak/Ibu <?php echo $data['nama']; ?></h3></div>
        
        <?php if($anak): ?>
            <div style="background:#dcfce7; color:#166534; padding:15px; border-radius:8px; margin-bottom:20px;">
                Memantau: <strong><?php echo $anak['nama']; ?></strong> (NIM: <?php echo $anak['nim']; ?>)
            </div>
        <?php endif; ?>

        <?php if($page=='dashboard'): ?>
             <div class="card">
                <h4>Informasi Kampus untuk Orang Tua</h4>
                <?php $q=mysqli_query($conn,"SELECT * FROM pengumuman WHERE target_role IN ('semua') ORDER BY tanggal DESC"); 
                while($n=mysqli_fetch_assoc($q)): ?>
                <div class="notif-box">
                    <div class="notif-title"><?php echo $n['judul']; ?> <small><?php echo $n['tanggal']; ?></small></div>
                    <p><?php echo $n['isi']; ?></p>
                </div>
                <?php endwhile; ?>
            </div>
            <div class="help-section">
                <h4>Bantuan Orang Tua</h4>
                <p>Ingin konsultasi dengan Dosen Wali? Silakan hubungi prodi di jam kerja: 08.00 - 16.00 WIB.</p>
            </div>

        <?php elseif($page=='nilai'): ?>
             <div class="table-responsive">
                <h4>Transkrip Nilai</h4>
                <table>
                    <thead><tr><th>Mata Kuliah</th><th>Nilai Akhir</th></tr></thead>
                    <tbody>
                         <?php 
                         if($anak){
                             $nim=$anak['nim'];
                             $q=mysqli_query($conn,"SELECT n.*, mk.nama_mk FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id=mk.id WHERE n.mahasiswa_nim='$nim'");
                             while($r=mysqli_fetch_assoc($q)){
                                 echo "<tr><td>{$r['nama_mk']}</td><td>{$r['nilai_akhir']}</td></tr>";
                             }
                         }
                         ?>
                    </tbody>
                </table>
            </div>
        <?php elseif($page=='absensi'): ?>
            <div class="table-responsive">
                <h4>Rekap Kehadiran</h4>
                <table>
                    <thead><tr><th>Tanggal</th><th>MK</th><th>Status</th></tr></thead>
                    <tbody>
                         <?php 
                         if($anak){
                             $nim=$anak['nim'];
                             $q=mysqli_query($conn,"SELECT a.*, mk.nama_mk FROM absensi a JOIN mata_kuliah mk ON a.mata_kuliah_id=mk.id WHERE a.mahasiswa_nim='$nim'");
                             while($r=mysqli_fetch_assoc($q)){
                                 echo "<tr><td>{$r['tanggal']}</td><td>{$r['nama_mk']}</td><td>{$r['status']}</td></tr>";
                             }
                         }
                         ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>