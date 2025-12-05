<?php
session_start();
include 'koneksi.php';
if ($_SESSION['role'] != 'prodi') { header("Location: index.php"); exit; }

// --- LOGIKA CRUD BACKEND ---
// 1. Tambah MK
if (isset($_POST['add_mk'])) {
    $kode = $_POST['kode']; $nama = $_POST['nama']; $sks = $_POST['sks']; $smt = $_POST['smt']; $dosen = $_POST['dosen'];
    mysqli_query($conn, "INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester, prodi_id, dosen_pengampu_nidn) VALUES ('$kode','$nama','$sks','$smt',1,'$dosen')");
    header("Location: ?page=kurikulum");
}
// 2. Hapus MK
if (isset($_GET['del_mk'])) {
    $id = $_GET['del_mk'];
    mysqli_query($conn, "DELETE FROM mata_kuliah WHERE id='$id'");
    header("Location: ?page=kurikulum");
}
// 3. Tambah Prestasi
if (isset($_POST['add_prestasi'])) {
    $nim = $_POST['nim']; $judul = $_POST['judul']; $tingkat = $_POST['tingkat']; $thn = $_POST['tahun']; $desc = $_POST['desc'];
    mysqli_query($conn, "INSERT INTO prestasi (mahasiswa_nim, nama_prestasi, tingkat, tahun, deskripsi) VALUES ('$nim','$judul','$tingkat','$thn','$desc')");
    header("Location: ?page=prestasi");
}
// 4. Tambah Pengumuman (Notifikasi)
if (isset($_POST['add_info'])) {
    $judul = $_POST['judul']; $isi = $_POST['isi']; $target = $_POST['target'];
    mysqli_query($conn, "INSERT INTO pengumuman (judul, isi, target_role, tanggal) VALUES ('$judul','$isi','$target',CURDATE())");
    header("Location: ?page=info");
}
// 5. Hapus Pengumuman
if (isset($_GET['del_info'])) {
    $id = $_GET['del_info'];
    mysqli_query($conn, "DELETE FROM pengumuman WHERE id='$id'");
    header("Location: ?page=info");
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
?>
<!DOCTYPE html>
<html>
<head><title>Prodi - Admin</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header"><h2>ADMIN PRODI</h2></div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">Dashboard</a></li>
            <li><a href="?page=kurikulum" class="menu-link <?php echo $page=='kurikulum'?'active':''; ?>">Manajemen Kurikulum</a></li>
            <li><a href="?page=prestasi" class="menu-link <?php echo $page=='prestasi'?'active':''; ?>">Prestasi Mahasiswa</a></li>
            <li><a href="?page=monitor" class="menu-link <?php echo $page=='monitor'?'active':''; ?>">Monitoring KRS/KHS</a></li>
            <li><a href="?page=info" class="menu-link <?php echo $page=='info'?'active':''; ?>">Kelola Pengumuman</a></li>
            <li><a href="logout.php" class="menu-link logout">Keluar</a></li>
        </ul>
    </div>
    <div class="main-content">
        <div class="top-bar"><h3>Panel Program Studi</h3></div>

        <?php if($page=='dashboard'): ?>
            <div class="grid-3">
                <div class="card"><h4>Total Mahasiswa</h4><div class="value"><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT * FROM mahasiswa")); ?></div></div>
                <div class="card"><h4>Total Dosen</h4><div class="value"><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT * FROM dosen")); ?></div></div>
                <div class="card"><h4>Prestasi</h4><div class="value"><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT * FROM prestasi")); ?></div></div>
            </div>
            <!-- Bantuan -->
            <div class="help-section">
                <h4>Pusat Bantuan Prodi</h4>
                <p>Jika terjadi kendala sistem, hubungi <strong>helpdesk@usu.ac.id</strong> atau ekstensi 101.</p>
            </div>

        <?php elseif($page=='kurikulum'): ?>
            <div class="form-box">
                <h4>Tambah Mata Kuliah</h4>
                <form method="POST">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                        <input type="text" name="kode" class="input-field" placeholder="Kode MK" required>
                        <input type="text" name="nama" class="input-field" placeholder="Nama MK" required>
                        <input type="number" name="sks" class="input-field" placeholder="SKS" required>
                        <input type="number" name="smt" class="input-field" placeholder="Semester" required>
                        <select name="dosen" class="input-field">
                            <?php $d=mysqli_query($conn,"SELECT * FROM dosen"); while($r=mysqli_fetch_assoc($d)){echo "<option value='{$r['nidn']}'>{$r['nama']}</option>";} ?>
                        </select>
                    </div>
                    <button type="submit" name="add_mk" class="btn btn-primary" style="margin-top:10px;">Simpan MK</button>
                </form>
            </div>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Kode</th><th>Nama</th><th>SKS</th><th>Smt</th><th>Dosen</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php $q=mysqli_query($conn,"SELECT mk.*, d.nama FROM mata_kuliah mk JOIN dosen d ON mk.dosen_pengampu_nidn=d.nidn");
                        while($r=mysqli_fetch_assoc($q)): ?>
                        <tr>
                            <td><?php echo $r['kode_mk']; ?></td><td><?php echo $r['nama_mk']; ?></td><td><?php echo $r['sks']; ?></td>
                            <td><?php echo $r['semester']; ?></td><td><?php echo $r['nama']; ?></td>
                            <td><a href="?del_mk=<?php echo $r['id']; ?>" class="btn btn-danger" onclick="return confirm('Hapus?')">Hapus</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($page=='prestasi'): ?>
            <div class="form-box">
                <h4>Input Prestasi Mahasiswa</h4>
                <form method="POST">
                    <select name="nim" class="input-field" style="margin-bottom:10px;">
                        <?php $m=mysqli_query($conn,"SELECT * FROM mahasiswa"); while($r=mysqli_fetch_assoc($m)){echo "<option value='{$r['nim']}'>{$r['nim']} - {$r['nama']}</option>";} ?>
                    </select>
                    <input type="text" name="judul" class="input-field" placeholder="Judul Prestasi" style="margin-bottom:10px;" required>
                    <div style="display:flex; gap:10px; margin-bottom:10px;">
                        <select name="tingkat" class="input-field"><option>Lokal</option><option>Nasional</option><option>Internasional</option></select>
                        <input type="number" name="tahun" class="input-field" placeholder="Tahun" required>
                    </div>
                    <textarea name="desc" class="input-field" placeholder="Deskripsi Singkat"></textarea>
                    <button type="submit" name="add_prestasi" class="btn btn-primary" style="margin-top:10px;">Simpan Prestasi</button>
                </form>
            </div>
            
        <?php elseif($page=='info'): ?>
            <div class="form-box">
                <h4>Buat Pengumuman Baru (Notifikasi)</h4>
                <form method="POST">
                    <input type="text" name="judul" class="input-field" placeholder="Judul Pengumuman" style="margin-bottom:10px;" required>
                    <textarea name="isi" class="input-field" placeholder="Isi pengumuman..." style="margin-bottom:10px;" required></textarea>
                    <select name="target" class="input-field" style="margin-bottom:10px;">
                        <option value="semua">Semua User</option>
                        <option value="mahasiswa">Mahasiswa Saja</option>
                        <option value="dosen">Dosen Saja</option>
                    </select>
                    <button type="submit" name="add_info" class="btn btn-primary">Sebarkan Notifikasi</button>
                </form>
            </div>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>Tanggal</th><th>Judul</th><th>Target</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php $q=mysqli_query($conn,"SELECT * FROM pengumuman ORDER BY id DESC"); while($r=mysqli_fetch_assoc($q)): ?>
                        <tr>
                            <td><?php echo $r['tanggal']; ?></td><td><?php echo $r['judul']; ?></td><td><?php echo $r['target_role']; ?></td>
                            <td><a href="?del_info=<?php echo $r['id']; ?>" class="btn btn-danger">Hapus</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif($page=='monitor'): ?>
            <div class="card">
                <h4>Monitoring Akademik</h4>
                <p>Fitur ini menampilkan ringkasan data KRS dan Nilai Mahasiswa.</p>
                <br>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>NIM</th><th>Nama</th><th>Total SKS Diambil</th><th>IPK Sementara</th></tr></thead>
                        <tbody>
                            <?php $q=mysqli_query($conn,"SELECT m.nim, m.nama FROM mahasiswa m"); while($r=mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?php echo $r['nim']; ?></td>
                                <td><?php echo $r['nama']; ?></td>
                                <td>21 SKS</td> <!-- Dummy Logic for display -->
                                <td>3.75</td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>