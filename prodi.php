<?php
session_start();
include 'koneksi.php';

// Cek Keamanan Login
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'prodi') { 
    header("Location: index.php"); 
    exit; 
}

// ==========================================
// BAGIAN 1: LOGIKA BACKEND (CRUD)
// ==========================================

// 1. KIRIM BALASAN BANTUAN
if (isset($_POST['kirim_balasan'])) {
    $id = $_POST['id_bantuan'];
    $balasan = mysqli_real_escape_string($conn, $_POST['balasan']);
    mysqli_query($conn, "UPDATE bantuan SET balasan='$balasan', status='Selesai' WHERE id='$id'");
    echo "<script>alert('Balasan terkirim ke pelapor!'); window.location='?page=bantuan';</script>";
}

// 2. TAMBAH MATA KULIAH & JADWAL
if (isset($_POST['add_mk'])) {
    $kode    = mysqli_real_escape_string($conn, $_POST['kode']); 
    $nama    = mysqli_real_escape_string($conn, $_POST['nama']); 
    $sks     = $_POST['sks']; 
    $smt     = $_POST['smt']; 
    $dosen   = $_POST['dosen'];
    $hari    = $_POST['hari'];
    $jam     = mysqli_real_escape_string($conn, $_POST['jam']);
    $kelas   = mysqli_real_escape_string($conn, $_POST['kelas']);
    $ruangan = mysqli_real_escape_string($conn, $_POST['ruangan']);
    $lantai  = $_POST['lantai'];

    $q = "INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, semester, prodi_id, dosen_pengampu_nidn, hari, jam_kuliah, nama_kelas, ruangan, lantai) 
          VALUES ('$kode','$nama','$sks','$smt',1,'$dosen', '$hari', '$jam', '$kelas', '$ruangan', '$lantai')";
    
    if(mysqli_query($conn, $q)) { echo "<script>alert('Mata Kuliah & Jadwal Berhasil Ditambahkan!'); window.location='?page=kurikulum';</script>"; }
}

// 3. UPDATE MATA KULIAH
if (isset($_POST['update_mk'])) {
    $id      = $_POST['id_mk'];
    $kode    = mysqli_real_escape_string($conn, $_POST['kode']); 
    $nama    = mysqli_real_escape_string($conn, $_POST['nama']); 
    $sks     = $_POST['sks']; 
    $smt     = $_POST['smt']; 
    $dosen   = $_POST['dosen'];
    $hari    = $_POST['hari'];
    $jam     = mysqli_real_escape_string($conn, $_POST['jam']);
    $kelas   = mysqli_real_escape_string($conn, $_POST['kelas']);
    $ruangan = mysqli_real_escape_string($conn, $_POST['ruangan']);
    $lantai  = $_POST['lantai'];

    $q = "UPDATE mata_kuliah SET kode_mk='$kode', nama_mk='$nama', sks='$sks', semester='$smt', dosen_pengampu_nidn='$dosen', hari='$hari', jam_kuliah='$jam', nama_kelas='$kelas', ruangan='$ruangan', lantai='$lantai' WHERE id='$id'";
    if(mysqli_query($conn, $q)) { echo "<script>alert('Perubahan Jadwal Berhasil Disimpan!'); window.location='?page=kurikulum';</script>"; }
}

// 4. HAPUS MATA KULIAH
if (isset($_GET['del_mk'])) {
    $id = $_GET['del_mk'];
    mysqli_query($conn, "DELETE FROM mata_kuliah WHERE id='$id'");
}

// 5. PRESTASI & PENGUMUMAN
if (isset($_POST['add_prestasi'])) {
    $nim = $_POST['nim']; $judul = mysqli_real_escape_string($conn, $_POST['judul']); $tingkat = $_POST['tingkat']; $thn = $_POST['tahun']; $desc = mysqli_real_escape_string($conn, $_POST['desc']);
    mysqli_query($conn, "INSERT INTO prestasi (mahasiswa_nim, nama_prestasi, tingkat, tahun, deskripsi) VALUES ('$nim','$judul','$tingkat','$thn','$desc')");
    header("Location: ?page=prestasi");
}
if (isset($_GET['del_prestasi'])) {
    $id_pres = $_GET['del_prestasi'];
    mysqli_query($conn, "DELETE FROM prestasi WHERE id='$id_pres'");
    echo "<script>alert('Data Prestasi Berhasil Dihapus!'); window.location='?page=prestasi';</script>";
}
if (isset($_POST['add_info'])) {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']); $isi = mysqli_real_escape_string($conn, $_POST['isi']); $target = $_POST['target'];
    mysqli_query($conn, "INSERT INTO pengumuman (judul, isi, target_role, tanggal) VALUES ('$judul','$isi','$target',CURDATE())");
    echo "<script>alert('Pengumuman terkirim!'); window.location='?page=info';</script>";
}
if (isset($_GET['del_info'])) {
    $id = $_GET['del_info'];
    mysqli_query($conn, "DELETE FROM pengumuman WHERE id='$id'");
    header("Location: ?page=info");
}
if (isset($_GET['solve_bantuan'])) {
    $id = $_GET['solve_bantuan'];
    mysqli_query($conn, "UPDATE bantuan SET status='Selesai' WHERE id='$id'");
    header("Location: ?page=bantuan");
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Prodi - Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .badge-jadwal { font-size: 0.75rem; background: #e0f2fe; color: #0284c7; padding: 2px 6px; border-radius: 4px; display: inline-block; margin-top: 2px; border: 1px solid #bae6fd; }
        .text-muted { color: #64748b; font-size: 0.85rem; }
    </style>
</head>
<body>

<div class="dashboard">
    <div class="sidebar">
        <div class="sidebar-header"><h2>ADMIN PRODI</h2></div>
        <ul class="sidebar-menu">
            <li><a href="?page=dashboard" class="menu-link <?php echo $page=='dashboard'?'active':''; ?>">📊 Dashboard</a></li>
            <li><a href="?page=kurikulum" class="menu-link <?php echo $page=='kurikulum'?'active':''; ?>">📚 Manajemen Matakuliah</a></li>
            <li><a href="?page=prestasi" class="menu-link <?php echo $page=='prestasi'?'active':''; ?>">🏆 Prestasi Mahasiswa</a></li>
            <li><a href="?page=monitor" class="menu-link <?php echo $page=='monitor'?'active':''; ?>">📈 Monitoring KRS/KHS</a></li>
            <li><a href="?page=info" class="menu-link <?php echo $page=='info'?'active':''; ?>">📢 Kelola Pengumuman</a></li>
            <li><a href="?page=bantuan" class="menu-link <?php echo $page=='bantuan'?'active':''; ?>">📩 Pusat Bantuan</a></li>
            <li><a href="logout.php" class="menu-link logout">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="top-bar">
            <h3>Panel Program Studi</h3>
            <span class="badge bg-info">Administrator</span>
        </div>

        <?php if($page=='dashboard'): ?>
            <div class="grid-3">
                <div class="card"><h4>Total Mahasiswa</h4><div class="value"><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT * FROM mahasiswa")); ?></div></div>
                <div class="card"><h4>Total Dosen</h4><div class="value"><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT * FROM dosen")); ?></div></div>
                <div class="card"><h4>Matakuliah Aktif</h4><div class="value"><?php echo mysqli_num_rows(mysqli_query($conn,"SELECT * FROM mata_kuliah")); ?></div></div>
            </div>
            <div class="alert bg-success" style="background:#dcfce7; color:#166534; border:1px solid #bbf7d0; padding:15px; border-radius:10px;"><strong>Selamat Datang, Admin!</strong></div>

        <?php elseif($page=='kurikulum'): ?>
            <?php if($action == 'list'): ?>
                <div class="card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; padding-bottom:15px; border-bottom:1px solid #f1f5f9;">
                        <h4 style="margin:0;">Daftar Mata Kuliah & Jadwal</h4>
                        <a href="?page=kurikulum&action=add" class="btn btn-primary btn-sm">+ Tambah Baru</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS / Smt</th><th>Jadwal & Lokasi</th><th>Dosen Pengampu</th><th>Aksi</th></tr></thead>
                            <tbody>
                                <?php $q = mysqli_query($conn, "SELECT mk.*, d.nama FROM mata_kuliah mk LEFT JOIN dosen d ON mk.dosen_pengampu_nidn=d.nidn ORDER BY mk.semester ASC, mk.hari DESC");
                                if(mysqli_num_rows($q) > 0): while($r = mysqli_fetch_assoc($q)): ?>
                                <tr>
                                    <td><b><?php echo $r['kode_mk']; ?></b></td>
                                    <td><strong style="color:#1e293b;"><?php echo $r['nama_mk']; ?></strong><br><span class="badge bg-warning" style="font-size:0.7rem;">Kelas <?php echo $r['nama_kelas']; ?></span></td>
                                    <td><?php echo $r['sks']; ?> SKS<br><span class="text-muted">Smt <?php echo $r['semester']; ?></span></td>
                                    <td><div>📅 <?php echo $r['hari']; ?>, <?php echo $r['jam_kuliah']; ?></div><div class="badge-jadwal">📍 <?php echo $r['ruangan']; ?> (Lt.<?php echo $r['lantai']; ?>)</div></td>
                                    <td><?php echo $r['nama']; ?></td>
                                    <td><a href="?page=kurikulum&action=edit&id=<?php echo $r['id']; ?>" class="btn btn-primary btn-sm">Edit</a> <a href="?del_mk=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus?')">Hapus</a></td>
                                </tr>
                                <?php endwhile; else: ?><tr><td colspan="6" style="text-align:center; padding:20px;">Belum ada data mata kuliah.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php elseif($action == 'add'): ?>
                <div class="form-box">
                    <h4 class="section-title">Tambah Mata Kuliah Baru</h4>
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group"><label>Kode MK</label><input type="text" name="kode" class="input-field" required></div>
                            <div class="form-group"><label>Nama Mata Kuliah</label><input type="text" name="nama" class="input-field" required></div>
                            <div class="form-group"><label>SKS</label><input type="number" name="sks" class="input-field" required></div>
                            <div class="form-group"><label>Semester</label><input type="number" name="smt" class="input-field" required></div>
                            <div class="form-group full-width"><label>Dosen Pengampu</label><select name="dosen" class="input-field"><?php $d=mysqli_query($conn,"SELECT * FROM dosen"); while($r=mysqli_fetch_assoc($d)){echo "<option value='{$r['nidn']}'>{$r['nama']}</option>";} ?></select></div>
                            <div class="full-width"><hr style="margin: 15px 0; border:0; border-top:1px solid #eee;"><strong>Pengaturan Jadwal & Lokasi:</strong></div>
                            <div class="form-group"><label>Hari</label><select name="hari" class="input-field"><option>Senin</option><option>Selasa</option><option>Rabu</option><option>Kamis</option><option>Jumat</option><option>Sabtu</option></select></div>
                            <div class="form-group"><label>Jam Kuliah</label><input type="text" name="jam" class="input-field" placeholder="Contoh: 08:00 - 10:30" required></div>
                            <div class="form-group"><label>Nama Kelas</label><input type="text" name="kelas" class="input-field" placeholder="Contoh: TI-1A" required></div>
                            <div class="form-group"><label>Ruangan</label><input type="text" name="ruangan" class="input-field" placeholder="Contoh: Lab 1" required></div>
                            <div class="form-group"><label>Lantai</label><input type="number" name="lantai" class="input-field" value="1" required></div>
                        </div>
                        <button type="submit" name="add_mk" class="btn btn-primary" style="margin-top:20px;">Simpan Data</button>
                        <a href="?page=kurikulum" class="btn btn-warning" style="margin-top:20px;">Batal</a>
                    </form>
                </div>
            <?php elseif($action == 'edit'): ?>
                <?php $id_mk = $_GET['id']; $data_mk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM mata_kuliah WHERE id='$id_mk'")); ?>
                <div class="form-box">
                    <h4 class="section-title">Edit Mata Kuliah</h4>
                    <form method="POST">
                        <input type="hidden" name="id_mk" value="<?php echo $data_mk['id']; ?>">
                        <div class="form-grid">
                            <div class="form-group"><label>Kode MK</label><input type="text" name="kode" class="input-field" value="<?php echo $data_mk['kode_mk']; ?>" required></div>
                            <div class="form-group"><label>Nama Mata Kuliah</label><input type="text" name="nama" class="input-field" value="<?php echo $data_mk['nama_mk']; ?>" required></div>
                            <div class="form-group"><label>SKS</label><input type="number" name="sks" class="input-field" value="<?php echo $data_mk['sks']; ?>" required></div>
                            <div class="form-group"><label>Semester</label><input type="number" name="smt" class="input-field" value="<?php echo $data_mk['semester']; ?>" required></div>
                            <div class="form-group full-width"><label>Dosen Pengampu</label><select name="dosen" class="input-field"><?php $d=mysqli_query($conn,"SELECT * FROM dosen"); while($r=mysqli_fetch_assoc($d)){$sel=($r['nidn']==$data_mk['dosen_pengampu_nidn'])?'selected':''; echo "<option value='{$r['nidn']}' $sel>{$r['nama']}</option>";} ?></select></div>
                            <div class="full-width"><hr style="margin: 15px 0; border:0; border-top:1px solid #eee;"><strong>Update Jadwal:</strong></div>
                            <div class="form-group"><label>Hari</label><select name="hari" class="input-field"><?php $days=['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu']; foreach($days as $day){$sel=($day==$data_mk['hari'])?'selected':''; echo "<option value='$day' $sel>$day</option>";} ?></select></div>
                            <div class="form-group"><label>Jam Kuliah</label><input type="text" name="jam" class="input-field" value="<?php echo $data_mk['jam_kuliah']; ?>" required></div>
                            <div class="form-group"><label>Nama Kelas</label><input type="text" name="kelas" class="input-field" value="<?php echo $data_mk['nama_kelas']; ?>" required></div>
                            <div class="form-group"><label>Ruangan</label><input type="text" name="ruangan" class="input-field" value="<?php echo $data_mk['ruangan']; ?>" required></div>
                            <div class="form-group"><label>Lantai</label><input type="number" name="lantai" class="input-field" value="<?php echo $data_mk['lantai']; ?>" required></div>
                        </div>
                        <button type="submit" name="update_mk" class="btn btn-primary" style="margin-top:20px;">Simpan Perubahan</button>
                    </form>
                </div>
            <?php endif; ?>

        <?php elseif($page=='prestasi'): ?>
            <div class="form-box">
                <h4 class="section-title">Input Prestasi Mahasiswa</h4>
                <form method="POST">
                    <div class="form-group"><label>Pilih Mahasiswa</label><select name="nim" class="input-field"><?php $m=mysqli_query($conn,"SELECT * FROM mahasiswa ORDER BY nama ASC"); while($r=mysqli_fetch_assoc($m)){echo "<option value='{$r['nim']}'>{$r['nim']} - {$r['nama']}</option>";} ?></select></div>
                    <div class="form-group"><label>Nama Prestasi</label><input type="text" name="judul" class="input-field" required></div>
                    <div class="form-grid"><div class="form-group"><label>Tingkat</label><select name="tingkat" class="input-field"><option>Lokal</option><option>Nasional</option><option>Internasional</option></select></div><div class="form-group"><label>Tahun</label><input type="number" name="tahun" class="input-field" required></div></div>
                    <div class="form-group"><label>Deskripsi</label><textarea name="desc" class="input-field"></textarea></div>
                    <button type="submit" name="add_prestasi" class="btn btn-primary">Simpan Prestasi</button>
                </form>
            </div>
            <div class="card" style="margin-top:20px;">
                <h4 class="section-title">Riwayat Prestasi</h4>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>No</th><th>Mahasiswa</th><th>Nama Prestasi</th><th>Tingkat</th><th>Tahun</th><th>Aksi</th></tr></thead>
                        <tbody><?php $q_pres_all = mysqli_query($conn, "SELECT p.*, m.nama, m.nim FROM prestasi p JOIN mahasiswa m ON p.mahasiswa_nim = m.nim ORDER BY p.id DESC"); $no=1; if(mysqli_num_rows($q_pres_all) > 0): while($p = mysqli_fetch_assoc($q_pres_all)): ?>
                        <tr><td><?php echo $no++; ?></td><td><strong><?php echo $p['nama']; ?></strong><br><small class="text-muted"><?php echo $p['nim']; ?></small></td><td><?php echo $p['nama_prestasi']; ?></td><td><?php echo $p['tingkat']; ?></td><td><?php echo $p['tahun']; ?></td><td><a href="?page=prestasi&del_prestasi=<?php echo $p['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td></tr>
                        <?php endwhile; else: ?><tr><td colspan="6" style="text-align:center;">Belum ada data.</td></tr><?php endif; ?></tbody>
                    </table>
                </div>
            </div>
            
        <?php elseif($page=='info'): ?>
            <div class="form-box">
                <h4>Buat Pengumuman Baru</h4>
                <form method="POST">
                    <div class="form-group"><label>Judul</label><input type="text" name="judul" class="input-field" required></div>
                    <div class="form-group"><label>Isi Pesan</label><textarea name="isi" class="input-field" required></textarea></div>
                    <div class="form-group"><label>Target</label><select name="target" class="input-field"><option value="semua">Semua User</option><option value="mahasiswa">Mahasiswa Saja</option><option value="dosen">Dosen Saja</option></select></div>
                    <button type="submit" name="add_info" class="btn btn-primary">Sebarkan</button>
                </form>
            </div>
            <div class="table-responsive">
                <table><thead><tr><th>Tanggal</th><th>Judul</th><th>Target</th><th>Aksi</th></tr></thead><tbody><?php $q=mysqli_query($conn,"SELECT * FROM pengumuman ORDER BY id DESC"); while($r=mysqli_fetch_assoc($q)): ?><tr><td><?php echo $r['tanggal']; ?></td><td><?php echo $r['judul']; ?></td><td><?php echo $r['target_role']; ?></td><td><a href="?del_info=<?php echo $r['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')">Hapus</a></td></tr><?php endwhile; ?></tbody></table>
            </div>

        <?php elseif($page=='monitor'): ?>
            <div class="card">
                <h4>Monitoring Akademik Mahasiswa (Real-time)</h4>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>NIM</th><th>Nama</th><th>Total SKS</th><th>IPK</th></tr></thead>
                        <tbody>
                            <?php 
                            // Query: Mengambil semua mahasiswa
                            $q_mhs = mysqli_query($conn, "SELECT nim, nama FROM mahasiswa ORDER BY nim ASC"); 
                            while($m = mysqli_fetch_assoc($q_mhs)): 
                                $m_nim = $m['nim'];
                                
                                // Kalkulasi SKS & IPK secara Real-time dari tabel NILAI
                                $q_nilai = mysqli_query($conn, "SELECT n.nilai_akhir, mk.sks FROM nilai n JOIN mata_kuliah mk ON n.mata_kuliah_id = mk.id WHERE n.mahasiswa_nim='$m_nim'");
                                
                                $total_sks = 0;
                                $total_bobot = 0;
                                
                                while($n = mysqli_fetch_assoc($q_nilai)){
                                    $sks = $n['sks'];
                                    $grade = $n['nilai_akhir'];
                                    $bobot = 0;
                                    
                                    // Konversi Nilai ke Bobot
                                    if($grade == 'A') $bobot = 4;
                                    elseif($grade == 'B') $bobot = 3;
                                    elseif($grade == 'C') $bobot = 2;
                                    elseif($grade == 'D') $bobot = 1;
                                    else $bobot = 0; // E atau kosong
                                    
                                    // Hanya hitung SKS jika sudah ada nilai (Opsional, tapi biasanya SKS dihitung walau E)
                                    $total_sks += $sks;
                                    $total_bobot += ($sks * $bobot);
                                }
                                
                                // Hindari division by zero
                                $ipk = ($total_sks > 0) ? number_format($total_bobot / $total_sks, 2) : "0.00";
                            ?>
                            <tr>
                                <td><?php echo $m['nim']; ?></td>
                                <td><?php echo $m['nama']; ?></td>
                                <td style="font-weight:bold;"><?php echo $total_sks; ?> SKS</td>
                                <td><span class="badge <?php echo ($ipk >= 3.00) ? 'bg-success' : 'bg-warning'; ?>"><?php echo $ipk; ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php elseif($page=='bantuan'): ?>
            <?php $action = isset($_GET['action']) ? $_GET['action'] : 'list'; if($action == 'list'): ?>
            <div class="card">
                <h4 class="section-title">📩 Kotak Masuk Laporan & Bantuan</h4>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Tanggal</th><th>Pengirim</th><th>Isi Laporan</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php $q = mysqli_query($conn, "SELECT b.*, COALESCE(m.nama, d.nama, o.nama) as nama_pengirim FROM bantuan b LEFT JOIN mahasiswa m ON b.user_id = m.user_id AND b.role = 'mahasiswa' LEFT JOIN dosen d ON b.user_id = d.user_id AND b.role = 'dosen' LEFT JOIN orang_tua o ON b.user_id = o.user_id AND b.role = 'orang_tua' ORDER BY b.status ASC, b.tanggal DESC");
                            while($r = mysqli_fetch_assoc($q)): ?>
                            <tr>
                                <td><?php echo date('d/m H:i', strtotime($r['tanggal'])); ?></td>
                                <td><strong><?php echo $r['nama_pengirim']; ?></strong><br><span class="badge bg-info"><?php echo $r['role']; ?></span></td>
                                <td><strong><?php echo $r['judul']; ?></strong><br><small><?php echo substr($r['deskripsi'], 0, 50); ?>...</small></td>
                                <td><?php if($r['status']=='Terkirim'): ?><span class="badge bg-danger">Baru</span><?php else: ?><span class="badge bg-success">Selesai</span><?php endif; ?></td>
                                <td>
                                    <a href="?page=bantuan&action=reply&id=<?php echo $r['id']; ?>" class="btn btn-primary btn-sm">
                                        <?php echo ($r['status']=='Terkirim') ? 'Tindak Lanjuti' : 'Lihat Detail'; ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php elseif($action == 'reply'): 
                $id_bantuan = $_GET['id'];
                $data_b = mysqli_fetch_assoc(mysqli_query($conn, "SELECT b.*, COALESCE(m.nama, d.nama, o.nama) as nama_pengirim FROM bantuan b LEFT JOIN mahasiswa m ON b.user_id = m.user_id AND b.role = 'mahasiswa' LEFT JOIN dosen d ON b.user_id = d.user_id AND b.role = 'dosen' LEFT JOIN orang_tua o ON b.user_id = o.user_id AND b.role = 'orang_tua' WHERE b.id='$id_bantuan'"));
            ?>
            <div class="card">
                <h4 class="section-title">💬 Balas Laporan</h4>
                <div style="background:#f8fafc; padding:15px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px;">
                    <p><strong>Pengirim:</strong> <?php echo $data_b['nama_pengirim']; ?> (<?php echo ucfirst($data_b['role']); ?>)</p>
                    <p><strong>Perihal:</strong> <?php echo $data_b['judul']; ?></p>
                    <p><strong>Pesan:</strong><br><?php echo $data_b['deskripsi']; ?></p>
                </div>
                <form method="POST">
                    <input type="hidden" name="id_bantuan" value="<?php echo $data_b['id']; ?>">
                    <div class="form-group"><label>Berikan Balasan / Tindakan</label><textarea name="balasan" class="input-field" style="height:150px;" required><?php echo $data_b['balasan']; ?></textarea></div>
                    <button type="submit" name="kirim_balasan" class="btn btn-primary">Kirim Balasan & Tandai Selesai</button>
                    <a href="?page=bantuan" class="btn btn-warning">Kembali</a>
                </form>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>